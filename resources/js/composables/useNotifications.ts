import { useAxios } from '@/composables/useAxios';
import type {
    DatabaseNotification,
    NotificationPagination,
    NotificationStats,
} from '@/types/notification';
import { usePage } from '@inertiajs/vue3';
import { useEchoNotification } from '@laravel/echo-vue';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';

export const useNotifications = () => {
    const { get, post, delete: del } = useAxios();
    const page = usePage();

    // State
    const notifications = ref<DatabaseNotification[]>([]);
    const unreadCount = ref(0);
    const isLoading = ref(false);
    const isFetchingMore = ref(false);
    const currentPage = ref(1);
    const totalPages = ref(1);
    const hasMore = ref(false);
    const error = ref<string | null>(null);

    // Computed
    const user = computed(() => page.props.auth?.user);
    const schoolId = computed(() => (page.props as any).school?.id);
    const hasNotifications = computed(() => notifications.value.length > 0);
    const unreadNotifications = computed(() => 
        notifications.value.filter(n => !n.read_at)
    );
    const readNotifications = computed(() => 
        notifications.value.filter(n => n.read_at)
    );

    /**
     * Fetch notifications with pagination
     * @param pageNumber - Page number to fetch
     * @param append - If true, append to existing notifications instead of replacing
     * @param filterParams - Optional filter parameters for the request
     */
    const fetchNotifications = async (pageNumber = 1, append = false, filterParams?: Record<string, string>): Promise<void> => {
        // Prevent duplicate requests
        if (append && isFetchingMore.value) return;
        if (!append && isLoading.value) return;
        
        if (append) {
            isFetchingMore.value = true;
        } else {
            isLoading.value = true;
        }
        error.value = null;
        
        try {
            const params = new URLSearchParams({ page: String(pageNumber) });
            if (filterParams) {
                Object.entries(filterParams).forEach(([key, value]) => {
                    if (value) params.set(key, value);
                });
            }

            const response = await get<NotificationPagination>(
                `/api/notifications?${params.toString()}`,
            );
            
            // Deduplicate notifications when appending
            if (append) {
                const existingIds = new Set(notifications.value.map(n => n.id));
                const newNotifications = response.data.filter(n => !existingIds.has(n.id));
                notifications.value = [...notifications.value, ...newNotifications];
            } else {
                notifications.value = response.data;
            }
            
            currentPage.value = response.current_page;
            totalPages.value = response.last_page;
            hasMore.value = response.current_page < response.last_page;
        } catch (err) {
            error.value = 'Failed to load notifications';
            console.error('Failed to fetch notifications:', err);
            toast.error('Failed to load notifications');
            throw err;
        } finally {
            isLoading.value = false;
            isFetchingMore.value = false;
        }
    };

    /**
     * Fetch notification statistics
     */
    const fetchStats = async (): Promise<void> => {
        try {
            const stats = await get<NotificationStats>('/api/notifications/stats');
            unreadCount.value = stats.unread;
        } catch (err) {
            console.error('Failed to fetch notification stats:', err);
            // Silently fail for stats - not critical
        }
    };

    /**
     * Mark a notification as read
     * @param notificationId - ID of the notification to mark as read
     */
    const markAsRead = async (notificationId: string): Promise<void> => {
        const notification = notifications.value.find(n => n.id === notificationId);
        
        // Already read, no action needed
        if (notification?.read_at) return;
        
        // Store original state for rollback
        const originalReadAt = notification?.read_at;
        
        // Optimistically update UI
        if (notification) {
            notification.read_at = new Date().toISOString();
            unreadCount.value = Math.max(0, unreadCount.value - 1);
        }
        
        try {
            await post(`/api/notifications/${notificationId}/mark-read`);
        } catch (err) {
            // Rollback on error
            if (notification) {
                notification.read_at = originalReadAt ?? null;
                unreadCount.value = Math.min(unreadCount.value + 1, notifications.value.length);
            }
            console.error('Failed to mark notification as read:', err);
            toast.error('Failed to mark notification as read');
            throw err;
        }
    };

    /**
     * Mark all notifications as read
     */
    const markAllAsRead = async (): Promise<void> => {
        if (unreadCount.value === 0) return;
        
        // Store previous state for rollback
        const previousStates = notifications.value
            .filter(n => !n.read_at)
            .map(n => ({ id: n.id, read_at: n.read_at }));
        
        // Optimistically update UI
        const timestamp = new Date().toISOString();
        notifications.value.forEach(notification => {
            if (!notification.read_at) {
                notification.read_at = timestamp;
            }
        });
        const previousCount = unreadCount.value;
        unreadCount.value = 0;
        
        try {
            await post('/api/notifications/mark-all-read');
            toast.success('All notifications marked as read');
        } catch (err) {
            // Rollback on error
            previousStates.forEach(state => {
                const notification = notifications.value.find(n => n.id === state.id);
                if (notification) {
                    notification.read_at = state.read_at;
                }
            });
            unreadCount.value = previousCount;
            console.error('Failed to mark all notifications as read:', err);
            toast.error('Failed to mark all notifications as read');
            throw err;
        }
    };

    /**
     * Delete a notification
     * @param notificationId - ID of the notification to delete
     */
    const deleteNotification = async (notificationId: string): Promise<void> => {
        const index = notifications.value.findIndex(n => n.id === notificationId);
        if (index === -1) return;
        
        // Store for rollback
        const deletedNotification = notifications.value[index];
        const wasUnread = !deletedNotification.read_at;
        
        // Optimistically update UI
        notifications.value.splice(index, 1);
        if (wasUnread) {
            unreadCount.value = Math.max(0, unreadCount.value - 1);
        }
        
        try {
            await del(`/api/notifications/${notificationId}`);
            toast.success('Notification deleted');
        } catch (err) {
            // Rollback on error
            notifications.value.splice(index, 0, deletedNotification);
            if (wasUnread) {
                unreadCount.value = Math.min(unreadCount.value + 1, notifications.value.length);
            }
            console.error('Failed to delete notification:', err);
            toast.error('Failed to delete notification');
            throw err;
        }
    };

    /**
     * Delete all notifications
     */
    const deleteAll = async (): Promise<void> => {
        if (notifications.value.length === 0) return;
        
        // Store for rollback
        const previousNotifications = [...notifications.value];
        const previousCount = unreadCount.value;
        
        // Optimistically update UI
        notifications.value = [];
        unreadCount.value = 0;
        
        try {
            await del('/api/notifications/delete-all');
            toast.success('All notifications deleted');
        } catch (err) {
            // Rollback on error
            notifications.value = previousNotifications;
            unreadCount.value = previousCount;
            console.error('Failed to delete all notifications:', err);
            toast.error('Failed to delete all notifications');
            throw err;
        }
    };

    /**
     * Listen for real-time notification broadcasts
     */
    const setupBroadcastListener = () => {
        if (!user.value) return;

        const channelName = schoolId.value 
            ? `School.${schoolId.value}.User.${user.value.id}`
            : `App.Models.User.${user.value.id}`;

        useEchoNotification(channelName, (notification: any) => {
            // Add new notification to the beginning of the list
            const newNotification = notification as DatabaseNotification;
            
            // Check for duplicates before adding
            const exists = notifications.value.some(n => n.id === newNotification.id);
            if (!exists) {
                notifications.value.unshift(newNotification);
                
                // Update unread count
                if (!newNotification.read_at) {
                    unreadCount.value++;
                }
            }

            // Show toast notification
            const notificationData = notification.data || notification;
            toast(notificationData.title || 'New Notification', {
                description: notificationData.message,
                duration: 5000,
            });
        });
    };

    /**
     * Refresh all notification data
     */
    const refresh = async (): Promise<void> => {
        await Promise.all([
            fetchNotifications(1, false),
            fetchStats(),
        ]);
    };

    /**
     * Load more notifications (for infinite scroll)
     */
    const loadMore = async (): Promise<void> => {
        if (!hasMore.value || isFetchingMore.value) return;
        await fetchNotifications(currentPage.value + 1, true);
    };

    // Lifecycle hooks
    onMounted(() => {
        fetchStats();
        setupBroadcastListener();
    });

    return {
        // State
        notifications,
        unreadCount,
        isLoading,
        isFetchingMore,
        error,
        currentPage,
        totalPages,
        hasMore,
        
        // Computed
        hasNotifications,
        unreadNotifications,
        readNotifications,
        
        // Methods
        fetchNotifications,
        fetchStats,
        markAsRead,
        markAllAsRead,
        deleteNotification,
        deleteAll,
        refresh,
        loadMore,
    };
};

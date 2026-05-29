<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useNotifications } from '@/composables/useNotifications';
import { usePushNotifications } from '@/composables/usePushNotifications';
import NotificationItem from '@/components/notifications/NotificationItem.vue';
import NotificationDetailDialog from '@/components/notifications/NotificationDetailDialog.vue';
import {
    Bell,
    BellOff,
    BellPlus,
    CheckCheck,
    Inbox,
    Loader2,
    LayoutList,
    Trash2,
} from 'lucide-vue-next';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { Link } from '@inertiajs/vue3';
import { computed, ref, watch, onUnmounted } from 'vue';
import type { DatabaseNotification } from '@/types/notification';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const {
    notifications,
    unreadCount,
    isLoading,
    hasMore,
    currentPage,
    fetchNotifications,
    markAsRead,
    markAllAsRead,
    deleteNotification,
    deleteAll,
} = useNotifications();

const {
    isConfigured: pushConfigured,
    permission: pushPermission,
    isSubscribed: pushSubscribed,
    isLoading: pushLoading,
    checkSubscription,
    subscribe: subscribePush,
    unsubscribe: unsubscribePush,
} = usePushNotifications();

const open = ref(false);
const activeTab = ref('all');
const showDeleteAllDialog = ref(false);
const showPushDialog = ref(false);
const showPushOffDialog = ref(false);
const isLoadingMore = ref(false);
const scrollContainerRef = ref<HTMLDivElement | null>(null);

// ── Detail dialog ────────────────────────────────────────────────────────────────
const showDetailDialog = ref(false);
const selectedNotification = ref<DatabaseNotification | null>(null);

const openDetail = (notification: DatabaseNotification) => {
    selectedNotification.value = notification;
    showDetailDialog.value = true;
    if (!notification.read_at) markAsRead(notification.id);
};

const unreadNotifications = computed(() =>
    notifications.value.filter((n) => !n.read_at),
);

const readNotifications = computed(() =>
    notifications.value.filter((n) => n.read_at),
);

const displayNotifications = computed(() => {
    if (activeTab.value === 'unread') {
        return unreadNotifications.value;
    } else if (activeTab.value === 'read') {
        return readNotifications.value;
    }
    return notifications.value;
});

const hasNotifications = computed(() => notifications.value.length > 0);

const hasUnreadNotifications = computed(() => unreadNotifications.value.length > 0);

const hasReadNotifications = computed(() => readNotifications.value.length > 0);

// Fetch notifications when panel opens
watch(open, (isOpen) => {
    if (isOpen && notifications.value.length === 0) {
        fetchNotifications();
    }
    if (isOpen) {
        checkSubscription();
    }
});

const handleMarkAllAsRead = async () => {
    if (!hasUnreadNotifications.value) return;
    await markAllAsRead();
};

const handleDeleteAll = async () => {
    if (!hasNotifications.value) return;
    await deleteAll();
    showDeleteAllDialog.value = false;
};

const handleLoadMore = async () => {
    if (isLoading.value || isLoadingMore.value || !hasMore.value) return;
    
    isLoadingMore.value = true;
    try {
        await fetchNotifications(currentPage.value + 1, true);
    } catch (error) {
        console.error('Failed to load more notifications:', error);
    } finally {
        isLoadingMore.value = false;
    }
};

const handleMarkAsRead = async (notificationId: string) => {
    await markAsRead(notificationId);
};

const handleDelete = async (notificationId: string) => {
    await deleteNotification(notificationId);
};

const handleScroll = async (event: Event) => {
    const target = event.target as HTMLElement;
    const scrollHeight = target.scrollHeight;
    const scrollTop = target.scrollTop;
    const clientHeight = target.clientHeight;
    
    // Check if scrolled to bottom (with 50px threshold)
    const isBottom = scrollHeight - scrollTop - clientHeight < 50;
    
    if (isBottom && hasMore.value && !isLoading.value && !isLoadingMore.value) {
        await handleLoadMore();
    }
};

onUnmounted(() => {
    if (scrollContainerRef.value) {
        scrollContainerRef.value.removeEventListener('scroll', handleScroll);
    }
});
</script>

<template>
    <Sheet v-model:open="open">
        <SheetTrigger as-child>
            <Button variant="ghost" size="icon" class="relative">
                <Bell class="h-5 w-5" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -right-1 -top-1 flex h-5 min-w-3 p-1 items-center justify-center rounded-lg bg-red-500 text-xs font-bold text-white"
                >
                    {{ unreadCount > 99 ? '99+' : unreadCount }}
                </span>
            </Button>
        </SheetTrigger>
        <SheetContent
            side="right"
            class="flex w-full flex-col p-0 sm:w-[500px] sm:max-w-[500px]"
        >
            <SheetHeader class="border-b px-6 pt-5 pb-0 gap-0">
                <!-- Row 1: Title + badge  |  View all link -->
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <SheetTitle class="text-xl leading-none">Notifications</SheetTitle>
                        <span
                            v-if="unreadCount > 0"
                            class="inline-flex h-5 items-center justify-center rounded-full bg-primary px-2 text-[11px] font-semibold text-primary-foreground"
                        >
                            {{ unreadCount > 99 ? '99+' : unreadCount }}
                        </span>
                    </div>
                </div>

                <!-- Row 2: Description -->
                <SheetDescription class="mt-1 text-sm">
                    <template v-if="unreadCount > 0">
                        You have {{ unreadCount }} unread
                        {{ unreadCount === 1 ? 'notification' : 'notifications' }}
                    </template>
                    <template v-else>You're all caught up</template>
                </SheetDescription>

                <!-- Row 3: Action buttons — left group + push on right -->
                <div class="mt-3 flex items-center justify-between gap-2">
                    <!-- Left: mark read + delete all -->
                    <div class="flex items-center gap-2">
                        <TooltipProvider v-if="hasUnreadNotifications" :delay-duration="300">
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-8 gap-1.5 text-xs"
                                        :disabled="isLoading"
                                        @click="handleMarkAllAsRead"
                                    >
                                        <CheckCheck class="h-3.5 w-3.5" />
                                        Mark all read
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent side="bottom">Mark all notifications as read</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>

                        <TooltipProvider v-if="hasNotifications" :delay-duration="300">
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-8 gap-1.5 text-xs text-muted-foreground hover:text-destructive hover:border-destructive/50"
                                        :disabled="isLoading"
                                        @click="showDeleteAllDialog = true"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                        Delete all
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent side="bottom">Delete all notifications</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>

                    <!-- Right: push toggle -->
                    <TooltipProvider v-if="pushConfigured && pushPermission !== 'denied'" :delay-duration="300">
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-8 gap-1.5 text-xs transition-colors"
                                    :class="pushSubscribed ? 'border-primary/40 text-primary' : 'text-muted-foreground'"
                                    :disabled="pushLoading"
                                    @click="pushSubscribed ? (showPushOffDialog = true) : (showPushDialog = true)"
                                >
                                    <Loader2 v-if="pushLoading" class="h-3.5 w-3.5 animate-spin" />
                                    <BellOff v-else-if="pushSubscribed" class="h-3.5 w-3.5" />
                                    <BellPlus v-else class="h-3.5 w-3.5" />
                                    {{ pushSubscribed ? 'Push on' : 'Push off' }}
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent side="bottom">
                                {{ pushSubscribed ? 'Disable push notifications' : 'Enable push notifications' }}
                            </TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>

                <!-- Push blocked notice -->
                <p
                    v-if="pushConfigured && pushPermission === 'denied'"
                    class="mt-2 flex items-center gap-1.5 text-xs text-amber-600 dark:text-amber-400"
                >
                    <BellOff class="h-3.5 w-3.5 shrink-0" />
                    Push notifications blocked — allow them in your browser settings.
                </p>

                <!-- Tabs -->
                <Tabs v-model="activeTab" class="mt-4 w-full">
                    <TabsList class="mx-auto grid w-full grid-cols-3">
                        <TabsTrigger value="all">All</TabsTrigger>
                        <TabsTrigger value="unread">
                            Unread
                            <span
                                v-if="unreadCount > 0"
                                class="ml-1.5 rounded-full bg-primary px-1.5 py-0.5 text-xs text-primary-foreground"
                            >
                                {{ unreadCount > 99 ? '99+' : unreadCount }}
                            </span>
                        </TabsTrigger>
                        <TabsTrigger value="read">Read</TabsTrigger>
                    </TabsList>
                </Tabs>
            </SheetHeader>

            <!-- Loading State -->
            <div
                v-if="isLoading && notifications.length === 0"
                class="flex flex-1 items-center justify-center"
            >
                <div class="flex flex-col items-center gap-3">
                    <Loader2 class="h-8 w-8 animate-spin text-muted-foreground" />
                    <p class="text-sm text-muted-foreground">Loading notifications...</p>
                </div>
            </div>

            <!-- Empty State (No notifications at all) -->
            <div
                v-else-if="!hasNotifications"
                class="flex flex-1 flex-col items-center justify-center px-6 text-center"
            >
                <div
                    class="mb-4 flex h-20 w-20 items-center justify-center rounded-full bg-muted"
                >
                    <Inbox class="h-10 w-10 text-muted-foreground" />
                </div>
                <h3 class="text-lg font-semibold">No notifications</h3>
                <p class="mt-2 text-sm text-muted-foreground">
                    You're all caught up! Check back later for updates.
                </p>
            </div>

            <!-- Notifications Tabs -->
            <Tabs
                v-if="hasNotifications && !isLoading"
                v-model="activeTab"
                class="flex flex-1 flex-col overflow-hidden"
            >
                <!-- All Tab -->
                <TabsContent
                    value="all"
                    class="mt-4 flex-1 overflow-hidden data-[state=active]:flex data-[state=active]:flex-col"
                >
                    <div 
                        ref="scrollContainerRef"
                        class="flex-1 overflow-y-auto"
                        @scroll="handleScroll"
                    >
                        <div class="divide-y">
                            <NotificationItem
                                v-for="notification in displayNotifications"
                                :key="notification.id"
                                :notification="notification"
                                @open="openDetail"
                                @mark-as-read="handleMarkAsRead"
                                @delete="handleDelete"
                            />
                        </div>

                        <!-- Loading More Indicator -->
                        <div
                            v-if="isLoadingMore"
                            class="flex items-center justify-center border-t p-4"
                        >
                            <Loader2 class="mr-2 h-4 w-4 animate-spin" />
                            <span class="text-sm text-muted-foreground">Loading more...</span>
                        </div>
                        
                        <!-- End of notifications -->
                        <div
                            v-else-if="!hasMore && notifications.length > 5"
                            class="border-t p-4 text-center"
                        >
                            <p class="text-xs text-muted-foreground">No more notifications</p>
                        </div>
                    </div>
                </TabsContent>

                <!-- Unread Tab -->
                <TabsContent
                    value="unread"
                    class="mt-4 flex-1 overflow-hidden data-[state=active]:flex data-[state=active]:flex-col"
                >
                    <div
                        v-if="!hasUnreadNotifications"
                        class="flex flex-1 flex-col items-center justify-center px-6 py-12 text-center"
                    >
                        <div
                            class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-muted"
                        >
                            <CheckCheck class="h-8 w-8 text-muted-foreground" />
                        </div>
                        <h3 class="text-base font-semibold">All caught up!</h3>
                        <p class="mt-1 text-sm text-muted-foreground">
                            No unread notifications
                        </p>
                    </div>
                    <div 
                        v-else
                        class="flex-1 overflow-y-auto"
                        @scroll="handleScroll"
                    >
                        <div class="divide-y">
                            <NotificationItem
                                v-for="notification in unreadNotifications"
                                :key="notification.id"
                                :notification="notification"
                                @open="openDetail"
                                @mark-as-read="handleMarkAsRead"
                                @delete="handleDelete"
                            />
                        </div>
                        
                        <!-- Loading More Indicator -->
                        <div
                            v-if="isLoadingMore"
                            class="flex items-center justify-center border-t p-4"
                        >
                            <Loader2 class="mr-2 h-4 w-4 animate-spin" />
                            <span class="text-sm text-muted-foreground">Loading more...</span>
                        </div>
                    </div>
                </TabsContent>

                <!-- Read Tab -->
                <TabsContent
                    value="read"
                    class="mt-4 flex-1 overflow-hidden data-[state=active]:flex data-[state=active]:flex-col"
                >
                    <div
                        v-if="!hasReadNotifications"
                        class="flex flex-1 flex-col items-center justify-center px-6 py-12 text-center"
                    >
                        <div
                            class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-muted"
                        >
                            <Inbox class="h-8 w-8 text-muted-foreground" />
                        </div>
                        <h3 class="text-base font-semibold">No read notifications</h3>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Notifications you've read will appear here
                        </p>
                    </div>
                    <div 
                        v-else
                        class="flex-1 overflow-y-auto"
                        @scroll="handleScroll"
                    >
                        <div class="divide-y">
                            <NotificationItem
                                v-for="notification in readNotifications"
                                :key="notification.id"
                                :notification="notification"
                                @open="openDetail"
                                @mark-as-read="handleMarkAsRead"
                                @delete="handleDelete"
                            />
                        </div>
                        
                        <!-- Loading More Indicator -->
                        <div
                            v-if="isLoadingMore"
                            class="flex items-center justify-center border-t p-4"
                        >
                            <Loader2 class="mr-2 h-4 w-4 animate-spin" />
                            <span class="text-sm text-muted-foreground">Loading more...</span>
                        </div>
                    </div>
                </TabsContent>
            </Tabs>

            <!-- View All Footer -->
            <SheetFooter class="border-t px-6 py-3">
                <Link href="/notifications" class="w-full" @click="open = false">
                    <Button variant="outline" class="w-full" size="sm">
                        <LayoutList class="mr-2 h-4 w-4" />
                        View all notifications
                    </Button>
                </Link>
            </SheetFooter>
        </SheetContent>
    </Sheet>

    <!-- Notification Detail Dialog -->
    <NotificationDetailDialog
        v-model:open="showDetailDialog"
        :notification="selectedNotification"
        @navigate="open = false"
    />

    <!-- Disable Push Notifications Dialog -->
    <AlertDialog v-model:open="showPushOffDialog">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle class="flex items-center gap-2">
                    <BellOff class="h-5 w-5 text-muted-foreground" />
                    Disable Push Notifications?
                </AlertDialogTitle>
                <AlertDialogDescription>
                    You'll stop receiving push notifications on this device. You can re-enable them at any time from the notifications panel.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="unsubscribePush()"
                >
                    <BellOff class="mr-2 h-4 w-4" />
                    Disable
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>

    <!-- Enable Push Notifications Dialog -->
    <Dialog v-model:open="showPushDialog">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <BellPlus class="h-5 w-5 text-primary" />
                    Enable Push Notifications
                </DialogTitle>
                <DialogDescription>
                    Stay informed with instant alerts, even when you're not on the platform.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-3 py-2">
                <p class="text-sm font-medium text-foreground">You'll be notified about:</p>
                <ul class="space-y-2 text-sm text-muted-foreground">
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-primary" />
                        New assignments, grades, and academic updates
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-primary" />
                        Announcements from your school and teachers
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-primary" />
                        Messages, reminders, and important alerts
                    </li>
                </ul>
                <p class="text-xs text-muted-foreground pt-1">
                    Your browser will ask for permission. You can turn this off at any time.
                </p>
            </div>

            <DialogFooter class="gap-2">
                <Button variant="outline" @click="showPushDialog = false">Cancel</Button>
                <Button
                    :disabled="pushLoading"
                    @click="showPushDialog = false; subscribePush()"
                >
                    <Loader2 v-if="pushLoading" class="mr-2 h-4 w-4 animate-spin" />
                    <BellPlus v-else class="mr-2 h-4 w-4" />
                    Enable Notifications
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Delete All Confirmation Dialog -->
    <AlertDialog v-model:open="showDeleteAllDialog">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete all notifications?</AlertDialogTitle>
                <AlertDialogDescription>
                    This action cannot be undone. All notifications will be
                    permanently deleted from your account.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="handleDeleteAll"
                >
                    Delete all
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

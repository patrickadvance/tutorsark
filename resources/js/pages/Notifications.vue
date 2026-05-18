<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import NotificationList from '@/components/notifications/NotificationList.vue';
import NotificationDetailDialog from '@/components/notifications/NotificationDetailDialog.vue';
import { router } from '@inertiajs/vue3';
import { reactive, ref, computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import { useAxios } from '@/composables/useAxios';
import type { BreadcrumbItem } from '@/types';
import type { DatabaseNotification } from '@/types/notification';
import { NotificationTag, NotificationType } from '@/enums/notification';
import { cn } from '@/lib/utils';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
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
    Bell,
    CheckCheck,
    Search,
    SlidersHorizontal,
    Trash2,
    X,
} from 'lucide-vue-next';

// ─── Types ────────────────────────────────────────────────────────────────────

interface NotificationStats { total: number; unread: number; read: number; }

interface Filters {
    filter: string;
    search: string | null;
    tag: string | null;
    type: string | null;
}

interface Pagination {
    data: DatabaseNotification[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    notifications: Pagination;
    filters: Filters;
    stats: NotificationStats;
}

// ─── Setup ────────────────────────────────────────────────────────────────────

const props = defineProps<Props>();
const { post, delete: del } = useAxios();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Notifications', href: '/notifications' },
];

// Sync local notification list when props refresh (page navigation)
const localNotifications = ref<DatabaseNotification[]>([...props.notifications.data]);
watch(() => props.notifications.data, (val) => { localNotifications.value = [...val]; });

const localStats = reactive({ ...props.stats });
watch(() => props.stats, (val) => { Object.assign(localStats, val); });

const actionLoading = ref<Set<string>>(new Set());
const showDeleteAllDialog = ref(false);
const showDetailDialog = ref(false);
const selectedNotification = ref<DatabaseNotification | null>(null);
const isBulkLoading = ref(false);
const showExtraFilters = ref(false);

// Filter state — initialised from server props
const filters = reactive({
    search: props.filters.search ?? '',
    filter: props.filters.filter ?? 'all',
    tag: props.filters.tag ?? '_all',
    type: props.filters.type ?? '_all',
});

// ─── Navigation ──────────────────────────────────────────────────────────────

let searchTimeout: number | undefined;

const buildQuery = (overrides: Record<string, any> = {}) => {
    const q: Record<string, any> = {};
    if (filters.filter !== 'all') q.filter = filters.filter;
    if (filters.search) q.search = filters.search;
    if (filters.tag !== '_all') q.tag = filters.tag;
    if (filters.type !== '_all') q.type = filters.type;
    return { ...q, ...overrides };
};

const navigate = (overrides: Record<string, any> = {}) =>
    router.get('/notifications', buildQuery(overrides), { preserveState: true, replace: true });

const handleSearch = () => {
    clearTimeout(searchTimeout);
    searchTimeout = window.setTimeout(() => navigate({ page: 1 }), 350);
};

const handleFilterChange = () => navigate({ page: 1 });

const clearFilters = () => {
    filters.search = '';
    filters.filter = 'all';
    filters.tag = '_all';
    filters.type = '_all';
    router.get('/notifications', {}, { preserveState: true, replace: true });
};

const hasActiveFilters = computed(
    () => !!(filters.search || filters.filter !== 'all' || filters.tag !== '_all' || filters.type !== '_all'),
);

const unreadEmptyMessage = computed(() =>
    filters.search ? 'No unread notifications match your search.' : 'No unread notifications — you\'re all caught up!',
);

const emptyMessage = computed(() =>
    filters.search ? 'No notifications match your search.' : 'You have no notifications yet.',
);

// ─── Actions ─────────────────────────────────────────────────────────────────

const markAsRead = async (notification: DatabaseNotification) => {
    if (notification.read_at) return;
    actionLoading.value.add(notification.id);
    const original = notification.read_at;
    notification.read_at = new Date().toISOString();
    localStats.unread = Math.max(0, localStats.unread - 1);
    localStats.read++;
    try {
        await post(`/api/notifications/${notification.id}/mark-read`);
    } catch {
        notification.read_at = original;
        localStats.unread++;
        localStats.read--;
        toast.error('Failed to mark as read');
    } finally {
        actionLoading.value.delete(notification.id);
    }
};

const deleteNotification = async (notification: DatabaseNotification) => {
    const idx = localNotifications.value.findIndex((n) => n.id === notification.id);
    if (idx === -1) return;
    actionLoading.value.add(notification.id);
    const wasUnread = !notification.read_at;
    localNotifications.value.splice(idx, 1);
    localStats.total--;
    if (wasUnread) localStats.unread = Math.max(0, localStats.unread - 1);
    else localStats.read = Math.max(0, localStats.read - 1);
    if (showDetailDialog.value && selectedNotification.value?.id === notification.id) {
        showDetailDialog.value = false;
    }
    try {
        await del(`/api/notifications/${notification.id}`);
        toast.success('Notification deleted');
    } catch {
        localNotifications.value.splice(idx, 0, notification);
        localStats.total++;
        if (wasUnread) localStats.unread++;
        else localStats.read++;
        toast.error('Failed to delete notification');
    } finally {
        actionLoading.value.delete(notification.id);
    }
};

const markAllAsRead = async () => {
    if (localStats.unread === 0) return;
    isBulkLoading.value = true;
    const unread = localNotifications.value.filter((n) => !n.read_at);
    const snapshots = unread.map((n) => ({ id: n.id, read_at: n.read_at }));
    const now = new Date().toISOString();
    unread.forEach((n) => { n.read_at = now; });
    const prevCount = localStats.unread;
    localStats.read += localStats.unread;
    localStats.unread = 0;
    try {
        await post('/api/notifications/mark-all-read');
        toast.success('All notifications marked as read');
    } catch {
        snapshots.forEach((s) => {
            const n = localNotifications.value.find((x) => x.id === s.id);
            if (n) n.read_at = s.read_at;
        });
        localStats.unread = prevCount;
        localStats.read -= prevCount;
        toast.error('Failed to mark all as read');
    } finally {
        isBulkLoading.value = false;
    }
};

const deleteAll = async () => {
    isBulkLoading.value = true;
    const prev = [...localNotifications.value];
    const prevStats = { ...localStats };
    localNotifications.value = [];
    localStats.total = 0;
    localStats.unread = 0;
    localStats.read = 0;
    showDeleteAllDialog.value = false;
    try {
        await del('/api/notifications/delete-all');
        toast.success('All notifications deleted');
    } catch {
        localNotifications.value = prev;
        Object.assign(localStats, prevStats);
        toast.error('Failed to delete all notifications');
    } finally {
        isBulkLoading.value = false;
    }
};

const openDetail = (notification: DatabaseNotification) => {
    selectedNotification.value = notification;
    showDetailDialog.value = true;
    if (!notification.read_at) markAsRead(notification);
};

// Available filter options
const availableTags = Object.values(NotificationTag);
const availableTypes = Object.values(NotificationType);

const filterLabels: Record<string, string> = { all: 'All', unread: 'Unread', read: 'Read' };
</script>

<template>
    <SchoolLayout container title="Notifications" :breadcrumbs="breadcrumbs" class="space-y-5">

        <!-- ── Header ──────────────────────────────────────────────────────── -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">Notifications</h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    <template v-if="localStats.unread > 0">
                        You have
                        <span class="font-medium text-primary">{{ localStats.unread }} unread</span>
                        notification{{ localStats.unread !== 1 ? 's' : '' }}
                    </template>
                    <template v-else>
                        You're all caught up
                    </template>
                    <span class="mx-1.5 text-muted-foreground/40">·</span>
                    {{ localStats.total }} total
                </p>
            </div>

            <!-- Bulk actions -->
            <div class="flex shrink-0 items-center gap-2">
                <Button
                    v-if="localStats.unread > 0"
                    variant="outline"
                    size="sm"
                    :disabled="isBulkLoading"
                    @click="markAllAsRead"
                >
                    <CheckCheck class="mr-1.5 h-4 w-4" />
                    Mark all read
                </Button>
                <Button
                    v-if="localStats.total > 0"
                    variant="outline"
                    size="sm"
                    :disabled="isBulkLoading"
                    @click="showDeleteAllDialog = true"
                >
                    <Trash2 class="mr-1.5 h-4 w-4" />
                    Delete all
                </Button>
            </div>
        </div>

        <!-- ── Toolbar ─────────────────────────────────────────────────────── -->
        <div class="space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <!-- Search -->
                <div class="relative min-w-48 flex-1">
                    <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="filters.search"
                        placeholder="Search notifications…"
                        class="pl-9"
                        @input="handleSearch"
                    />
                    <button
                        v-if="filters.search"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                        @click="filters.search = ''; handleFilterChange()"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>

                <!-- Filter pills -->
                <div class="flex items-center rounded-lg border bg-muted/50 p-1 gap-0.5">
                    <button
                        v-for="tab in ['all', 'unread', 'read']"
                        :key="tab"
                        :class="cn(
                            'relative flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-all',
                            filters.filter === tab
                                ? 'bg-background shadow-sm text-foreground'
                                : 'text-muted-foreground hover:text-foreground',
                        )"
                        @click="filters.filter = tab; handleFilterChange()"
                    >
                        {{ filterLabels[tab] }}
                        <span
                            v-if="tab === 'unread' && localStats.unread > 0"
                            class="flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-xs font-bold text-primary-foreground"
                        >
                            {{ localStats.unread > 99 ? '99+' : localStats.unread }}
                        </span>
                    </button>
                </div>

                <!-- Extra filters toggle -->
                <Button
                    variant="outline"
                    size="sm"
                    :class="cn('gap-1.5', showExtraFilters && 'bg-accent')"
                    @click="showExtraFilters = !showExtraFilters"
                >
                    <SlidersHorizontal class="h-3.5 w-3.5" />
                    Filters
                    <Badge
                        v-if="filters.tag !== '_all' || filters.type !== '_all'"
                        variant="secondary"
                        class="h-4 min-w-4 px-1 text-xs"
                    >
                        {{ (filters.tag !== '_all' ? 1 : 0) + (filters.type !== '_all' ? 1 : 0) }}
                    </Badge>
                </Button>

                <!-- Clear all -->
                <Button
                    v-if="hasActiveFilters"
                    variant="ghost"
                    size="sm"
                    class="text-muted-foreground"
                    @click="clearFilters"
                >
                    <X class="mr-1 h-3.5 w-3.5" />
                    Clear
                </Button>
            </div>

            <!-- Extra filters panel (tag + type) -->
            <div v-if="showExtraFilters" class="flex flex-wrap items-center gap-2 rounded-lg border bg-muted/30 p-3">
                <Select v-model="filters.tag" @update:model-value="handleFilterChange">
                    <SelectTrigger class="w-48 bg-background">
                        <Tag class="mr-2 h-3.5 w-3.5 text-muted-foreground" />
                        <SelectValue placeholder="All tags" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="_all">All tags</SelectItem>
                        <SelectItem v-for="tag in availableTags" :key="tag" :value="tag">
                            {{ tag }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="filters.type" @update:model-value="handleFilterChange">
                    <SelectTrigger class="w-40 bg-background">
                        <Bell class="mr-2 h-3.5 w-3.5 text-muted-foreground" />
                        <SelectValue placeholder="All types" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="_all">All types</SelectItem>
                        <SelectItem v-for="type in availableTypes" :key="type" :value="type">
                            {{ type.charAt(0).toUpperCase() + type.slice(1) }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <!-- ── Notification List ───────────────────────────────────────────── -->
        <NotificationList
            :notifications="localNotifications"
            :action-loading="actionLoading"
            :empty-message="filters.filter === 'unread' ? unreadEmptyMessage : emptyMessage"
            @open="openDetail"
            @mark-read="markAsRead"
            @delete="deleteNotification"
        />

        <!-- ── Pagination ──────────────────────────────────────────────────── -->
        <div
            v-if="notifications.last_page > 1"
            class="flex items-center justify-between border-t pt-4"
        >
            <p class="text-sm text-muted-foreground">
                <template v-if="notifications.from && notifications.to">
                    {{ notifications.from }}–{{ notifications.to }} of {{ notifications.total }}
                </template>
                <template v-else>
                    {{ notifications.total }} notification{{ notifications.total !== 1 ? 's' : '' }}
                </template>
            </p>
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!notifications.prev_page_url"
                    @click="navigate({ page: notifications.current_page - 1 })"
                >
                    Previous
                </Button>
                <span class="text-sm text-muted-foreground">
                    {{ notifications.current_page }} / {{ notifications.last_page }}
                </span>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!notifications.next_page_url"
                    @click="navigate({ page: notifications.current_page + 1 })"
                >
                    Next
                </Button>
            </div>
        </div>

        <!-- ── Detail Dialog ───────────────────────────────────────────────── -->
        <NotificationDetailDialog
            v-model:open="showDetailDialog"
            :notification="selectedNotification"
        />

        <!-- ── Delete All Dialog ───────────────────────────────────────────── -->
        <AlertDialog v-model:open="showDeleteAllDialog">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete all notifications?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This will permanently remove all {{ localStats.total }}
                        notification{{ localStats.total !== 1 ? 's' : '' }}.
                        This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="deleteAll"
                    >
                        Delete All
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

    </SchoolLayout>
</template>

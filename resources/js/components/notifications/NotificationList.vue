<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    AlertCircle,
    ArrowRight,
    Bell,
    CheckCircle2,
    Info,
    MoreVertical,
    Tag,
    Trash2,
    AlertTriangle,
} from 'lucide-vue-next';
import type { DatabaseNotification } from '@/types/notification';
import {
    NotificationType,
    NotificationTag,
    getNotificationTypeColor,
    getNotificationTypeBgColor,
    getNotificationTagVariant,
} from '@/enums/notification';

interface Props {
    notifications: DatabaseNotification[];
    actionLoading: Set<string>;
    emptyMessage?: string;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    open: [notification: DatabaseNotification];
    markRead: [notification: DatabaseNotification];
    delete: [notification: DatabaseNotification];
}>();

const getIcon = (notification: DatabaseNotification) => {
    switch ((notification.data.type as NotificationType) || NotificationType.INFO) {
        case NotificationType.SUCCESS: return CheckCircle2;
        case NotificationType.WARNING: return AlertTriangle;
        case NotificationType.ERROR: return AlertCircle;
        default: return Info;
    }
};

const getIconColor = (n: DatabaseNotification) =>
    getNotificationTypeColor((n.data.type as NotificationType) || NotificationType.INFO);

const getIconBgColor = (n: DatabaseNotification) =>
    getNotificationTypeBgColor((n.data.type as NotificationType) || NotificationType.INFO);

const getTagVariant = (tag: string) => {
    const tagEnum = Object.values(NotificationTag).find((t) => t === tag);
    return tagEnum ? getNotificationTagVariant(tagEnum as NotificationTag) : 'secondary';
};

const timeAgo = (dateStr: string) => {
    const date = new Date(dateStr);
    const now = new Date();
    const seconds = Math.floor((now.getTime() - date.getTime()) / 1000);
    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
    return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
};

// Group notifications by relative date
const groups = computed(() => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);
    const weekAgo = new Date(today);
    weekAgo.setDate(weekAgo.getDate() - 7);

    const buckets: Record<string, DatabaseNotification[]> = {
        Today: [],
        Yesterday: [],
        'This Week': [],
        Earlier: [],
    };

    for (const n of props.notifications) {
        const d = new Date(n.created_at);
        d.setHours(0, 0, 0, 0);
        if (d.getTime() === today.getTime()) buckets['Today'].push(n);
        else if (d.getTime() === yesterday.getTime()) buckets['Yesterday'].push(n);
        else if (d > weekAgo) buckets['This Week'].push(n);
        else buckets['Earlier'].push(n);
    }

    return Object.entries(buckets)
        .filter(([, items]) => items.length > 0)
        .map(([label, items]) => ({ label, items }));
});
</script>

<template>
    <!-- Empty state -->
    <div
        v-if="notifications.length === 0"
        class="flex flex-col items-center justify-center py-20 text-center"
    >
        <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-muted">
            <Bell class="h-8 w-8 text-muted-foreground" />
        </div>
        <p class="font-medium">No notifications</p>
        <p class="mt-1 text-sm text-muted-foreground">{{ emptyMessage ?? "You're all caught up!" }}</p>
    </div>

    <!-- Grouped list -->
    <div v-else class="space-y-6">
        <div v-for="group in groups" :key="group.label" class="space-y-1">
            <!-- Date group label -->
            <p class="mb-2 px-1 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                {{ group.label }}
            </p>

            <!-- Notification rows -->
            <div
                v-for="notification in group.items"
                :key="notification.id"
                :class="cn(
                    'group relative flex cursor-pointer items-start gap-4 rounded-xl border px-4 py-3.5 transition-all',
                    'hover:bg-accent/50 hover:shadow-sm',
                    !notification.read_at
                        ? 'border-primary/20 bg-primary/5 dark:bg-primary/10'
                        : 'border-transparent bg-card',
                    actionLoading.has(notification.id) ? 'pointer-events-none opacity-60' : '',
                )"
                @click="emit('open', notification)"
            >
                <!-- Unread dot -->
                <span
                    v-if="!notification.read_at"
                    class="absolute left-1.5 top-1/2 h-1.5 w-1.5 -translate-y-1/2 rounded-full bg-primary"
                />

                <!-- Icon -->
                <div :class="cn('mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full', getIconBgColor(notification))">
                    <component :is="getIcon(notification)" :class="cn('h-4 w-4', getIconColor(notification))" />
                </div>

                <!-- Body -->
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p :class="cn('text-sm leading-snug', !notification.read_at ? 'font-semibold' : 'font-medium')">
                                {{ notification.data.title }}
                            </p>
                            <p class="mt-0.5 truncate text-sm text-muted-foreground">
                                {{ notification.data.message }}
                            </p>
                        </div>

                        <!-- Right col: time + menu -->
                        <div class="flex shrink-0 items-center gap-1">
                            <span class="text-xs text-muted-foreground">{{ timeAgo(notification.created_at) }}</span>

                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="h-7 w-7 opacity-0 transition-opacity group-hover:opacity-100"
                                        @click.stop
                                    >
                                        <MoreVertical class="h-3.5 w-3.5" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-44">
                                    <DropdownMenuItem @click.stop="emit('open', notification)">
                                        <ArrowRight class="mr-2 h-4 w-4" />
                                        View details
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="!notification.read_at"
                                        @click.stop="emit('markRead', notification)"
                                    >
                                        <CheckCircle2 class="mr-2 h-4 w-4" />
                                        Mark as read
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        class="text-destructive focus:text-destructive"
                                        @click.stop="emit('delete', notification)"
                                    >
                                        <Trash2 class="mr-2 h-4 w-4" />
                                        Delete
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </div>

                    <!-- Tags -->
                    <div
                        v-if="notification.data.tags?.length"
                        class="mt-2 flex flex-wrap gap-1"
                    >
                        <Badge
                            v-for="tag in notification.data.tags"
                            :key="tag"
                            :variant="(getTagVariant(tag) as any)"
                            class="h-5 gap-1 px-1.5 text-xs"
                        >
                            <Tag class="h-3 w-3" />
                            {{ tag }}
                        </Badge>
                    </div>

                    <!-- Inline action buttons -->
                    <div
                        v-if="notification.data.actions?.length"
                        class="mt-2.5 flex flex-wrap gap-1.5"
                        @click.stop
                    >
                        <Button
                            v-for="(action, idx) in notification.data.actions"
                            :key="idx"
                            :variant="(action.style as any) || 'outline'"
                            size="sm"
                            class="h-7 text-xs"
                        >
                            {{ action.label }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

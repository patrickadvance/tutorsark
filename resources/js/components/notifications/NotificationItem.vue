<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { DatabaseNotification } from '@/types/notification';
import {
    NotificationType,
    NotificationTag,
    getNotificationTypeColor,
    getNotificationTypeBgColor,
    getNotificationTagVariant,
} from '@/enums/notification';
import { cn } from '@/lib/utils';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    Info,
    MoreVertical,
    Trash2,
    AlertTriangle,
    Tag,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    notification: DatabaseNotification;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    markAsRead: [id: string];
    delete: [id: string];
}>();

const isUnread = computed(() => !props.notification.read_at);

const notificationType = computed(
    () => (props.notification.data.type as NotificationType) || NotificationType.INFO,
);

const icon = computed(() => {
    switch (notificationType.value) {
        case NotificationType.SUCCESS:
            return CheckCircle2;
        case NotificationType.WARNING:
            return AlertTriangle;
        case NotificationType.ERROR:
            return AlertCircle;
        default:
            return Info;
    }
});

const iconColor = computed(() => getNotificationTypeColor(notificationType.value));

const iconBgColor = computed(() => getNotificationTypeBgColor(notificationType.value));

const timeAgo = computed(() => {
    const date = new Date(props.notification.created_at);
    const now = new Date();
    const seconds = Math.floor((now.getTime() - date.getTime()) / 1000);

    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
    if (seconds < 604800) return `${Math.floor(seconds / 86400)}d ago`;
    return date.toLocaleDateString();
});

const getTagVariant = (tag: string) => {
    const tagEnum = Object.values(NotificationTag).find(t => t === tag);
    return tagEnum ? getNotificationTagVariant(tagEnum as NotificationTag) : 'secondary';
};

const handleClick = () => {
    if (props.notification.data.action_url) {
        // Mark as read first
        if (isUnread.value) {
            emit('markAsRead', props.notification.id);
        }
        // Navigate to action URL
        router.visit(props.notification.data.action_url);
    }
};

const handleActionClick = (action: any, event: Event) => {
    event.stopPropagation();
    
    // Mark as read first
    if (isUnread.value) {
        emit('markAsRead', props.notification.id);
    }
    
    // Navigate to action URL
    if (action.method && action.method !== 'GET') {
        router.visit(action.url, { method: action.method.toLowerCase() });
    } else {
        router.visit(action.url);
    }
};
</script>

<template>
    <div
        :class="
            cn(
                'group relative flex gap-3 p-4 transition-colors',
                notification.data.action_url && 'cursor-pointer hover:bg-muted/50',
                !notification.data.action_url && 'hover:bg-muted/30',
                isUnread && 'bg-primary/5',
            )
        "
        @click="handleClick"
    >
        <!-- Unread Indicator -->
        <div
            v-if="isUnread"
            class="absolute left-0 top-0 h-full w-1 bg-primary"
        />

        <!-- Icon -->
        <div :class="cn('flex h-10 w-10 shrink-0 items-center justify-center rounded-full', iconBgColor)">
            <component :is="icon" :class="cn('h-5 w-5', iconColor)" />
        </div>

        <!-- Content -->
        <div class="flex-1 space-y-1">
            <div class="flex items-start justify-between gap-2">
                <div class="flex-1">
                    <p
                        :class="
                            cn(
                                'text-sm font-medium leading-none',
                                isUnread && 'font-semibold',
                            )
                        "
                    >
                        {{ notification.data.title }}
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ notification.data.message }}
                    </p>
                    
                    <!-- Tags -->
                    <div 
                        v-if="notification.data.tags && notification.data.tags.length > 0"
                        class="mt-2 flex flex-wrap gap-1"
                    >
                        <Badge
                            v-for="tag in notification.data.tags"
                            :key="tag"
                            :variant="getTagVariant(tag)"
                            class="text-xs"
                        >
                            <Tag class="mr-1 h-3 w-3" />
                            {{ tag }}
                        </Badge>
                    </div>
                </div>

                <!-- Actions Menu -->
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="h-8 w-8 opacity-0 transition-opacity group-hover:opacity-100"
                            @click.stop
                        >
                            <MoreVertical class="h-4 w-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            v-if="isUnread"
                            @click.stop="$emit('markAsRead', notification.id)"
                        >
                            <CheckCircle2 class="mr-2 h-4 w-4" />
                            Mark as read
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="text-destructive"
                            @click.stop="$emit('delete', notification.id)"
                        >
                            <Trash2 class="mr-2 h-4 w-4" />
                            Delete
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            <!-- Footer with Time and Actions -->
            <div class="flex items-center justify-between gap-2 pt-1">
                <span class="text-xs text-muted-foreground">
                    {{ timeAgo }}
                </span>
                
                <!-- Custom Actions -->
                <div 
                    v-if="notification.data.actions && notification.data.actions.length > 0"
                    class="flex gap-1"
                >
                    <Button
                        v-for="(action, index) in notification.data.actions"
                        :key="index"
                        :variant="(action.style as any) || 'outline'"
                        size="sm"
                        class="h-7 text-xs"
                        @click="(e: any) => handleActionClick(action, e)"
                    >
                        {{ action.label }}
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>

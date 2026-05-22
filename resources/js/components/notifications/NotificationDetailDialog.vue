<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Separator } from '@/components/ui/separator';
import {
    NotificationTag,
    NotificationType,
    getNotificationTypeBgColor,
    getNotificationTypeColor,
    getNotificationTagVariant,
} from '@/enums/notification';
import type { DatabaseNotification } from '@/types/notification';
import { router } from '@inertiajs/vue3';
import { AlertCircle, AlertTriangle, CheckCircle2, ExternalLink, Info, Tag } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    open: boolean;
    notification: DatabaseNotification | null;
}>();

const emit = defineEmits<{
    'update:open': [val: boolean];
    navigate: [];
}>();

const close = () => emit('update:open', false);

// ── Icon / colour helpers ──────────────────────────────────────────────────────

const notifType = computed(
    () => (props.notification?.data.type as NotificationType) || NotificationType.INFO,
);

const icon = computed(() => {
    switch (notifType.value) {
        case NotificationType.SUCCESS: return CheckCircle2;
        case NotificationType.WARNING: return AlertTriangle;
        case NotificationType.ERROR:   return AlertCircle;
        default: return Info;
    }
});

const iconColor = computed(() => getNotificationTypeColor(notifType.value));
const iconBg    = computed(() => getNotificationTypeBgColor(notifType.value));

const getTagVariant = (tag: string) => {
    const tagEnum = Object.values(NotificationTag).find(t => t === tag);
    return tagEnum ? getNotificationTagVariant(tagEnum as NotificationTag) : 'secondary';
};

const formatDate = (dateStr: string) =>
    new Date(dateStr).toLocaleString(undefined, {
        weekday: 'long', year: 'numeric', month: 'long',
        day: 'numeric', hour: '2-digit', minute: '2-digit',
    });

// ── Actions ───────────────────────────────────────────────────────────────────

const handleAction = (url: string, method = 'GET') => {
    close();
    emit('navigate');
    if (method !== 'GET') {
        router.visit(url, { method: method.toLowerCase() as any });
    } else {
        router.visit(url);
    }
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogScrollContent class="gap-0 overflow-hidden p-0 sm:max-w-2xl">
            <template v-if="notification">
                <!-- Coloured header strip -->
                <div :class="['flex items-start gap-4 px-6 py-5', iconBg]">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/30 dark:bg-black/20">
                        <component :is="icon" :class="['h-5 w-5', iconColor]" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <DialogTitle class="text-base leading-snug">
                            {{ notification.data.title }}
                        </DialogTitle>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ formatDate(notification.created_at) }}
                        </p>
                    </div>
                </div>

                <!-- Body -->
                <div class="space-y-4 px-6 py-5">
                    <DialogDescription as="div">
                        <p class="whitespace-pre-wrap text-sm leading-relaxed text-foreground/90">{{ notification.data.message }}</p>
                    </DialogDescription>

                    <!-- Tags -->
                    <div v-if="notification.data.tags?.length" class="flex flex-wrap gap-1.5">
                        <Badge
                            v-for="tag in notification.data.tags"
                            :key="tag"
                            :variant="(getTagVariant(tag) as any)"
                            class="gap-1 text-xs"
                        >
                            <Tag class="h-3 w-3" />
                            {{ tag }}
                        </Badge>
                    </div>
                </div>

                <Separator />

                <!-- Footer -->
                <div class="flex items-center justify-between px-6 py-4">
                    <div class="flex flex-wrap gap-2">
                        <template v-if="notification.data.actions?.length">
                            <Button
                                v-for="(action, idx) in notification.data.actions"
                                :key="idx"
                                :variant="(action.style as any) || 'default'"
                                size="sm"
                                @click="handleAction(action.url, action.method)"
                            >
                                {{ action.label }}
                            </Button>
                        </template>
                        <Button
                            v-else-if="notification.data.action_url"
                            size="sm"
                            @click="handleAction(notification.data.action_url)"
                        >
                            <ExternalLink class="mr-1.5 h-4 w-4" />
                            View Details
                        </Button>
                    </div>
                    <Button variant="outline" size="sm" @click="close">Close</Button>
                </div>
            </template>
        </DialogScrollContent>
    </Dialog>
</template>

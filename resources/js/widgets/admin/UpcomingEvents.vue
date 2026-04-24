<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/upcoming-events';
import { index as calendarHref } from '@/routes/school/attendance-management/calendar-events';

interface CalendarEvent {
    title:       string;
    date:        string;
    end_date:    string | null;
    type:        string | null;
    type_label:  string | null;
    type_color:  string | null;
    applies_to:  string | null;
    is_half_day: boolean;
}

interface UpcomingEvents {
    events: CalendarEvent[];
}

const { data, loading, error } = useWidget<UpcomingEvents>(() => index.url());

/** Tailwind color class based on CalendarEventType color. */
const colorClass = (color: string | null): string => {
    switch (color) {
        case 'red':    return 'bg-red-500';
        case 'orange': return 'bg-orange-500';
        case 'blue':   return 'bg-blue-500';
        default:       return 'bg-muted-foreground';
    }
};
</script>

<template>
    <WidgetCard title="Upcoming Events" :loading="loading" :error="error" :href="calendarHref.url()">
        <div v-if="!data?.events?.length" class="text-sm text-muted-foreground">
            No upcoming events.
        </div>
        <ul v-else class="space-y-2">
            <li
                v-for="e in data.events"
                :key="e.date + e.title"
                class="flex items-start gap-3"
            >
                <!-- Color dot -->
                <span
                    class="mt-1 size-2 shrink-0 rounded-full"
                    :class="colorClass(e.type_color)"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium leading-tight">{{ e.title }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ e.date }}<span v-if="e.end_date && e.end_date !== e.date"> – {{ e.end_date }}</span>
                        &nbsp;&middot;&nbsp;{{ e.type_label }}
                    </p>
                </div>
            </li>
        </ul>
    </WidgetCard>
</template>

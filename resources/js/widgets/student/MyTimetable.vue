<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/my-timetable';
import { Badge } from '@/components/ui/badge';

interface TimetableEntry {
    day:      string;
    period:   string | null;
    start:    string | null;
    end:      string | null;
    subject:  string | null;
    teacher:  string | null;
    room:     string | null;
    is_break: boolean;
}

interface MyTimetable {
    entries: TimetableEntry[];
}

const { data, loading, error } = useWidget<MyTimetable>(() => index.url());

const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

const byDay = (day: string) => data.value?.entries.filter(e => e.day === day) ?? [];
</script>

<template>
    <WidgetCard title="My Timetable" :loading="loading" :error="error">
        <div v-if="!data?.entries.length" class="py-4 text-center text-sm text-muted-foreground">
            No timetable published yet.
        </div>

        <div v-else class="space-y-3">
            <div v-for="day in days" :key="day">
                <template v-if="byDay(day).length > 0">
                    <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">{{ day }}</p>
                    <div class="space-y-1">
                        <div
                            v-for="(entry, i) in byDay(day)"
                            :key="`${day}-${i}`"
                            :class="[
                                'flex items-center gap-3 rounded-md px-2.5 py-2 text-sm',
                                entry.is_break ? 'bg-muted/40 text-muted-foreground' : 'bg-muted/20',
                            ]"
                        >
                            <span class="w-20 shrink-0 text-xs text-muted-foreground">
                                {{ entry.start }} – {{ entry.end }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p v-if="entry.is_break" class="text-xs italic">Break</p>
                                <p v-else class="truncate font-medium">{{ entry.subject }}</p>
                                <p v-if="!entry.is_break" class="truncate text-xs text-muted-foreground">{{ entry.teacher }}</p>
                            </div>
                            <Badge v-if="entry.room && !entry.is_break" variant="outline" class="shrink-0 text-xs">
                                {{ entry.room }}
                            </Badge>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </WidgetCard>
</template>

<template>
    <SchoolLayout container :title="`${staff.name} – Timetable`" :breadcrumbs="breadcrumbs" class="space-y-4">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ staff.name }}</h2>
                <p class="text-muted-foreground">
                    Weekly teaching schedule
                    <template v-if="currentTerm">
                        &nbsp;·&nbsp;
                        <span v-if="entries.length > 0" class="font-medium text-foreground">
                            {{ entries.length }} slot{{ entries.length === 1 ? '' : 's' }} assigned
                        </span>
                        <span v-else class="text-muted-foreground/60">no entries for {{ currentTerm.name }}</span>
                    </template>
                </p>
            </div>

            <!-- Term selector + Download -->
            <div v-if="terms.length > 0" class="flex items-center gap-2 sm:self-start">
                <label class="text-sm text-muted-foreground">Term</label>
                <select
                    :value="currentTerm?.uuid ?? ''"
                    class="rounded-md border bg-background px-3 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring"
                    @change="onTermChange(($event.target as HTMLSelectElement).value)"
                >
                    <option v-for="term in terms" :key="term.uuid" :value="term.uuid">
                        {{ term.name }}
                    </option>
                </select>
                <a
                    v-if="entries.length > 0 && currentTerm"
                    :href="staffDownload.url({ staff: staff.uuid }, { query: { term: currentTerm.uuid } })"
                >
                    <Button variant="outline" size="sm">
                        <Download class="mr-1.5 h-3.5 w-3.5" />
                        PDF
                    </Button>
                </a>
            </div>
        </div>

        <!-- No terms configured -->
        <div v-if="terms.length === 0" class="rounded-md border border-dashed px-4 py-12 text-center">
            <CalendarX class="mx-auto mb-3 h-8 w-8 text-muted-foreground/40" />
            <p class="text-sm font-medium text-muted-foreground">No terms configured</p>
            <p class="mt-1 text-xs text-muted-foreground/60">Set up academic terms before assigning timetable entries.</p>
        </div>

        <!-- No entries for this term -->
        <div
            v-else-if="entries.length === 0"
            class="rounded-md border border-dashed px-4 py-12 text-center"
        >
            <CalendarX class="mx-auto mb-3 h-8 w-8 text-muted-foreground/40" />
            <p class="text-sm font-medium text-muted-foreground">
                No timetable entries for <strong>{{ currentTerm?.name }}</strong>
            </p>
            <p class="mt-1 text-xs text-muted-foreground/60">
                Assign subjects to this teacher through the class timetable editor.
            </p>
        </div>

        <!-- Weekly grid -->
        <div v-else class="overflow-x-auto rounded-md border">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-muted/50">
                        <th class="whitespace-nowrap border-b border-r px-3 py-2 text-left text-xs font-semibold">
                            Time
                        </th>
                        <th
                            v-for="day in activeDays"
                            :key="day.iso"
                            class="whitespace-nowrap border-b border-r px-3 py-2 text-center text-xs font-semibold last:border-r-0"
                        >
                            {{ day.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="slot in timeSlots" :key="slot.key" class="odd:bg-white dark:odd:bg-transparent">
                        <!-- Time label -->
                        <td class="border-b border-r px-3 py-1.5">
                            <div class="whitespace-nowrap text-xs font-medium">{{ slot.name }}</div>
                            <div class="whitespace-nowrap text-[11px] text-muted-foreground">
                                {{ slot.start_time }}–{{ slot.end_time }}
                            </div>
                        </td>

                        <!-- Day cells -->
                        <td
                            v-for="day in activeDays"
                            :key="day.iso"
                            class="border-b border-r p-1.5 last:border-r-0"
                        >
                            <template v-if="entryMap[`${slot.key}_${day.iso}`]">
                                <div class="rounded bg-primary/10 px-2 py-1 text-xs">
                                    <p class="font-semibold">{{ entryMap[`${slot.key}_${day.iso}`].subject.code }}</p>
                                    <p class="truncate text-muted-foreground">{{ entryMap[`${slot.key}_${day.iso}`].academicClass.name }}</p>
                                    <p v-if="entryMap[`${slot.key}_${day.iso}`].classRoom" class="text-[11px] text-muted-foreground/70">
                                        {{ entryMap[`${slot.key}_${day.iso}`].classRoom!.name }}
                                    </p>
                                </div>
                            </template>
                            <template v-else>
                                <span class="text-xs text-muted-foreground/30">—</span>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as staffIndex, show as staffShow, download as staffDownload } from '@/routes/school/timetable-management/staff';
import { Button } from '@/components/ui/button';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { CalendarX, Download } from 'lucide-vue-next';
import { computed } from 'vue';

// ── Types ──────────────────────────────────────────────────────────────────────

interface EntryItem {
    uuid: string;
    day_of_week: number;
    period: {
        uuid: string;
        name: string;
        start_time: string;
        end_time: string;
        is_break: boolean;
    };
    subject: { name: string; code: string };
    academicClass: { uuid: string; name: string };
    classRoom: { uuid: string; name: string } | null;
}

interface Props {
    staff: { uuid: string; name: string };
    entries: EntryItem[];
    terms: { uuid: string; name: string }[];
    currentTerm: { uuid: string; name: string } | null;
    workingDays: number[];
}

const props = defineProps<Props>();

// ── Term switching ─────────────────────────────────────────────────────────────

function onTermChange(termUuid: string) {
    router.get(staffShow.url({ staff: props.staff.uuid }), { term: termUuid }, { preserveState: false });
}

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Staff Timetables', href: staffIndex.url() },
    { title: props.staff.name, href: '#' },
];

// ── Day labels ─────────────────────────────────────────────────────────────────

const DAY_LABELS: Record<number, string> = {
    1: 'Monday',
    2: 'Tuesday',
    3: 'Wednesday',
    4: 'Thursday',
    5: 'Friday',
    6: 'Saturday',
    7: 'Sunday',
};

const activeDays = computed(() =>
    props.workingDays.map((iso) => ({ iso, label: DAY_LABELS[iso] ?? `Day ${iso}` })),
);

// ── Build unique time slots from entries ───────────────────────────────────────

const timeSlots = computed(() => {
    const seen = new Set<string>();
    const slots: Array<{ key: string; name: string; start_time: string; end_time: string }> = [];

    for (const entry of props.entries) {
        const key = entry.period.uuid;
        if (!seen.has(key)) {
            seen.add(key);
            slots.push({
                key,
                name:       entry.period.name,
                start_time: entry.period.start_time,
                end_time:   entry.period.end_time,
            });
        }
    }

    return slots.sort((a, b) => a.start_time.localeCompare(b.start_time));
});

// ── Quick-lookup map: `${periodUuid}_${dayIso}` → entry ───────────────────────

const entryMap = computed(() => {
    const map: Record<string, EntryItem> = {};
    for (const entry of props.entries) {
        map[`${entry.period.uuid}_${entry.day_of_week}`] = entry;
    }
    return map;
});
</script>

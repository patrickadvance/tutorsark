<template>
    <SchoolLayout container :title="`${academicClass.name} – Timetable`" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ academicClass.name }} — {{ term.name }}
                </h2>
                <p class="text-muted-foreground">
                    {{ academicClass.session?.name }}
                    <span v-if="academicClass.division"> · {{ academicClass.division.name }}</span>
                </p>
            </div>
            <div class="flex flex-wrap justify-center items-center gap-2">
                <!-- Status badge -->
                <Badge
                    :variant="timetable.status === 'published' ? 'default' : 'secondary'"
                    class="self-start capitalize"
                >
                    <CheckCircle v-if="timetable.status === 'published'" class="mr-1 h-3 w-3" />
                    {{ timetable.status }}
                </Badge>
                <span
                    v-if="timetable.status === 'published' && timetable.published_at"
                    class="self-start text-xs text-muted-foreground"
                >
                    {{ timetable.published_at }}
                </span>

                <!-- Fill progress chip -->
                <span
                    v-if="periods.length > 0"
                    class="self-start rounded-full border px-2.5 py-0.5 text-xs font-medium"
                    :class="fillProgress === totalSlots && totalSlots > 0
                        ? 'border-green-200 bg-green-50 text-green-700 dark:border-green-800 dark:bg-green-950 dark:text-green-400'
                        : 'border-border bg-muted text-muted-foreground'"
                >
                    {{ fillProgress }} / {{ totalSlots }} slots
                </span>

                <!-- Download PDF -->
                <a :href="timetableDownload.url({ academic_class: academicClass.uuid, term: term.uuid })">
                    <Button variant="outline" size="sm">
                        <Download class="mr-1.5 h-3.5 w-3.5" />
                        Download PDF
                    </Button>
                </a>

                <!-- Manage Periods -->
                <Link v-if="academicClass.division" :href="periodsIndex.url({ division: academicClass.division.uuid })">
                    <Button variant="outline" size="sm">
                        <CalendarCheck class="mr-1.5 h-3.5 w-3.5" />
                        Manage Periods
                    </Button>
                </Link>

                <!-- Publish -->
                <form v-if="canEdit && timetable.status === 'draft'" @submit.prevent="publishTimetable">
                    <Button type="submit" size="sm" :disabled="publishing">
                        <CheckCircle class="mr-1.5 h-3.5 w-3.5" />
                        {{ publishing ? 'Publishing…' : 'Publish' }}
                    </Button>
                </form>
            </div>
        </div>

        <!-- Term tabs -->
        <div v-if="terms.length > 1" class="flex flex-wrap gap-2">
            <Link
                v-for="t in terms"
                :key="t.uuid"
                :href="timetableShow.url({ academic_class: academicClass.uuid, term: t.uuid })"
                preserve-scroll
            >
                <Button :variant="term.uuid === t.uuid ? 'default' : 'outline'" size="sm">
                    {{ t.name }}
                </Button>
            </Link>
        </div>

        <!-- No periods warning -->
        <div
            v-if="periods.length === 0"
            class="rounded-md border border-border bg-muted/40 px-4 py-8 text-center text-muted-foreground"
        >
            No periods configured for this division yet.
            <Link
                v-if="academicClass.division"
                :href="periodsIndex.url({ division: academicClass.division.uuid })"
                class="ml-1 underline"
            >
                Add periods →
            </Link>
        </div>

        <!-- Timetable grid -->
        <div v-else class="overflow-x-auto rounded-md border">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-muted/50">
                        <th class="whitespace-nowrap border-b border-r px-3 py-2 text-left font-semibold text-xs">
                            Period
                        </th>
                        <th
                            v-for="day in activeDays"
                            :key="day.iso"
                            class="whitespace-nowrap border-b border-r px-3 py-2 text-center font-semibold text-xs last:border-r-0"
                        >
                            {{ day.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="period in periods"
                        :key="period.uuid"
                        :class="period.is_break ? 'bg-muted/20' : 'odd:bg-white dark:odd:bg-transparent'"
                    >
                        <!-- Period label -->
                        <td class="border-b border-r px-3 py-1.5">
                            <div class="whitespace-nowrap font-medium text-xs">{{ period.name }}</div>
                            <div class="text-[11px] text-muted-foreground">
                                {{ period.start_time }} – {{ period.end_time }}
                            </div>
                            <Badge v-if="period.is_break" variant="outline" class="mt-0.5 h-4 px-1 text-[10px]">
                                Break
                            </Badge>
                        </td>

                        <!-- Day cells -->
                        <td
                            v-for="(day, dayIndex) in activeDays"
                            :key="day.iso"
                            class="border-b border-r p-1 last:border-r-0"
                            :class="period.is_break ? 'bg-muted/30' : ''"
                        >
                            <!-- Break: show merged label in first cell only, blank others -->
                            <template v-if="period.is_break">
                                <div class="flex h-full min-h-[42px] items-center justify-center">
                                    <span v-if="dayIndex === 0" class="text-xs text-muted-foreground/50 italic">break</span>
                                </div>
                            </template>
                            <TimetableCell
                                v-else
                                :entry="entryMap[`${period.uuid}_${day.iso}`] ?? null"
                                :period-uuid="period.uuid"
                                :period-name="period.name"
                                :day-of-week="day.iso"
                                :day-label="day.label"
                                :timetable-uuid="timetable.uuid"
                                :allocations="allocations"
                                :classrooms="classrooms"
                                :can-edit="canEdit && timetable.status === 'draft'"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- No allocations hint -->
        <p v-if="periods.length > 0 && allocations.length === 0" class="text-sm text-muted-foreground">
            No subject allocations found for this class. Assign subjects first before filling the timetable.
        </p>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { publish } from '@/routes/school/timetable-management/timetables';
import { show as timetableShow, download as timetableDownload } from '@/routes/school/class-management/academic-classes/terms/timetable';
import { index as periodsIndex } from '@/routes/school/class-management/divisions/periods';
import { show as academicClassShow } from '@/routes/school/class-management/academic-classes';
import TimetableCell from './partials/TimetableCell.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { CalendarCheck, CheckCircle, Download } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Types ──────────────────────────────────────────────────────────────────────

interface PeriodItem {
    uuid: string;
    name: string;
    start_time: string;
    end_time: string;
    is_break: boolean;
}

interface AllocationOption {
    uuid: string;
    label: string;
}

interface ClassroomOption {
    uuid: string;
    name: string;
}

interface EntryData {
    uuid: string;
    day_of_week: number;
    period_uuid: string;
    notes: string | null;
    subjectAllocation: {
        uuid: string;
        subject: { name: string; code: string };
        teacher: { name: string } | null;
    } | null;
    classRoom: { uuid: string; name: string } | null;
}

interface Props {
    timetable: { uuid: string; status: 'draft' | 'published'; published_at: string | null };
    academicClass: {
        uuid: string;
        name: string;
        division: { uuid: string; name: string } | null;
        session: { uuid: string; name: string } | null;
    };
    term: { uuid: string; name: string };
    periods: PeriodItem[];
    entries: EntryData[];
    allocations: AllocationOption[];
    classrooms: ClassroomOption[];
    workingDays: number[];
    canEdit: boolean;
    terms: { uuid: string; name: string }[];
}

const props = defineProps<Props>();

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.academicClass.name, href: academicClassShow.url({ academic_class: props.academicClass.uuid }) },
    { title: props.term.name, href: '#' },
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

// ── Entry lookup map ───────────────────────────────────────────────────────────

const entryMap = computed<Record<string, EntryData>>(() => {
    const map: Record<string, EntryData> = {};
    for (const entry of props.entries) {
        map[`${entry.period_uuid}_${entry.day_of_week}`] = entry;
    }
    return map;
});

// ── Fill progress ──────────────────────────────────────────────────────────────

const teachablePeriods = computed(() => props.periods.filter((p) => !p.is_break));

const totalSlots = computed(() => teachablePeriods.value.length * activeDays.value.length);

const fillProgress = computed(() =>
    teachablePeriods.value.reduce((count, period) => {
        return count + activeDays.value.filter((day) => !!entryMap.value[`${period.uuid}_${day.iso}`]).length;
    }, 0),
);

// ── Publish ────────────────────────────────────────────────────────────────────

const publishing = ref(false);

function publishTimetable() {
    publishing.value = true;
    router.post(
        publish.url({ timetable: props.timetable.uuid }),
        {},
        {
            preserveScroll: true,
            onFinish: () => { publishing.value = false; },
        },
    );
}
</script>

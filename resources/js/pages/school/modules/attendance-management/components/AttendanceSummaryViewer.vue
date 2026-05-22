<template>
    <SchoolLayout container :title="pageTitle" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Attendance Summary</h2>
                <p class="text-muted-foreground">{{ subtitle }}</p>
            </div>
                <Link :href="attendanceUrl" class="self-end lg:self-start sm:self-auto">
                    <Button variant="outline" size="sm">
                        <CalendarDays class="mr-2 h-4 w-4" />
                        Take Attendance
                    </Button>
                </Link>
            
        </div>

        <!-- Stats cards + Donut -->
        <div class="grid gap-4 lg:grid-cols-5">

            <!-- Donut chart -->
            <Card class="flex flex-col lg:col-span-2">
                <CardHeader class="pb-1 pt-4">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Overall Breakdown</CardTitle>
                </CardHeader>
                <CardContent class="flex flex-1 items-center justify-center p-4">
                    <div class="h-52 w-full">
                        <AttendanceDonut
                            :present="totalPresent"
                            :absent="totalAbsent"
                            :late="totalLate"
                            :excused="totalExcused"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Stat cards (right, 3 cols) -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:col-span-3 lg:content-start">
                <Card>
                    <CardContent class="pt-4">
                        <p class="text-xs text-muted-foreground">Total Sessions</p>
                        <p class="text-2xl font-bold">{{ totalSessions }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="pt-4">
                        <p class="text-xs text-muted-foreground">{{ memberLabel }}</p>
                        <p class="text-2xl font-bold">{{ summary.length }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="pt-4">
                        <p class="text-xs text-muted-foreground">Avg Attendance</p>
                        <p class="text-2xl font-bold">{{ avgAttendance }}%</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="pt-4">
                        <p class="text-xs text-muted-foreground">Male</p>
                        <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ maleCount }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="pt-4">
                        <p class="text-xs text-muted-foreground">Female</p>
                        <p class="text-2xl font-bold text-pink-600 dark:text-pink-400">{{ femaleCount }}</p>
                    </CardContent>
                </Card>
            </div>

        </div>

        <!-- Summary table -->
        <Card>
            <CardHeader class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-b pb-3">
                <div class="flex flex-col gap-1">
                    <CardTitle class="text-base">{{ tableTitle }}</CardTitle>
                    <CardDescription>{{ tableDescription }}</CardDescription>
                </div>
                <!-- Filter -->
                <div class="flex flex-col gap-2">
                    <!-- Chips row: terms + Custom + Clear -->
                    <div class="flex flex-wrap justify-end gap-1.5">
                        <Button
                            v-for="term in terms"
                            :key="term.uuid"
                            variant="outline"
                            size="sm"
                            class="h-7 px-2 text-xs"
                            :class="{ 'border-primary bg-primary/10 font-medium': isTermActive(term) }"
                            @click="selectTerm(term)"
                        >
                            {{ term.name }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-7 px-2 text-xs"
                            :class="{ 'border-primary bg-primary/10 font-medium': customMode }"
                            @click="activateCustom"
                        >
                            Custom
                        </Button>
                    </div>
                    <!-- Active range indicator -->
                    <div v-if="props.dateFrom || props.dateTo" class="flex items-center gap-1.5">
                        <CalendarDays class="h-3.5 w-3.5 text-muted-foreground shrink-0" />
                        <span class="text-xs text-muted-foreground">
                            {{ props.dateFrom ?? '…' }} &ndash; {{ props.dateTo ?? '…' }}
                        </span>
                        <Button
                            size="sm"
                            variant="outline"
                            class="ml-0.5 text-muted-foreground hover:text-foreground transition-colors"
                            @click="clearFilter"
                            aria-label="Clear filter"
                        >
                            <X class="h-3 w-3" />
                        </Button>
                    </div>
                </div>

                <!-- Custom date range dialog -->
                <Dialog v-model:open="dialogOpen">
                    <DialogScrollContent class="sm:max-w-fit">
                        <DialogHeader>
                            <DialogTitle>Custom Date Range</DialogTitle>
                        </DialogHeader>
                        <div class="flex justify-center py-2">
                            <RangeCalendar v-model="rangeValue" :number-of-months="1" class="sm:hidden" />
                            <RangeCalendar v-model="rangeValue" :number-of-months="2" class="hidden sm:block" />
                        </div>
                        <DialogFooter>
                            <Button variant="outline" @click="dialogOpen = false">Cancel</Button>
                            <Button @click="applyFilter" :disabled="!rangeValue.start && !rangeValue.end">
                                Apply
                            </Button>
                        </DialogFooter>
                    </DialogScrollContent>
                </Dialog>
            </CardHeader>
            <CardContent class="p-0">
                <div v-if="summary.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                    {{ emptyMessage }}
                </div>
                <div v-else class="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="w-10 text-center">#</TableHead>
                                <TableHead class="min-w-[180px]">{{ memberColumnLabel }}</TableHead>
                                <TableHead class="w-24 text-center text-green-700 dark:text-green-400">Present</TableHead>
                                <TableHead class="w-20 text-center text-amber-600 dark:text-amber-400">Late</TableHead>
                                <TableHead class="w-24 text-center text-red-600 dark:text-red-400">Absent</TableHead>
                                <TableHead class="w-24 text-center text-blue-600 dark:text-blue-400">Excused</TableHead>
                                <TableHead class="w-24 text-center">Sessions</TableHead>
                                <TableHead class="w-28 text-right">Attendance%</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="(row, idx) in sortedSummary" :key="row.uuid">
                                <TableCell class="text-center text-xs text-muted-foreground">{{ idx + 1 }}</TableCell>
                                <TableCell class="font-medium">{{ row.name }}</TableCell>
                                <TableCell class="text-center">
                                    <Badge class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                                        {{ row.present }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-center">
                                    <Badge class="bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100">
                                        {{ row.late }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-center">
                                    <Badge v-if="row.absent > 0" class="bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-100">
                                        {{ row.absent }}
                                    </Badge>
                                    <span v-else class="text-xs text-muted-foreground">0</span>
                                </TableCell>
                                <TableCell class="text-center">
                                    <Badge class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">
                                        {{ row.excused }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-center text-sm tabular-nums">
                                    {{ row.total_taken }} / {{ totalSessions }}
                                </TableCell>
                                <TableCell class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <div class="h-1.5 w-16 overflow-hidden rounded-full bg-muted">
                                            <div
                                                class="h-full rounded-full"
                                                :class="percentageBarClass(row.percentage)"
                                                :style="{ width: `${row.percentage ?? 0}%` }"
                                            />
                                        </div>
                                        <span
                                            class="w-12 text-right tabular-nums text-sm font-semibold"
                                            :class="percentageTextClass(row.percentage)"
                                        >
                                            {{ row.percentage !== null ? `${row.percentage}%` : '—' }}
                                        </span>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </CardContent>
        </Card>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { RangeCalendar } from '@/components/ui/range-calendar';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AttendanceDonut from './AttendanceDonut.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { parseDate } from '@internationalized/date';
import { router, Link } from '@inertiajs/vue3';
import { CalendarDays, X } from 'lucide-vue-next';
import { computed, ref, shallowRef } from 'vue';
import type { DateRange } from 'reka-ui';

// ── Types ─────────────────────────────────────────────────────────────────────

export interface SummaryRow {
    id:             number;
    uuid:           string;
    name:           string;
    present:        number;
    absent:         number;
    late:           number;
    excused:        number;
    total_taken:    number;
    total_sessions: number;
    percentage:     number | null;
}

interface Props {
    // Layout
    pageTitle:         string;
    subtitle:          string;
    breadcrumbs:       BreadcrumbItem[];
    // URLs
    attendanceUrl:     string;
    summaryUrl:        string;
    // Display labels
    memberLabel:       string;   // stat card label: "Students" | "Staff Members"
    memberColumnLabel: string;   // table column header: "Student" | "Staff Member"
    tableTitle:        string;   // "Per-Student Breakdown" | "Per-Staff Breakdown"
    tableDescription:  string;
    emptyMessage:      string;
    // Data
    summary:           SummaryRow[];
    totalSessions:     number;
    terms:             { uuid: string; name: string; start_date: string; end_date: string }[];
    maleCount:         number;
    femaleCount:       number;
    // Date range filter
    dateFrom?:         string;
    dateTo?:           string;
}

const props = defineProps<Props>();

// ── Filter state ──────────────────────────────────────────────────────────────

// Determine whether the current server dates match any term (term mode) or not (custom mode)
const isCustomActive = (): boolean => {
    if (!props.dateFrom && !props.dateTo) return false;
    return !props.terms.some(
        (t) => t.start_date === props.dateFrom && t.end_date === props.dateTo,
    );
};

const customMode = ref(isCustomActive());
const dialogOpen = ref(false);

const rangeValue = shallowRef<DateRange>({
    start: props.dateFrom ? parseDate(props.dateFrom) : undefined,
    end:   props.dateTo   ? parseDate(props.dateTo)   : undefined,
});


const isTermActive = (term: { start_date: string; end_date: string }): boolean =>
    props.dateFrom === term.start_date && props.dateTo === term.end_date;

const selectTerm = (term: { start_date: string; end_date: string }) => {
    router.get(
        props.summaryUrl,
        { date_from: term.start_date, date_to: term.end_date },
        { preserveState: false },
    );
};

const activateCustom = () => {
    customMode.value = true;
    dialogOpen.value = true;
};

const applyFilter = () => {
    dialogOpen.value = false;
    const { start, end } = rangeValue.value;
    router.get(
        props.summaryUrl,
        {
            ...(start ? { date_from: start.toString() } : {}),
            ...(end   ? { date_to:   end.toString()   } : {}),
        },
        { preserveState: false },
    );
};

const clearFilter = () => {
    customMode.value = false;
    rangeValue.value = { start: undefined, end: undefined };
    router.get(props.summaryUrl, {}, { preserveState: false });
};

// ── Derived ───────────────────────────────────────────────────────────────────

const sortedSummary = computed(() =>
    [...props.summary].sort((a, b) => (b.percentage ?? 0) - (a.percentage ?? 0))
);

const totalPresent  = computed(() => props.summary.reduce((s, r) => s + r.present, 0));
const totalAbsent   = computed(() => props.summary.reduce((s, r) => s + r.absent, 0));
const totalLate     = computed(() => props.summary.reduce((s, r) => s + r.late, 0));
const totalExcused  = computed(() => props.summary.reduce((s, r) => s + r.excused, 0));

const avgAttendance = computed(() => {
    if (props.summary.length === 0) return 0;
    const validRows = props.summary.filter((r) => r.percentage !== null);
    if (validRows.length === 0) return 0;
    const total = validRows.reduce((sum, r) => sum + (r.percentage ?? 0), 0);
    return Math.round(total / validRows.length);
});

// ── Helpers ───────────────────────────────────────────────────────────────────

const percentageBarClass = (pct: number | null): string => {
    if (pct === null) return 'bg-muted-foreground';
    if (pct >= 90) return 'bg-green-500';
    if (pct >= 75) return 'bg-amber-500';
    return 'bg-red-500';
};

const percentageTextClass = (pct: number | null): string => {
    if (pct === null) return 'text-muted-foreground';
    if (pct >= 90) return 'text-green-600 dark:text-green-400';
    if (pct >= 75) return 'text-amber-600 dark:text-amber-400';
    return 'text-red-600 dark:text-red-400';
};
</script>

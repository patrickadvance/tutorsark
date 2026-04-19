<template>
    <SchoolLayout container :title="pageTitle" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Page header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Take Attendance</h2>
                <p class="mt-1 text-sm text-muted-foreground">{{ subtitle }}</p>
            </div>
            <Link :href="summaryUrl">
                <Button variant="outline" size="sm">
                    <BarChart3 class="mr-2 h-4 w-4" />
                    View Summary
                </Button>
            </Link>
        </div>

        <!-- Day-status banner (half-days only) -->
        <div
            v-if="props.dayStatus.status === 'half_day'"
            class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-950/30 dark:text-blue-300"
        >
            <CalendarClock class="mt-0.5 h-4 w-4 shrink-0" />
            <div>
                <p class="font-medium">Half-day — {{ props.dayStatus.event_title }}</p>
                <p class="mt-0.5 text-xs opacity-80">
                    The {{ props.dayStatus.half_day_period }} session is off
                    <span v-if="props.dayStatus.applies_to && props.dayStatus.applies_to !== 'all'">for {{ props.dayStatus.applies_to }}</span>.
                    Attendance can still be taken.
                </p>
            </div>
        </div>

        <!-- Empty state -->
        <Card v-if="members.length === 0">
            <CardContent class="flex flex-col items-center gap-3 py-20 text-center text-muted-foreground">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                    <Users class="h-6 w-6 opacity-40" />
                </div>
                <div>
                    <p class="font-medium text-foreground">{{ emptyTitle }}</p>
                    <p class="mt-0.5 text-sm">{{ emptyMessage }}</p>
                </div>
            </CardContent>
        </Card>

        <!-- Blocked state (holiday or non-school day) — replace entire attendance UI -->
        <Card v-else-if="props.dayStatus.status === 'holiday' || props.dayStatus.status === 'weekend'" class="overflow-hidden">
            <!-- Coloured top stripe -->
            <div
                class="h-1.5 w-full bg-linear-to-r"
                :class="props.dayStatus.status === 'holiday'
                    ? 'from-red-400 to-rose-500'
                    : 'from-slate-300 to-slate-400 dark:from-slate-600 dark:to-slate-700'"
            />

            <CardContent class="flex flex-col items-center gap-6 px-6 py-16 text-center sm:px-12">
                <!-- Icon badge -->
                <div
                    class="relative flex h-20 w-20 items-center justify-center rounded-full ring-8"
                    :class="props.dayStatus.status === 'holiday'
                        ? 'bg-red-50 ring-red-50/60 dark:bg-red-950/40 dark:ring-red-950/20'
                        : 'bg-slate-100 ring-slate-100/60 dark:bg-slate-800/40 dark:ring-slate-800/20'"
                >
                    <Ban v-if="props.dayStatus.status === 'holiday'" class="h-9 w-9 text-red-500" />
                    <CalendarClock v-else class="h-9 w-9 text-slate-400 dark:text-slate-500" />
                </div>

                <!-- Text -->
                <div class="space-y-1.5 max-w-sm">
                    <p class="text-xl font-bold tracking-tight text-foreground">
                        {{ props.dayStatus.status === 'holiday'
                            ? (props.dayStatus.event_title ?? 'Public Holiday')
                            : 'Non-school day' }}
                    </p>
                    <p class="text-sm text-muted-foreground leading-relaxed">
                        {{ props.dayStatus.status === 'holiday'
                            ? 'Attendance recording is disabled for today. Navigate to another date to take attendance.'
                            : 'This day is not in the school schedule. Configure working days in Settings to change this.' }}
                    </p>
                </div>

                <!-- Type badge -->
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium"
                    :class="props.dayStatus.status === 'holiday'
                        ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-950/30 dark:text-red-400'
                        : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800/30 dark:text-slate-400'"
                >
                    <span
                        class="h-1.5 w-1.5 rounded-full"
                        :class="props.dayStatus.status === 'holiday' ? 'bg-red-500' : 'bg-slate-400'"
                    />
                    {{ props.dayStatus.status === 'holiday'
                        ? (props.dayStatus.event_type === 'break' ? 'School Break' : 'Holiday')
                        : 'Weekend / Non-working day' }}
                </span>

                <!-- Date navigator -->
                <div class="flex flex-col items-center gap-2 pt-2">
                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Browse another date</p>
                    <div class="inline-flex items-center rounded-lg border bg-background shadow-sm">
                        <Button variant="ghost" size="icon" class="h-9 w-9 rounded-r-none border-r" @click="changeDate(-1)">
                            <ChevronLeft class="h-4 w-4" />
                        </Button>
                        <input
                            v-model="form.date"
                            type="date"
                            class="h-9 w-40 bg-transparent px-3 text-center text-sm font-medium focus:outline-none"
                            @change="onDateChange"
                        />
                        <Button variant="ghost" size="icon" class="h-9 w-9 rounded-l-none border-l" @click="changeDate(1)">
                            <ChevronRight class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <template v-else>

            <!-- Controls card -->
            <Card>
                <CardContent class="p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                        <!-- Date navigator + save status -->
                        <div class="flex items-center gap-2">
                            <div class="inline-flex items-center rounded-lg border bg-background shadow-sm">
                                <Button variant="ghost" size="icon" class="h-9 w-9 rounded-r-none border-r" @click="changeDate(-1)">
                                    <ChevronLeft class="h-4 w-4" />
                                </Button>
                                <input
                                    v-model="form.date"
                                    type="date"
                                    class="h-9 w-40 bg-transparent px-3 text-center text-sm font-medium focus:outline-none"
                                    @change="onDateChange"
                                />
                                <Button variant="ghost" size="icon" class="h-9 w-9 rounded-l-none border-l" @click="changeDate(1)">
                                    <ChevronRight class="h-4 w-4" />
                                </Button>
                            </div>
                            <span
                                v-if="isAlreadySaved"
                                class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700 dark:bg-green-900/40 dark:text-green-400"
                            >
                                <CheckCircle class="h-3.5 w-3.5" />
                                Saved
                            </span>
                        </div>

                        <!-- Action buttons -->
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Autosave -->
                            <AutosaveControl
                                ref="autosaveControl"
                                :on-save="save"
                                :default-interval="5"
                            />

                            <Button
                                size="sm"
                                class="min-w-[90px]"
                                :disabled="form.processing"
                                @click="save"
                            >
                                <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                <Save v-else class="mr-2 h-4 w-4" />
                                {{ form.processing ? 'Saving…' : 'Save' }}
                            </Button>
                            <Link v-if="scannerUrl" :href="scannerUrl">
                                <Button variant="outline" size="sm">
                                    <Scan class="mr-1.5 h-3.5 w-3.5" />
                                    QR Scanner
                                </Button>
                            </Link>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Live stats -->
            <div class="grid grid-cols-3 gap-3">
                <!-- Total -->
                <div class="flex items-center gap-3 rounded-xl border px-4 py-3">
                    <Users class="h-5 w-5 shrink-0 text-muted-foreground" />
                    <div class="min-w-0">
                        <p class="text-xl font-bold leading-none">{{ members.length }}</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">Total</p>
                    </div>
                </div>
                <!-- Present -->
                <div class="flex items-center gap-3 rounded-xl border bg-green-50/60 px-4 py-3 dark:bg-green-950/20">
                    <UserCheck class="h-5 w-5 shrink-0 text-green-600 dark:text-green-400" />
                    <div class="min-w-0">
                        <p class="text-xl font-bold leading-none text-green-600 dark:text-green-400">{{ liveStats.present }}</p>
                        <p class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground">
                            Present
                            <span
                                v-if="liveStats.late > 0"
                                class="inline-flex items-center gap-0.5 rounded-sm bg-amber-100 px-1 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-950/50 dark:text-amber-400"
                            >
                                <Clock class="h-2.5 w-2.5" />{{ liveStats.late }} late
                            </span>
                        </p>
                    </div>
                </div>
                <!-- Absent -->
                <div class="flex items-center gap-3 rounded-xl border bg-red-50/60 px-4 py-3 dark:bg-red-950/20">
                    <UserX class="h-5 w-5 shrink-0 text-red-600 dark:text-red-400" />
                    <div class="min-w-0">
                        <p class="text-xl font-bold leading-none text-red-600 dark:text-red-400">{{ liveStats.absent }}</p>
                        <p class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground">
                            Absent
                            <span
                                v-if="liveStats.excused > 0"
                                class="inline-flex items-center gap-0.5 rounded-sm bg-blue-100 px-1 py-0.5 text-[10px] font-semibold text-blue-700 dark:bg-blue-950/50 dark:text-blue-400"
                            >
                                {{ liveStats.excused }} excused
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Attendance table -->
            <Card class="overflow-hidden">
                <CardHeader class="border-b bg-muted/30 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <Search class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <input
                            v-model="memberSearch"
                            type="text"
                            :placeholder="searchPlaceholder"
                            class="flex-1 bg-transparent text-sm focus:outline-none"
                        />
                        <span v-if="memberSearch" class="shrink-0 text-xs text-muted-foreground">
                            {{ visibleMembers.length }} / {{ members.length }}
                        </span>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div v-if="visibleMembers.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                        No {{ memberLabel.toLowerCase() }}s match "{{ memberSearch }}".
                    </div>
                    <Table v-else>
                        <TableHeader>
                            <TableRow class="hover:bg-transparent">
                                <TableHead class="w-12 text-center">#</TableHead>
                                <TableHead class="min-w-40">{{ memberLabel }}</TableHead>
                                <TableHead class="min-w-24">Status</TableHead>
                                <TableHead class="min-w-24">Check-in</TableHead>
                                <TableHead class="min-w-24">Check-out</TableHead>
                                <TableHead class="min-w-48">Remarks</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="(member, idx) in visibleMembers"
                                :key="member.id"
                                class="transition-colors duration-150"
                                :class="rowClass(member.id)"
                            >
                                <TableCell class="text-center text-xs text-muted-foreground">{{ idx + 1 }}</TableCell>
                                <TableCell>
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary uppercase">
                                            {{ member.name.charAt(0) }}
                                        </div>
                                        <span class="text-sm font-medium">{{ member.name }}</span>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <!-- Present (on time) -->
                                    <span
                                        v-if="form.records[member.id]?.status === 'present' && !form.records[member.id]?.is_late"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700 dark:border-green-800 dark:bg-green-950/30 dark:text-green-400"
                                    >
                                        <UserCheck class="h-3 w-3" />
                                        Present
                                    </span>
                                    <!-- Present (late) -->
                                    <span
                                        v-else-if="form.records[member.id]?.status === 'present'"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-400"
                                    >
                                        <UserCheck class="h-3 w-3" />
                                        Present
                                        <span class="mx-0.5 h-3 w-px bg-amber-300 dark:bg-amber-700" />
                                        <Clock class="h-2.5 w-2.5 opacity-80" />
                                        <span class="text-[10px] opacity-80">Late</span>
                                    </span>
                                    <!-- Absent (excused) -->
                                    <span
                                        v-else-if="props.recordMap[member.id]?.is_excused"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-300 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 dark:border-blue-700 dark:bg-blue-950/30 dark:text-blue-400"
                                    >
                                        <UserX class="h-3 w-3" />
                                        Absent
                                        <span class="mx-0.5 h-3 w-px bg-blue-300 dark:bg-blue-700" />
                                        <span class="text-[10px] opacity-80">Excused</span>
                                    </span>
                                    <!-- Absent (unexcused) -->
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 dark:border-red-800 dark:bg-red-950/30 dark:text-red-400"
                                    >
                                        <UserX class="h-3 w-3" />
                                        Absent
                                    </span>
                                </TableCell>
                                <!-- Check-in -->
                                <TableCell>
                                    <!-- Saved & locked -->
                                    <div
                                        v-if="props.recordMap[member.id]?.check_in"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                        title="Check-in time is locked"
                                    >
                                        <Lock class="h-3 w-3" />
                                        {{ props.recordMap[member.id].check_in }}
                                    </div>
                                    <!-- Stamped, unsaved -->
                                    <div
                                        v-else-if="form.records[member.id].check_in"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-amber-400 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-950/30 dark:text-amber-400"
                                        title="Not saved yet"
                                    >
                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-amber-400" />
                                        {{ form.records[member.id].check_in }}
                                    </div>
                                    <!-- Not stamped yet -->
                                    <button
                                        v-else
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors"
                                        :class="willBeLate
                                            ? 'border-amber-400 bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-950/30 dark:text-amber-400'
                                            : 'border-green-400 bg-green-50 text-green-700 hover:bg-green-100 dark:bg-green-950/30 dark:text-green-400 dark:hover:bg-green-950/50'"
                                        @click="setCheckIn(member.id, nowTime())"
                                    >
                                        <LogIn class="h-3 w-3" />
                                        {{ willBeLate ? 'Late check-in' : 'Check-in' }}
                                    </button>
                                </TableCell>
                                <!-- Check-out -->
                                <TableCell>
                                    <!-- Saved & locked -->
                                    <div
                                        v-if="props.recordMap[member.id]?.check_out"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                        title="Check-out time is locked"
                                    >
                                        <Lock class="h-3 w-3" />
                                        {{ props.recordMap[member.id].check_out }}
                                    </div>
                                    <!-- Stamped, unsaved -->
                                    <div
                                        v-else-if="form.records[member.id].check_out"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-amber-400 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-950/30 dark:text-amber-400"
                                        title="Not saved yet"
                                    >
                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-amber-400" />
                                        {{ form.records[member.id].check_out }}
                                    </div>
                                    <!-- Not stamped yet -->
                                    <button
                                        v-else
                                        type="button"
                                        :disabled="!form.records[member.id].check_in"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-orange-400 bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-700 transition-colors hover:bg-orange-100 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-orange-950/30 dark:text-orange-400"
                                        :title="!form.records[member.id].check_in ? 'Check-in first' : ''"
                                        @click="setCheckOut(member.id)"
                                    >
                                        <LogOut class="h-3 w-3" />
                                        Check-out
                                    </button>
                                </TableCell>
                                <!-- Remarks -->
                                <TableCell>
                                    <div class="relative">
                                        <textarea
                                            v-model="form.records[member.id].remarks"
                                            placeholder="Add remark…"
                                            maxlength="500"
                                            rows="2"
                                            class="w-full resize-none bg-transparent text-xs text-foreground placeholder:text-muted-foreground/50 focus:outline-none"
                                        />
                                        <span
                                            v-if="isRemarksUnsaved(member.id)"
                                            class="absolute right-0 top-0.5 h-1.5 w-1.5 rounded-full bg-amber-400"
                                            title="Unsaved"
                                        />
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Previously taken dates -->
            <div v-if="takenDates.length > 0" class="flex flex-wrap items-center gap-2">
                <span class="shrink-0 text-xs font-medium text-muted-foreground">Previously taken:</span>
                <button
                    v-for="d in sortedTakenDates"
                    :key="d"
                    type="button"
                    class="rounded-full border px-2.5 py-0.5 text-xs transition-colors hover:bg-muted"
                    :class="d === selectedDate
                        ? 'border-primary bg-primary/10 font-semibold text-primary'
                        : 'text-muted-foreground'"
                    @click="navigateTo(d)"
                >
                    {{ formatShortDate(d) }}
                </button>
            </div>

        </template>

    </SchoolLayout>
</template>

<script setup lang="ts">
import AutosaveControl from '@/components/AutosaveControl.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    Ban,
    BarChart3,
    CalendarClock,
    CheckCircle,
    Clock,
    Lock,
    LogIn,
    LogOut,
    Loader2,
    Save,
    Scan,
    Search,
    UserCheck,
    UserX,
    Users,
    ChevronLeft,
    ChevronRight,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface AttendableMember { id: number; uuid: string; name: string }


interface DayStatus {
    status:          'open' | 'weekend' | 'holiday' | 'half_day';
    event_title:     string | null;
    event_type:      string | null;
    half_day_period: string | null;
    applies_to:      string | null;
}

interface Props {
    // Layout / display
    pageTitle:         string;
    subtitle:          string;
    breadcrumbs:       BreadcrumbItem[];
    memberLabel:       string;        // "Student" | "Staff Member"
    searchPlaceholder: string;        // "Search student…" | "Search staff…"
    emptyTitle:        string;
    emptyMessage:      string;
    // Data
    members:           AttendableMember[];
    isSaved:           boolean;
    recordMap:         Record<number, { status: string; is_late: boolean; is_excused: boolean; remarks: string | null; check_in: string | null; check_out: string | null }>;
    takenDates:        string[];
    selectedDate:      string;
    // Calendar / late detection
    dayStatus:         DayStatus;
    lateAfter:         string | null; // HH:MM cutoff after which check-in is LATE
    // URLs (strings — no route coupling inside this component)
    storeUrl:          string;
    indexUrl:          string;
    summaryUrl:        string;
    scannerUrl?:       string;
}

const props = defineProps<Props>();

// ── Form state ────────────────────────────────────────────────────────────────

interface RecordState { status: string; is_late: boolean; remarks: string; check_in: string; check_out: string }

const buildRecords = (): Record<number, RecordState> => {
    const out: Record<number, RecordState> = {};
    for (const member of props.members) {
        const saved = props.recordMap[member.id];
        out[member.id] = {
            status:   saved?.status   ?? 'absent',
            is_late:  saved?.is_late  ?? false,
            remarks:  saved?.remarks  ?? '',
            check_in: saved?.check_in ?? '',
            check_out: saved?.check_out ?? '',
        };
    }
    return out;
};

const form = useForm<{ date: string; records: Record<number, RecordState> }>({
    date:    props.selectedDate,
    records: buildRecords(),
});

watch(() => [props.selectedDate, props.recordMap], () => {
    form.date    = props.selectedDate;
    form.records = buildRecords();
}, { deep: true });

// ── Derived ───────────────────────────────────────────────────────────────────

const isAlreadySaved = computed(() => props.isSaved);

const memberSearch   = ref('');
const visibleMembers = computed(() => {
    const q = memberSearch.value.trim().toLowerCase();
    if (!q) return props.members;
    return props.members.filter(m => m.name.toLowerCase().includes(q));
});

const liveStats = computed(() => {
    let present = 0, absent = 0, late = 0, excused = 0;
    for (const [memberId, r] of Object.entries(form.records)) {
        if (r.status === 'present') {
            present++;
            if (r.is_late) late++;
        } else {
            absent++;
            if (props.recordMap[Number(memberId)]?.is_excused) excused++;
        }
    }
    return { present, absent, late, excused };
});

const sortedTakenDates = computed(() => [...props.takenDates].sort());

// ── Autosave ──────────────────────────────────────────────────────────────────

const autosaveControl = ref<InstanceType<typeof AutosaveControl> | null>(null);

watch(() => form.records, () => { autosaveControl.value?.markDirty(); }, { deep: true });

// ── Actions ───────────────────────────────────────────────────────────────────

const nowTime = (): string => {
    const t = new Date();
    return t.getHours().toString().padStart(2, '0') + ':' + t.getMinutes().toString().padStart(2, '0');
};

/** Reactive current time — updates every 30 s so willBeLate stays accurate. */
const currentTime = ref(nowTime());
let _timerId: ReturnType<typeof setInterval>;
onMounted(() => { _timerId = setInterval(() => { currentTime.value = nowTime(); }, 30_000); });
onUnmounted(() => clearInterval(_timerId));

/** Whether the current time is already past the late threshold. */
const willBeLate = computed((): boolean => {
    if (!props.lateAfter) return false;
    return currentTime.value > props.lateAfter;
});

const setCheckIn = (memberId: number, time: string) => {
    form.records[memberId].check_in = time;
    if (time) {
        form.records[memberId].status  = 'present';
        form.records[memberId].is_late = !!(props.lateAfter && time > props.lateAfter);
    } else {
        form.records[memberId].status  = 'absent';
        form.records[memberId].is_late = false;
    }
};

const setCheckOut = (memberId: number) => {
    form.records[memberId].check_out = nowTime();
};

const isRemarksUnsaved = (memberId: number): boolean =>
    form.records[memberId]?.remarks !== (props.recordMap[memberId]?.remarks ?? '');

const save = () => {
    const records = Object.entries(form.records).map(([memberId, r]) => ({
        attendable_id: Number(memberId),
        status:        r.status,
        is_late:       r.status === 'present' ? r.is_late : false,
        check_in:      r.check_in  || null,
        check_out:     r.check_out || null,
        remarks:       r.remarks   || null,
    }));
    form.transform((data) => ({ date: data.date, records }))
        .post(props.storeUrl, { preserveScroll: true });
};

// ── Date navigation ───────────────────────────────────────────────────────────

const changeDate = (direction: 1 | -1) => {
    const d = new Date(form.date);
    d.setDate(d.getDate() + direction);
    navigateTo(d.toISOString().slice(0, 10));
};

const onDateChange = () => navigateTo(form.date);

const navigateTo = (date: string) => {
    router.get(props.indexUrl, { date }, { preserveState: false, replace: true });
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatShortDate = (dateStr: string): string => {
    try {
        return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-GB', {
            day: 'numeric', month: 'short',
        });
    } catch { return dateStr; }
};

const rowClass = (memberId: number): string => {
    const record = form.records[memberId];
    if (!record) return '';
    if (record.status === 'absent')                    return 'bg-red-50/70 dark:bg-red-950/10';
    if (record.status === 'present' && record.is_late) return 'bg-amber-50/70 dark:bg-amber-950/10';
    return '';
};

</script>

<template>
    <SchoolLayout container title="Attendance" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header + Filters -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Attendance Overview</h2>
                <p class="text-muted-foreground">{{ formatDate(selectedDate) }}</p>
            </div>
            <input
                    type="date"
                    :value="selectedDate"
                    @change="applyFilter({ date: ($event.target as HTMLInputElement).value })"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                />
        </div>

        <!-- Stats + Donut -->
        <div class="grid gap-4 lg:grid-cols-5">

            <!-- Donut chart (2 cols) -->
            <Card class="flex flex-col lg:col-span-2">
                <CardHeader class="pb-1 pt-4">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Today's Breakdown</CardTitle>
                </CardHeader>
                <CardContent class="flex flex-1 items-center justify-center p-4">
                    <div class="h-52 w-full">
                        <AttendanceDonut
                            :present="stats.present"
                            :absent="stats.absent"
                            :late="stats.late"
                            :excused="stats.excused"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Right side: total cards (top) + status cards (bottom) -->
            <div class="flex flex-col gap-4 lg:col-span-3">
                <!-- Total stat cards -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Card v-for="stat in totalCards" :key="stat.label">
                        <CardContent class="flex flex-col items-center justify-center gap-1 py-4">
                            <component :is="stat.icon" :class="['h-5 w-5', stat.color]" />
                            <span class="text-2xl font-bold" :class="stat.color">{{ stat.value }}</span>
                            <span class="text-center text-xs text-muted-foreground">{{ stat.label }}</span>
                        </CardContent>
                    </Card>
                </div>

                <!-- Status stat cards (clickable to filter) -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Card
                        v-for="stat in statusCards"
                        :key="stat.label"
                        :class="['cursor-pointer transition-shadow hover:shadow-md', stat.bg]"
                        :style="stat.status === selectedStatus ? 'outline: 2px solid hsl(var(--primary)); outline-offset: 2px;' : ''"
                        @click="applyFilter({ status: stat.status })"
                    >
                        <CardContent class="flex flex-col items-center justify-center gap-1 py-4">
                            <component :is="stat.icon" :class="['h-5 w-5', stat.color]" />
                            <span class="text-2xl font-bold" :class="stat.color">{{ stat.value }}</span>
                            <span class="text-center text-xs text-muted-foreground">{{ stat.label }}</span>
                        </CardContent>
                    </Card>
                </div>
            </div>

        </div>

        <div class="grid gap-6 lg:grid-cols-5">

            <!-- Left: Classes + Departments tabs (2 cols) -->
            <Card class="lg:col-span-2">
                <Tabs v-model="activeTab" class="w-full">
                    <!-- Full-width underline tab strip -->
                    <TabsList class="h-11 w-full rounded-none border-b bg-transparent p-0">
                        <TabsTrigger
                            value="classes"
                            class="relative h-full flex-1 rounded-none border-b-2 border-transparent px-4 text-sm font-medium text-muted-foreground shadow-none transition-colors data-[state=active]:border-primary data-[state=active]:text-foreground data-[state=active]:shadow-none"
                        >
                            <div class="flex items-center justify-center gap-2">
                                <BookOpen class="h-4 w-4" />
                                <span>Classes</span>
                                <Badge variant="secondary" class="ml-1 h-4 min-w-5 px-1 text-[10px] tabular-nums">{{ classCards.total }}</Badge>
                            </div>
                        </TabsTrigger>
                        <TabsTrigger
                            value="departments"
                            class="relative h-full flex-1 rounded-none border-b-2 border-transparent px-4 text-sm font-medium text-muted-foreground shadow-none transition-colors data-[state=active]:border-primary data-[state=active]:text-foreground data-[state=active]:shadow-none"
                        >
                            <div class="flex items-center justify-center gap-2">
                                <Building2 class="h-4 w-4" />
                                <span>Departments</span>
                                <Badge variant="secondary" class="ml-1 h-4 min-w-5 px-1 text-[10px] tabular-nums">{{ departmentCards.total }}</Badge> 
                            </div>
                           </TabsTrigger>
                    </TabsList>

                    <!-- Search row -->
                    <div class="border-b px-3 py-2">
                        <input
                            v-if="activeTab === 'classes'"
                            v-model="classSearchInput"
                            type="text"
                            placeholder="Search classes…"
                            class="h-8 w-full rounded-md border border-input bg-background px-3 text-xs shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                        />
                        <input
                            v-else-if="activeTab === 'departments'"
                            v-model="deptSearchInput"
                            type="text"
                            placeholder="Search departments…"
                            class="h-8 w-full rounded-md border border-input bg-background px-3 text-xs shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                        />
                    </div>

                    <!-- Classes tab -->
                    <TabsContent value="classes" class="mt-0">
                        <CardContent class="p-0">
                            <div v-if="classCards.data.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                                No classes found.
                            </div>
                            <Table v-else>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Class</TableHead>
                                        <TableHead class="text-center">Status</TableHead>
                                        <TableHead class="text-right">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="cls in classCards.data"
                                        :key="cls.uuid"
                                        class="cursor-pointer"
                                        :class="props.selectedClass === cls.uuid ? 'bg-muted' : 'hover:bg-muted/50'"
                                        @click="selectClass(cls.uuid)"
                                    >
                                        <TableCell>
                                            <div class="font-medium text-sm leading-tight">{{ cls.name }}</div>
                                            <div class="text-xs text-muted-foreground">{{ cls.session_name }}</div>
                                        </TableCell>
                                        <TableCell class="text-center">
                                            <Badge
                                                v-if="cls.marked_today"
                                                class="bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300"
                                                variant="outline"
                                            >
                                                <CheckCircle class="mr-1 h-3 w-3" />Done
                                            </Badge>
                                            <Badge v-else variant="outline" class="text-muted-foreground">Pending</Badge>
                                        </TableCell>
                                        <TableCell class="text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <Link :href="attendanceIndex.url({ academic_class: cls.uuid })" @click.stop>
                                                    <Button size="sm" variant="outline" class="h-7 px-2 text-xs" :title="cls.marked_today ? 'Edit Attendance' : 'Take Attendance'">
                                                        <ClipboardList class="h-3.5 w-3.5" />
                                                    </Button>
                                                </Link>
                                                <Link :href="attendanceSummary.url({ academic_class: cls.uuid })" @click.stop>
                                                    <Button size="sm" variant="default" class="h-7 px-2 text-xs" title="Summary">
                                                        <BarChart3 class="h-3.5 w-3.5" />
                                                    </Button>
                                                </Link>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                        <CardFooter v-if="classCards.last_page > 1" class="flex items-center justify-between border-t px-4 py-2">
                            <span class="text-xs text-muted-foreground">Page {{ classCards.current_page }} of {{ classCards.last_page }}</span>
                            <div class="flex gap-1">
                                <Button size="sm" variant="outline" class="h-7 w-7 p-0" :disabled="classCards.current_page === 1" @click="applyFilter({ classes_page: classCards.current_page - 1 })">
                                    <ChevronLeft class="h-3.5 w-3.5" />
                                </Button>
                                <Button size="sm" variant="outline" class="h-7 w-7 p-0" :disabled="classCards.current_page >= classCards.last_page" @click="applyFilter({ classes_page: classCards.current_page + 1 })">
                                    <ChevronRight class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </CardFooter>
                    </TabsContent>

                    <!-- Departments tab -->
                    <TabsContent value="departments" class="mt-0">
                        <CardContent class="p-0">
                            <div v-if="departmentCards.data.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                                No departments found.
                            </div>
                            <Table v-else>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Department</TableHead>
                                        <TableHead class="text-center">Status</TableHead>
                                        <TableHead class="text-right">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="dept in departmentCards.data"
                                        :key="dept.uuid"
                                        class="cursor-pointer"
                                        :class="props.selectedDept === dept.uuid ? 'bg-muted' : 'hover:bg-muted/50'"
                                        @click="selectDept(dept.uuid)"
                                    >
                                        <TableCell>
                                            <div class="font-medium text-sm">{{ dept.name }}</div>
                                            <div class="text-xs text-muted-foreground">{{ dept.member_count }} staff</div>
                                        </TableCell>
                                        <TableCell class="text-center">
                                            <Badge
                                                v-if="dept.marked_today"
                                                class="bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300"
                                                variant="outline"
                                            >
                                                <CheckCircle class="mr-1 h-3 w-3" />Done
                                            </Badge>
                                            <Badge v-else variant="outline" class="text-muted-foreground">Pending</Badge>
                                        </TableCell>
                                        <TableCell class="text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <Link :href="deptAttendanceIndex.url({ department: dept.uuid })" @click.stop>
                                                    <Button size="sm" variant="outline" class="h-7 px-2 text-xs" :title="dept.marked_today ? 'Edit Attendance' : 'Take Attendance'">
                                                        <ClipboardList class="h-3.5 w-3.5" />
                                                    </Button>
                                                </Link>
                                                <Link :href="deptAttendanceSummary.url({ department: dept.uuid })" @click.stop>
                                                    <Button size="sm" variant="default" class="h-7 px-2 text-xs" title="Summary">
                                                        <BarChart3 class="h-3.5 w-3.5" />
                                                    </Button>
                                                </Link>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                        <CardFooter v-if="departmentCards.last_page > 1" class="flex items-center justify-between border-t px-4 py-2">
                            <span class="text-xs text-muted-foreground">Page {{ departmentCards.current_page }} of {{ departmentCards.last_page }}</span>
                            <div class="flex gap-1">
                                <Button size="sm" variant="outline" class="h-7 w-7 p-0" :disabled="departmentCards.current_page === 1" @click="applyFilter({ depts_page: departmentCards.current_page - 1 })">
                                    <ChevronLeft class="h-3.5 w-3.5" />
                                </Button>
                                <Button size="sm" variant="outline" class="h-7 w-7 p-0" :disabled="departmentCards.current_page >= departmentCards.last_page" @click="applyFilter({ depts_page: departmentCards.current_page + 1 })">
                                    <ChevronRight class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </CardFooter>
                    </TabsContent>
                </Tabs>
            </Card>

            <!-- Students card (right, 3 cols) -->
            <Card class="lg:col-span-3">
                <CardHeader class="border-b pb-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <div :class="['flex h-8 w-8 shrink-0 items-center justify-center rounded-lg', activeStatusMeta.bg]">
                                <component :is="activeStatusMeta.icon" :class="['h-4 w-4', activeStatusMeta.color]" />
                            </div>
                            <div>
                                <CardTitle class="text-sm">
                                    {{ rightPanelName ?? (activeTab === 'departments' ? 'Select a department' : 'Select a class') }}
                                </CardTitle>
                                <CardDescription v-if="rightPanelMode">
                                    {{ filteredRecords.total }} {{ activeStatusMeta.label.toLowerCase().replace(' today', '') }}
                                </CardDescription>
                                <CardDescription v-else>
                                    {{ activeTab === 'departments' ? 'Click a department on the left to view staff' : 'Click a class on the left to view students' }}
                                </CardDescription>
                            </div>
                        </div>
                        <Select :model-value="selectedStatus" @update:model-value="val => applyFilter({ status: val as string })">
                            <SelectTrigger class="h-8 w-32 text-xs">
                                <SelectValue placeholder="Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <input
                        v-if="rightPanelMode === 'class'"
                        v-model="studentSearchInput"
                        type="text"
                        placeholder="Search student…"
                        class="mt-2 h-8 w-full rounded-md border border-input bg-background px-3 text-xs shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                    />
                    <input
                        v-else-if="rightPanelMode === 'dept'"
                        v-model="staffSearchInput"
                        type="text"
                        placeholder="Search staff…"
                        class="mt-2 h-8 w-full rounded-md border border-input bg-background px-3 text-xs shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                    />
                </CardHeader>
                <CardContent class="p-0">
                    <div v-if="!rightPanelMode" class="flex flex-col items-center justify-center gap-2 py-16 text-center text-sm text-muted-foreground">
                        <ClipboardList class="h-8 w-8 opacity-30" />
                        {{ activeTab === 'departments' ? 'Select a department on the left to see staff.' : 'Select a class on the left to see students.' }}
                    </div>
                    <div v-else-if="filteredRecords.data.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                        No {{ activeStatusMeta.label.toLowerCase() }} found.
                    </div>
                    <Table v-else>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="w-10">#</TableHead>
                                <TableHead>Name</TableHead>
                                <TableHead>Check-in</TableHead>
                                <TableHead>Remarks</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="(r, i) in filteredRecords.data" :key="i">
                                <TableCell class="text-xs text-muted-foreground">{{ (filteredRecords.from ?? 0) + i }}</TableCell>
                                <TableCell class="font-medium">{{ r.name }}</TableCell>
                                <TableCell class="text-xs text-muted-foreground">
                                    <span v-if="r.check_in" class="inline-flex items-center gap-1">
                                        <Clock class="h-3 w-3" />{{ r.check_in }}
                                    </span>
                                    <span v-else class="text-muted-foreground/50">—</span>
                                </TableCell>
                                <TableCell class="text-xs text-muted-foreground">{{ r.remarks ?? '—' }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
                <CardFooter v-if="filteredRecords.last_page > 1" class="flex items-center justify-between border-t px-4 py-2">
                    <span class="text-xs text-muted-foreground">Page {{ filteredRecords.current_page }} of {{ filteredRecords.last_page }}</span>
                    <div class="flex gap-1">
                        <Button size="sm" variant="outline" class="h-7 w-7 p-0" :disabled="filteredRecords.current_page === 1" @click="applyFilter({ records_page: filteredRecords.current_page - 1 })">
                            <ChevronLeft class="h-3.5 w-3.5" />
                        </Button>
                        <Button size="sm" variant="outline" class="h-7 w-7 p-0" :disabled="filteredRecords.current_page >= filteredRecords.last_page" @click="applyFilter({ records_page: filteredRecords.current_page + 1 })">
                            <ChevronRight class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </CardFooter>
            </Card>

        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as dashboardIndex } from '@/routes/school/attendance-management/dashboard';
import { index as attendanceIndex, summary as attendanceSummary } from '@/routes/school/attendance-management/academic-classes/attendance';
import { index as deptAttendanceIndex, summary as deptAttendanceSummary } from '@/routes/school/attendance-management/departments/attendance';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AttendanceDonut from './components/AttendanceDonut.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpen,
    Briefcase,
    Building2,
    CalendarDays,
    CheckCircle,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    Clock,
    GraduationCap,
    UserCheck,
    UserMinus,
    UserX,
    Users,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface Stats {
    total:          number;
    total_staff:    number;
    total_students: number;
    total_marked:   number;
    present:        number;
    absent:         number;
    late:           number;
    excused:        number;
}

interface FilteredRecord {
    name:         string;
    context_name: string;
    context_uuid: string | null;
    check_in:     string | null;
    remarks:      string | null;
}

interface ClassCard {
    uuid:         string;
    name:         string;
    session_name: string;
    member_count: number;
    marked_today: boolean;
}

interface DepartmentCard {
    uuid:         string;
    name:         string;
    member_count: number;
    marked_today: boolean;
}

interface Paginated<T> {
    data:         T[];
    current_page: number;
    last_page:    number;
    per_page:     number;
    total:        number;
    from:         number | null;
    to:           number | null;
}

interface Props {
    selectedDate:      string;
    selectedStatus:    string;
    // class-side
    selectedClass:     string | null;
    classSearch:       string;
    studentSearch:     string;
    selectedClassData: { uuid: string; name: string } | null;
    // dept-side
    selectedDept:      string | null;
    deptSearch:        string;
    staffSearch:       string;
    selectedDeptData:  { uuid: string; name: string } | null;
    // data
    stats:           Stats;
    classCards:      Paginated<ClassCard>;
    departmentCards: Paginated<DepartmentCard>;
    filteredRecords: Paginated<FilteredRecord>;
}

const props = defineProps<Props>();

// ── Active tab ────────────────────────────────────────────────────────────────

const activeTab = ref<'classes' | 'departments'>(props.selectedDept ? 'departments' : 'classes');

// ── Right-panel mode ──────────────────────────────────────────────────────────

const rightPanelMode = computed<'class' | 'dept' | null>(() => {
    if (props.selectedClass) return 'class';
    if (props.selectedDept)  return 'dept';
    return null;
});

const rightPanelName = computed<string | null>(() => {
    if (props.selectedClass) return props.selectedClassData?.name ?? '…';
    if (props.selectedDept)  return props.selectedDeptData?.name  ?? '…';
    return null;
});

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Attendance', href: dashboardIndex.url() },
];

// ── Status metadata ───────────────────────────────────────────────────────────

type StatusKey = 'present' | 'absent' | 'late' | 'excused';

const statusMeta: Record<StatusKey, { label: string; icon: typeof UserX; color: string; bg: string }> = {
    present:  { label: 'Present Today',   icon: UserCheck,  color: 'text-green-600 dark:text-green-400',  bg: 'bg-green-100 dark:bg-green-950' },
    absent:   { label: 'Absent Today',    icon: UserX,      color: 'text-red-600 dark:text-red-400',      bg: 'bg-red-100 dark:bg-red-950' },
    late:     { label: 'Late Today',      icon: Clock,      color: 'text-amber-600 dark:text-amber-400',  bg: 'bg-amber-100 dark:bg-amber-950' },
    excused:  { label: 'Excused Today',   icon: UserMinus,  color: 'text-blue-600 dark:text-blue-400',    bg: 'bg-blue-100 dark:bg-blue-950' },
};

const activeStatusMeta = computed(() => statusMeta[props.selectedStatus as StatusKey] ?? statusMeta.present);

// ── Stat cards ────────────────────────────────────────────────────────────────

const totalCards = computed(() => [
    {
        label: 'Total',
        value: props.stats.total,
        icon:  Users,
        color: 'text-foreground',
    },
    {
        label: 'Staff',
        value: props.stats.total_staff,
        icon:  Briefcase,
        color: 'text-foreground',
    },
    {
        label: 'Students',
        value: props.stats.total_students,
        icon:  GraduationCap,
        color: 'text-foreground',
    },
    {
        label: 'Marked Today',
        value: props.stats.total_marked,
        icon:  CalendarDays,
        color: 'text-primary',
    },
]);

const statusCards = computed(() => [
    {
        label:  'Present',
        value:  props.stats.present,
        icon:   UserCheck,
        color:  'text-green-600 dark:text-green-400',
        bg:     'bg-green-50 dark:bg-green-950/30',
        status: 'present',
    },
    {
        label:  'Absent',
        value:  props.stats.absent,
        icon:   UserX,
        color:  'text-red-600 dark:text-red-400',
        bg:     'bg-red-50 dark:bg-red-950/30',
        status: 'absent',
    },
    {
        label:  'Late',
        value:  props.stats.late,
        icon:   Clock,
        color:  'text-amber-600 dark:text-amber-400',
        bg:     'bg-amber-50 dark:bg-amber-950/30',
        status: 'late',
    },
    {
        label:  'Excused',
        value:  props.stats.excused,
        icon:   UserMinus,
        color:  'text-blue-600 dark:text-blue-400',
        bg:     'bg-blue-50 dark:bg-blue-950/30',
        status: 'excused',
    },
]);

// ── Status select options ─────────────────────────────────────────────────────

const statusOptions = [
    { value: 'absent',   label: 'Absent' },
    { value: 'present',  label: 'Present' },
    { value: 'late',     label: 'Late' },
    { value: 'excused',  label: 'Excused' },
];

// ── Filter navigation ─────────────────────────────────────────────────────────

const applyFilter = (params: {
    date?:           string;
    status?:         string;
    selected_class?: string | null;
    class_search?:   string;
    student_search?: string;
    selected_dept?:  string | null;
    dept_search?:    string;
    staff_search?:   string;
    classes_page?:   number;
    depts_page?:     number;
    records_page?:   number;
}) => {
    const payload: Record<string, string | number> = {
        date:         params.date   ?? props.selectedDate,
        status:       params.status ?? props.selectedStatus,
        classes_page: params.classes_page ?? props.classCards.current_page,
        depts_page:   params.depts_page   ?? props.departmentCards.current_page,
        records_page: params.records_page ?? props.filteredRecords.current_page,
    };

    const selectedClass = 'selected_class' in params ? params.selected_class : props.selectedClass;
    if (selectedClass) payload.selected_class = selectedClass;

    const selectedDept = 'selected_dept' in params ? params.selected_dept : props.selectedDept;
    if (selectedDept) payload.selected_dept = selectedDept;

    const cs = 'class_search' in params ? params.class_search : props.classSearch;
    if (cs) payload.class_search = cs;

    const ss = 'student_search' in params ? params.student_search : props.studentSearch;
    if (ss) payload.student_search = ss;

    const ds = 'dept_search' in params ? params.dept_search : props.deptSearch;
    if (ds) payload.dept_search = ds;

    const sfs = 'staff_search' in params ? params.staff_search : props.staffSearch;
    if (sfs) payload.staff_search = sfs;

    router.get(dashboardIndex.url(), payload, { preserveState: false, replace: true });
};

// ── Class / dept selection ────────────────────────────────────────────────────

const selectClass = (uuid: string) => {
    applyFilter({
        selected_class: props.selectedClass === uuid ? null : uuid,
        selected_dept:  null,
        records_page:   1,
    });
};

const selectDept = (uuid: string) => {
    applyFilter({
        selected_dept:  props.selectedDept === uuid ? null : uuid,
        selected_class: null,
        records_page:   1,
    });
};

// ── Debounced search inputs ───────────────────────────────────────────────────

const classSearchInput   = ref(props.classSearch);
const studentSearchInput = ref(props.studentSearch);
const deptSearchInput    = ref(props.deptSearch);
const staffSearchInput   = ref(props.staffSearch);

let classSearchTimer:   ReturnType<typeof setTimeout> | null = null;
let studentSearchTimer: ReturnType<typeof setTimeout> | null = null;
let deptSearchTimer:    ReturnType<typeof setTimeout> | null = null;
let staffSearchTimer:   ReturnType<typeof setTimeout> | null = null;

watch(classSearchInput, (val) => {
    if (classSearchTimer) clearTimeout(classSearchTimer);
    classSearchTimer = setTimeout(() => applyFilter({ class_search: val, classes_page: 1 }), 400);
});

watch(studentSearchInput, (val) => {
    if (studentSearchTimer) clearTimeout(studentSearchTimer);
    studentSearchTimer = setTimeout(() => applyFilter({ student_search: val, records_page: 1 }), 400);
});

watch(deptSearchInput, (val) => {
    if (deptSearchTimer) clearTimeout(deptSearchTimer);
    deptSearchTimer = setTimeout(() => applyFilter({ dept_search: val, depts_page: 1 }), 400);
});

watch(staffSearchInput, (val) => {
    if (staffSearchTimer) clearTimeout(staffSearchTimer);
    staffSearchTimer = setTimeout(() => applyFilter({ staff_search: val, records_page: 1 }), 400);
});

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatDate = (dateStr: string): string => {
    try {
        return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-GB', {
            weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
        });
    } catch {
        return dateStr;
    }
};
</script>

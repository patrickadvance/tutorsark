<template>
    <SchoolLayout container :title="academicClass.name" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ academicClass.name }}</h2>
                    <StatusBadge :status="academicClass.status" />
                </div>
                <p class="text-muted-foreground">{{ academicClass.session?.name ?? '—' }} &mdash; Academic Class</p>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" @click="editDialogOpen = true">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit
                </Button>
            </div>
        </div>

        <!-- Class meta strip -->
        <Card>
            <CardContent class="p-4">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Class Arm</dt>
                        <dd class="mt-0.5 text-sm font-medium">{{ academicClass.arm.label }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Class Teacher</dt>
                        <dd class="mt-0.5 text-sm">{{ academicClass.teacher?.name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Classroom</dt>
                        <dd class="mt-0.5 text-sm">{{ academicClass.classRoom?.name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Grading System</dt>
                        <dd class="mt-0.5 text-sm">
                            <span v-if="academicClass.gradingSystem">{{ academicClass.gradingSystem.name }}</span>
                            <span v-else class="text-muted-foreground">—</span>
                        </dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <!-- Stats row -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">

            <Link :href="subjectsIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardContent class="pt-5">
                        <div class="flex items-start justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                <BookOpen class="h-4 w-4 text-primary" />
                            </div>
                            <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-3 text-2xl font-bold">{{ subjectsCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">Subject{{ subjectsCount !== 1 ? 's' : '' }}</p>
                    </CardContent>
                </Card>
            </Link>

            <Link :href="studentsIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardContent class="pt-5">
                        <div class="flex items-start justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                <GraduationCap class="h-4 w-4 text-primary" />
                            </div>
                            <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-3 text-2xl font-bold">{{ studentsCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">Student{{ studentsCount !== 1 ? 's' : '' }}</p>
                    </CardContent>
                </Card>
            </Link>

            <Link :href="scoreTypesIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardContent class="pt-5">
                        <div class="flex items-start justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                <ClipboardList class="h-4 w-4 text-primary" />
                            </div>
                            <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-3 text-2xl font-bold">{{ scoreTypesCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">Score Type{{ scoreTypesCount !== 1 ? 's' : '' }}</p>
                    </CardContent>
                </Card>
            </Link>

            <Link :href="feesIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardContent class="pt-5">
                        <div class="flex items-start justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                <Banknote class="h-4 w-4 text-primary" />
                            </div>
                            <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-3 text-2xl font-bold">{{ feesCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">Fee Structure{{ feesCount !== 1 ? 's' : '' }}</p>
                    </CardContent>
                </Card>
            </Link>

        </div>

        <!-- Activities row -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            <div class="sm:col-span-1">
                <!-- Attendance -->
                <Link :href="attendanceRedirect.url({ academic_class: academicClass.uuid })" class="group block">
                    <Card class="h-full transition-shadow hover:shadow-md">
                        <CardHeader>
                            <div class="flex items-start justify-between">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                    <CalendarCheck class="h-5 w-5 text-primary" />
                                </div>
                                <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                            </div>
                            <CardTitle class="mt-3">Attendance</CardTitle>
                            <CardDescription>Track daily student attendance</CardDescription>
                        </CardHeader>
                    </Card>
                </Link>
            </div>
            <div class="sm:col-span-2">
                <!-- Term Activities -->
                <Card>
                    <CardHeader class="border-b pb-3">
                        <CardTitle class="text-base">Term Activities</CardTitle>
                        <CardDescription>Student results and timetable per term</CardDescription>
                    </CardHeader>
                    <CardContent class="p-0">
                        <p v-if="terms.length === 0" class="px-4 py-8 text-center text-sm text-muted-foreground">
                            No terms set up for this session yet.
                        </p>
                        <div v-else>
                            <div
                                v-for="term in terms"
                                :key="term.uuid"
                                class="flex items-center border-b px-4 py-3 last:border-0"
                            >
                                <span class="flex-1 text-sm font-medium">{{ term.name }}</span>
                                <div class="flex gap-1">
                                    <Link
                                        :href="studentResultsIndex.url({ academic_class: academicClass.uuid, term: term.uuid })"
                                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors hover:bg-muted"
                                    >
                                        <Users class="h-3.5 w-3.5" />
                                        Results
                                    </Link>
                                    <Link
                                        :href="timetableShow.url({ academic_class: academicClass.uuid, term: term.uuid })"
                                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors hover:bg-muted"
                                    >
                                        <CalendarRange class="h-3.5 w-3.5" />
                                        Timetable
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

    </SchoolLayout>

    <!-- Edit Dialog -->
    <AcademicClassFormDialog
        v-model:open="editDialogOpen"
        :academic-class="academicClassForDialog"
        :session-uuid="academicClass.session?.uuid ?? ''"
        :arms="arms"
        :rooms="rooms"
        :grading-systems="gradingSystems"
        :teachers="teachers"
        :used-arm-ids="usedArmIds"
        :used-room-ids="usedRoomIds"
    />

</template>

<script setup lang="ts">
import { index as subjectsIndex } from '@/routes/school/class-management/academic-classes/subjects';
import { index as studentsIndex } from '@/routes/school/class-management/academic-classes/students';
import { index as scoreTypesIndex } from '@/routes/school/class-management/academic-classes/score-types';
import { index as studentResultsIndex } from '@/routes/school/class-management/academic-classes/terms/student-results';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { index as attendanceRedirect } from '@/routes/school/attendance-management/academic-classes/attendance';
import { index as feesIndex } from '@/routes/school/class-management/academic-classes/fees';
import { show as timetableShow } from '@/routes/school/class-management/academic-classes/terms/timetable';
import AcademicClassFormDialog from './partials/AcademicClassFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Banknote, BookOpen, CalendarCheck, CalendarRange, ChevronRight, ClipboardList, Edit, GraduationCap, Users } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    session: { uuid: string; name: string } | null;
    arm: { id: number; label: string };
    classRoom: { id: number; name: string } | null;
    gradingSystem: { uuid: string; name: string } | null;
    teacher: { id: number; name: string } | null;
    created_at: string;
    updated_at: string;
}

interface Arm { id: number; label: string }
interface ClassRoom { id: number; name: string }
interface GradingSystem { uuid: string; name: string }
interface Teacher { id: number; name: string }

interface Props {
    academicClass: AcademicClass;
    subjectsCount: number;
    studentsCount: number;
    scoreTypesCount: number;
    feesCount: number;
    arms: Arm[];
    rooms: ClassRoom[];
    gradingSystems: GradingSystem[];
    teachers: Teacher[];
    usedArmIds: number[];
    usedRoomIds: number[];
    terms: { uuid: string; name: string }[];
}

const props = defineProps<Props>();

const editDialogOpen = ref(false);

// Shape academicClass into the form the dialog expects
const academicClassForDialog = computed(() => ({
    uuid:          props.academicClass.uuid,
    name:          props.academicClass.name,
    arm:           props.academicClass.arm,
    classRoom:     props.academicClass.classRoom,
    gradingSystem: props.academicClass.gradingSystem,
    teacher:       props.academicClass.teacher,
}));

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
            href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: '#' },
]);

const STATUS_BADGES: Record<string, { label: string; variant: 'success' | 'info' | 'secondary' | 'outline' }> = {
    active:    { label: 'Active',    variant: 'success' },
    upcoming:  { label: 'Upcoming',  variant: 'info' },
    completed: { label: 'Completed', variant: 'secondary' },
    draft:     { label: 'Draft',     variant: 'outline' },
};

const StatusBadge = ({ status }: { status: string }) => {
    const cfg = STATUS_BADGES[status] ?? { label: status, variant: 'outline' };
    return h(Badge, { variant: cfg.variant }, () => cfg.label);
};
</script>

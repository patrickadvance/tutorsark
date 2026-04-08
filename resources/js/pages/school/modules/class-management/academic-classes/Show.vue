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
                <Button
                    variant="outline"
                    size="sm"
                    class="text-destructive hover:text-destructive"
                    @click="deleteDialogOpen = true"
                >
                    <Trash2 class="mr-2 h-4 w-4" />
                    Delete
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
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Session</dt>
                        <dd class="mt-0.5 text-sm">{{ academicClass.session?.name ?? '—' }}</dd>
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

        <!-- Navigation cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            <!-- Subjects card -->
            <Link :href="subjectsIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <BookOpen class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Subjects</CardTitle>
                        <CardDescription>Manage subject allocations</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ subjectsCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            <span v-if="subjectsCount === 0">No subjects assigned yet</span>
                            <span v-else>subject{{ subjectsCount !== 1 ? 's' : '' }} allocated</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>

            <!-- Students card -->
            <Link :href="studentsIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <GraduationCap class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Students</CardTitle>
                        <CardDescription>Manage enrolled students</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ studentsCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            <span v-if="studentsCount === 0">No students enrolled yet</span>
                            <span v-else>student{{ studentsCount !== 1 ? 's' : '' }} enrolled</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>

            <!-- Score Types card -->
            <Link :href="scoreTypesIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <ClipboardList class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Score Types</CardTitle>
                        <CardDescription>Assessment components</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ scoreTypesCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            <span v-if="scoreTypesCount === 0">No score types configured yet</span>
                            <span v-else>score type{{ scoreTypesCount !== 1 ? 's' : '' }} configured</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>

            <!-- Student Results card -->
            <Link :href="studentResultsRedirect.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <Users class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Student Results</CardTitle>
                        <CardDescription>Aggregated term report</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p class="text-sm text-muted-foreground">View rankings, averages, and subject breakdown for each student this term.</p>
                    </CardContent>
                </Card>
            </Link>

            <!-- Attendance card -->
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
                    <CardContent>
                        <p class="text-sm text-muted-foreground">Record and review attendance by date, term, and per-student summary.</p>
                    </CardContent>
                </Card>
            </Link>

            <!-- Fees card -->
            <Link :href="feesIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <Banknote class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Fees</CardTitle>
                        <CardDescription>Applicable fee structures</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ feesCount }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            <span v-if="feesCount === 0">No fees assigned yet</span>
                            <span v-else>fee structure{{ feesCount !== 1 ? 's' : '' }} applicable</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>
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

    <!-- Delete Dialog -->
    <AlertDialog v-model:open="deleteDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Academic Class?</AlertDialogTitle>
                <AlertDialogDescription>
                    This will permanently remove <span class="font-medium text-foreground">{{ academicClass.name }}</span> and all its data. This action cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="confirmDelete"
                >
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { index as subjectsIndex } from '@/routes/school/class-management/academic-classes/subjects';
import { index as studentsIndex } from '@/routes/school/class-management/academic-classes/students';
import { index as scoreTypesIndex } from '@/routes/school/class-management/academic-classes/score-types';
import { redirect as studentResultsRedirect } from '@/routes/school/class-management/academic-classes/terms/student-results';
import { destroy } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { index as attendanceRedirect } from '@/routes/school/attendance-management/academic-classes/attendance';
import { index as feesIndex } from '@/routes/school/class-management/academic-classes/fees';
import AcademicClassFormDialog from './partials/AcademicClassFormDialog.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Banknote, BookOpen, CalendarCheck, CheckCircle, ChevronRight, Clock, ClipboardList, Edit, GraduationCap, Trash2, Users } from 'lucide-vue-next';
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
}

const props = defineProps<Props>();

const editDialogOpen   = ref(false);
const deleteDialogOpen = ref(false);

// Shape academicClass into the form the dialog expects
const academicClassForDialog = computed(() => ({
    uuid:          props.academicClass.uuid,
    name:          props.academicClass.name,
    arm:           props.academicClass.arm,
    classRoom:     props.academicClass.classRoom,
    gradingSystem: props.academicClass.gradingSystem,
    teacher:       props.academicClass.teacher,
}));

const confirmDelete = () => {
    router.delete(destroy.url({ academic_class: props.academicClass.uuid }), {
        onSuccess: () => {
            if (props.academicClass.session?.uuid) {
                router.visit(sessionShow.url({ session: props.academicClass.session.uuid }));
            }
        },
    });
};

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
            href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: '#' },
]);

const StatusBadge = ({ status }: { status: string }) => {
    if (status === 'active') {
        return h(Badge, { class: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100' }, () => [
            h(CheckCircle, { class: 'mr-1 h-3 w-3' }), 'Active',
        ]);
    }
    if (status === 'upcoming') {
        return h(Badge, { class: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100' }, () => [
            h(Clock, { class: 'mr-1 h-3 w-3' }), 'Upcoming',
        ]);
    }
    if (status === 'completed') return h(Badge, { variant: 'secondary' }, () => 'Completed');
    return h(Badge, { variant: 'outline' }, () => 'Draft');
};
</script>

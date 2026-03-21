<template>
    <SchoolLayout container :title="academicClass.name" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ academicClass.name }}</h2>
                <p class="text-muted-foreground">{{ academicClass.session?.name ?? '—' }} &mdash; Academic Class</p>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Status</CardDescription>
                </CardHeader>
                <CardContent>
                    <StatusBadge :status="academicClass.status" />
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Subjects Allocated</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ subjectsCount }}</p>
                    <p class="text-xs text-muted-foreground">subjects assigned</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Students Enrolled</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ studentsCount }}</p>
                    <p class="text-xs text-muted-foreground">active enrollments</p>
                </CardContent>
            </Card>
        </div>

        <!-- Navigation cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

            <!-- Subjects card -->
            <Link :href="subjectsIndex.url({ academic_class: academicClass.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                    <BookOpen class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle>Subjects</CardTitle>
                                    <CardDescription>Manage subject allocations</CardDescription>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ subjectsCount }}</p>
                        <p class="text-sm text-muted-foreground">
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
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                    <GraduationCap class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle>Students</CardTitle>
                                    <CardDescription>Manage enrolled students</CardDescription>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ studentsCount }}</p>
                        <p class="text-sm text-muted-foreground">
                            <span v-if="studentsCount === 0">No students enrolled yet</span>
                            <span v-else>student{{ studentsCount !== 1 ? 's' : '' }} enrolled</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>
        </div>

        <!-- Class details card -->
        <Card>
            <CardHeader class="border-b pb-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                        <School class="h-5 w-5 text-primary" />
                    </div>
                    <CardTitle class="text-base">Class Details</CardTitle>
                </div>
            </CardHeader>
            <CardContent class="pt-4">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Class Name</dt>
                        <dd class="mt-1 font-medium">{{ academicClass.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Class Arm</dt>
                        <dd class="mt-1 text-sm">{{ academicClass.arm.label }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Session</dt>
                        <dd class="mt-1 text-sm">{{ academicClass.session?.name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Classroom</dt>
                        <dd class="mt-1 text-sm">{{ academicClass.classRoom?.name ?? '—' }}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as subjectsIndex } from '@/routes/school/class-management/academic-classes/subjects';
import { index as studentsIndex } from '@/routes/school/class-management/academic-classes/students';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { BookOpen, CheckCircle, ChevronRight, Clock, GraduationCap, School } from 'lucide-vue-next';
import { computed, h } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    session: { uuid: string; name: string } | null;
    arm: { label: string };
    classRoom: { name: string } | null;
    created_at: string;
    updated_at: string;
}

interface Props {
    academicClass: AcademicClass;
    subjectsCount: number;
    studentsCount: number;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
        href: classesIndex.url({ session: props.academicClass.session?.uuid ?? '' }),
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

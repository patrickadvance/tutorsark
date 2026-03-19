<template>
    <SchoolLayout container :title="academicClass.name" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ academicClass.name }}</h2>
                    <StatusBadge :status="academicClass.status" />
                </div>
                <p class="text-muted-foreground">{{ session.name }}</p>
            </div>
        </div>

        <!-- Two-column layout -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Left: Subjects table (spans 2 cols) -->
            <div class="space-y-4 lg:col-span-2">
                <Card>
                    <CardHeader class="border-b">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                    <BookOpen class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle class="text-base">Assigned Subjects</CardTitle>
                                    <CardDescription>Subjects allocated to this class</CardDescription>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <Badge variant="secondary" class="text-sm font-semibold">
                                    {{ subjects.total }}
                                </Badge>
                                <Button
                                    size="sm"
                                    :disabled="availableSubjects.length === 0"
                                    @click="openCreate"
                                >
                                    <Plus class="mr-1.5 h-3.5 w-3.5" />
                                    Add Subject
                                </Button>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="w-24">Code</TableHead>
                                    <TableHead>Subject</TableHead>
                                    <TableHead class="w-28">Type</TableHead>
                                    <TableHead>Assigned Teacher</TableHead>
                                    <TableHead class="w-20 text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="subjects.data.length === 0">
                                    <TableCell colspan="5" class="py-12 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <BookOpen class="h-8 w-8 text-muted-foreground/40" />
                                            <p class="text-sm text-muted-foreground">No subjects assigned yet.</p>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                :disabled="availableSubjects.length === 0"
                                                @click="openCreate"
                                            >
                                                <Plus class="mr-2 h-3.5 w-3.5" />
                                                Add Subject
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="alloc in subjects.data" :key="alloc.uuid" class="hover:bg-muted/30">
                                    <TableCell class="font-mono text-sm font-medium">{{ alloc.subject.code }}</TableCell>
                                    <TableCell class="font-medium">{{ alloc.subject.name }}</TableCell>
                                    <TableCell>
                                        <Badge :variant="typeBadgeVariant(alloc.subject.type)">
                                            {{ capitalize(alloc.subject.type) }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>
                                        <div v-if="alloc.teacher" class="flex items-center gap-2">
                                            <div class="flex h-6 w-6 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                                {{ alloc.teacher.name.charAt(0).toUpperCase() }}
                                            </div>
                                            <span class="text-sm">{{ alloc.teacher.name }}</span>
                                        </div>
                                        <span v-else class="text-sm text-muted-foreground">Not assigned</span>
                                    </TableCell>
                                    <TableCell class="text-right">
                                        <div class="flex justify-end gap-1">
                                            <Button variant="ghost" size="sm" title="Change teacher" @click="openEdit(alloc)">
                                                <Edit class="h-4 w-4" />
                                            </Button>
                                            <Button variant="ghost" size="sm" title="Remove subject" @click="removeAllocation(alloc)">
                                                <Trash2 class="h-4 w-4 text-destructive" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <!-- Pagination -->
                <div v-if="subjects.total > subjects.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
                    <span>Showing {{ subjects.from }}–{{ subjects.to }} of {{ subjects.total }}</span>
                    <div class="flex space-x-2">
                        <Link v-if="subjects.prev_page_url" :href="subjects.prev_page_url">
                            <Button variant="outline" size="sm">Previous</Button>
                        </Link>
                        <Link v-if="subjects.next_page_url" :href="subjects.next_page_url">
                            <Button variant="outline" size="sm">Next</Button>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Right: Class details sidebar -->
            <div class="space-y-6">

                <!-- Details card -->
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
                        <dl class="space-y-4">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Class Name</dt>
                                <dd class="mt-1 font-medium">{{ academicClass.name }}</dd>
                            </div>
                            <Separator />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Class Arm</dt>
                                <dd class="mt-1 text-sm">{{ academicClass.arm.label }}</dd>
                            </div>
                            <Separator />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Session</dt>
                                <dd class="mt-1 text-sm">{{ session.name }}</dd>
                            </div>
                            <Separator />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Classroom</dt>
                                <dd class="mt-1 text-sm">
                                    {{ academicClass.classRoom?.name ?? '—' }}
                                </dd>
                            </div>
                            <Separator />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Status</dt>
                                <dd class="mt-1">
                                    <StatusBadge :status="academicClass.status" />
                                </dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <!-- Timestamps card -->
                <Card>
                    <CardContent class="pt-4">
                        <dl class="space-y-3">
                            <div class="flex items-center justify-between text-sm">
                                <dt class="flex items-center gap-1.5 text-muted-foreground">
                                    <CalendarDays class="h-3.5 w-3.5" />
                                    Created
                                </dt>
                                <dd class="font-medium">{{ formatDate(academicClass.created_at) }}</dd>
                            </div>
                            <Separator />
                            <div class="flex items-center justify-between text-sm">
                                <dt class="flex items-center gap-1.5 text-muted-foreground">
                                    <CalendarDays class="h-3.5 w-3.5" />
                                    Updated
                                </dt>
                                <dd class="font-medium">{{ formatDate(academicClass.updated_at) }}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>
            </div>
        </div>

    </SchoolLayout>

    <SubjectAllocationFormDialog
        v-model:open="dialogOpen"
        :academic-class="academicClass"
        :allocation="editingAllocation ?? undefined"
        :available-subjects="availableSubjects"
        :teachers="teachers"
    />
</template>

<script setup lang="ts">
import SubjectAllocationFormDialog from '@/pages/school/modules/session-management/sessions/academic-classes/subjects/partials/SubjectAllocationFormDialog.vue';
import { destroy } from '@/routes/school/session-management/academic-classes/subjects';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { BookOpen, CalendarDays, CheckCircle, Clock, Edit, Plus, School, Trash2 } from 'lucide-vue-next';
import { h, ref } from 'vue';

interface Subject {
    id: number;
    uuid: string;
    name: string;
    code: string;
    type: string;
}

interface TeacherOption {
    id: number;
    name: string;
}

interface SubjectItem {
    uuid: string;
    subject: Subject;
    teacher: TeacherOption | null;
}

interface Paginated<T> {
    data: T[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    arm: { label: string };
    classRoom: { name: string } | null;
    created_at: string;
    updated_at: string;
}

interface Session {
    uuid: string;
    name: string;
}

interface Props {
    academicClass: AcademicClass;
    session: Session;
    subjects: Paginated<SubjectItem>;
    availableSubjects: Subject[];
    teachers: TeacherOption[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: props.session.name, href: `/session-management/sessions/${props.session.uuid}` },
    { title: 'Classes', href: `/session-management/sessions/${props.session.uuid}/academic-classes` },
    { title: props.academicClass.name, href: '#' },
];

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

const dialogOpen        = ref(false);
const editingAllocation = ref<SubjectItem | null>(null);

const openCreate = () => {
    editingAllocation.value = null;
    dialogOpen.value        = true;
};

const openEdit = (alloc: SubjectItem) => {
    editingAllocation.value = alloc;
    dialogOpen.value        = true;
};

const removeAllocation = (alloc: SubjectItem) => {
    if (confirm(`Remove "${alloc.subject.name}" from this class?`)) {
        router.delete(
            destroy.url({ academic_class: props.academicClass.uuid, subject: alloc.uuid }),
            { preserveScroll: true },
        );
    }
};

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const typeBadgeVariant = (type: string): 'default' | 'secondary' | 'outline' => {
    if (type === 'core') return 'default';
    if (type === 'elective') return 'secondary';
    return 'outline';
};

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
</script>

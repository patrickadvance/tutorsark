<template>
    <SchoolLayout container :title="subject.name" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ subject.name }}</h2>
                    <Badge variant="outline" class="font-mono text-sm">{{ subject.code }}</Badge>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Badge :variant="typeBadgeVariant(subject.type)">{{ capitalize(subject.type) }}</Badge>
                    <Badge :variant="subject.is_active ? 'default' : 'secondary'">
                        <span
                            class="mr-1.5 inline-block h-1.5 w-1.5 rounded-full"
                            :class="subject.is_active ? 'bg-green-400' : 'bg-muted-foreground'"
                        />
                        {{ subject.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </div>
            </div>
            <div class="shrink-0">
                <Link :href="edit.url({ subject: subject.uuid })">
                    <Button variant="outline">
                        <Edit class="mr-2 h-4 w-4" />
                        Edit Subject
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Two-column layout -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Left: Class allocations (spans 2 cols) -->
            <div class="space-y-4 lg:col-span-2">
                <Card>
                    <CardHeader class="border-b">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                    <GraduationCap class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle class="text-base">Class Allocations</CardTitle>
                                    <CardDescription>Classes this subject is taught in</CardDescription>
                                </div>
                            </div>
                            <Badge variant="secondary" class="text-sm font-semibold">
                                {{ allocations.total }}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Class</TableHead>
                                    <TableHead>Session</TableHead>
                                    <TableHead>Assigned Teacher</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="allocations.data.length === 0">
                                    <TableCell colspan="3" class="py-12 text-center">
                                        <div class="flex flex-col items-center gap-2">
                                            <GraduationCap class="h-8 w-8 text-muted-foreground/40" />
                                            <p class="text-sm text-muted-foreground">Not yet allocated to any class.</p>
                                        </div>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="alloc in allocations.data" :key="alloc.uuid" class="hover:bg-muted/30">
                                    <TableCell class="font-medium">{{ alloc.academicClass.name }}</TableCell>
                                    <TableCell class="text-muted-foreground">
                                        {{ alloc.academicClass.session?.name ?? '—' }}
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
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <!-- Pagination -->
                <div v-if="allocations.total > allocations.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
                    <span>Showing {{ allocations.from }}–{{ allocations.to }} of {{ allocations.total }}</span>
                    <div class="flex space-x-2">
                        <Link v-if="allocations.prev_page_url" :href="allocations.prev_page_url">
                            <Button variant="outline" size="sm">Previous</Button>
                        </Link>
                        <Link v-if="allocations.next_page_url" :href="allocations.next_page_url">
                            <Button variant="outline" size="sm">Next</Button>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Right: Subject details sidebar -->
            <div class="space-y-6">

                <!-- Details card -->
                <Card>
                    <CardHeader class="border-b pb-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                <BookOpen class="h-5 w-5 text-primary" />
                            </div>
                            <CardTitle class="text-base">Subject Details</CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent class="pt-4">
                        <dl class="space-y-4">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Name</dt>
                                <dd class="mt-1 font-medium">{{ subject.name }}</dd>
                            </div>
                            <Separator />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Code</dt>
                                <dd class="mt-1 font-mono font-semibold">{{ subject.code }}</dd>
                            </div>
                            <Separator />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Type</dt>
                                <dd class="mt-1">
                                    <Badge :variant="typeBadgeVariant(subject.type)">{{ capitalize(subject.type) }}</Badge>
                                </dd>
                            </div>
                            <Separator />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Status</dt>
                                <dd class="mt-1">
                                    <Badge :variant="subject.is_active ? 'default' : 'secondary'">
                                        {{ subject.is_active ? 'Active' : 'Inactive' }}
                                    </Badge>
                                </dd>
                            </div>
                            <template v-if="subject.description">
                                <Separator />
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Description</dt>
                                    <dd class="mt-1 text-sm text-muted-foreground">{{ subject.description }}</dd>
                                </div>
                            </template>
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
                                <dd class="font-medium">{{ formatDate(subject.created_at) }}</dd>
                            </div>
                            <Separator />
                            <div class="flex items-center justify-between text-sm">
                                <dt class="flex items-center gap-1.5 text-muted-foreground">
                                    <CalendarDays class="h-3.5 w-3.5" />
                                    Updated
                                </dt>
                                <dd class="font-medium">{{ formatDate(subject.updated_at) }}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

            </div>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { edit } from '@/routes/school/subject-management/subjects';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { BookOpen, CalendarDays, Edit, GraduationCap } from 'lucide-vue-next';

interface Subject {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    type: string;
    is_active: boolean;
    created_at: string;
    updated_at: string;
}

interface AllocationItem {
    uuid: string;
    academicClass: {
        uuid: string;
        name: string;
        session: { name: string } | null;
    };
    teacher: { name: string } | null;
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

interface Props {
    subject: Subject;
    allocations: Paginated<AllocationItem>;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Subjects', href: '/subject-management/subjects' },
    { title: props.subject.name, href: '#' },
];

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const typeBadgeVariant = (type: string): 'default' | 'secondary' | 'outline' => {
    if (type === 'core') return 'default';
    if (type === 'elective') return 'secondary';
    return 'outline';
};

const formatDate = (iso: string) => {
    return new Date(iso).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
};
</script>

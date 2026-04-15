<template>
    <SchoolLayout container :title="subject.name" :breadcrumbs="breadcrumbs" class="space-y-4">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight">{{ subject.name }}</h2>
                    <Badge variant="outline" class="font-mono text-xs">{{ subject.code }}</Badge>
                    <Badge :variant="typeBadgeVariant(subject.type)" class="text-xs">{{ capitalize(subject.type) }}</Badge>
                    <Badge :variant="subject.is_active ? 'success' : 'secondary'" class="text-xs">
                        {{ subject.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                    <Badge v-if="subject.is_system" variant="secondary" class="text-xs">System Catalog</Badge>
                </div>
                <p v-if="subject.description" class="mt-1 truncate text-sm text-muted-foreground">{{ subject.description }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Created {{ formatDate(subject.created_at) }}
                    <span v-if="subject.updated_at !== subject.created_at"> · Updated {{ formatDate(subject.updated_at) }}</span>
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <Button v-if="!subject.is_system" size="sm" variant="outline" @click="dialogOpen = true">
                    <Edit class="mr-1.5 h-3.5 w-3.5" />
                    Edit
                </Button>
                <Button
                    v-if="!subject.is_system"
                    size="sm"
                    variant="destructive"
                    :disabled="allocations.total > 0"
                    :title="allocations.total > 0 ? 'Cannot delete — subject has class allocations' : undefined"
                    @click="deleteDialogOpen = true"
                >
                    <Trash2 class="mr-1.5 h-3.5 w-3.5" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- Class Allocations -->
        <Card>
            <CardHeader class="border-b py-3">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2">
                        <GraduationCap class="h-4 w-4 text-muted-foreground" />
                        <CardTitle class="text-sm font-semibold">Class Allocations</CardTitle>
                        <Badge variant="secondary" class="text-xs font-semibold">{{ allocations.total }}</Badge>
                    </div>
                    <div class="relative w-full sm:w-56">
                        <Search class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                        <Input v-model="search" placeholder="Filter by class, session, teacher..." class="h-8 pl-8 text-sm" @input="doSearch" />
                    </div>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="h-9 text-xs">Class</TableHead>
                            <TableHead class="h-9 text-xs">Session</TableHead>
                            <TableHead class="h-9 text-xs">Teacher</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="allocations.data.length === 0">
                            <TableCell colspan="3" class="py-8 text-center text-sm text-muted-foreground">
                                {{ search ? 'No allocations match your search.' : 'Not yet allocated to any class.' }}
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="alloc in allocations.data" :key="alloc.uuid">
                            <TableCell class="py-2 font-medium">{{ alloc.academicClass.name }}</TableCell>
                            <TableCell class="py-2 text-sm text-muted-foreground">{{ alloc.academicClass.session?.name ?? '—' }}</TableCell>
                            <TableCell class="py-2">
                                <div v-if="alloc.teacher" class="flex items-center gap-1.5">
                                    <div class="flex h-5 w-5 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                        {{ alloc.teacher.name.charAt(0).toUpperCase() }}
                                    </div>
                                    <span class="text-sm">{{ alloc.teacher.name }}</span>
                                </div>
                                <span v-else class="text-xs text-muted-foreground">Not assigned</span>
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

        <!-- Edit Dialog -->
        <SubjectFormDialog v-model:open="dialogOpen" :subject="subject" :types="types" />

        <!-- Delete Confirmation -->
        <AlertDialog v-model:open="deleteDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Subject?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This will permanently delete <strong>{{ subject.name }}</strong>. This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="confirmDelete"
                    >
                        Yes, Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { destroy, index } from '@/routes/school/subject-management/subjects';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SubjectFormDialog from '@/pages/school/modules/subject-management/subjects/partials/SubjectFormDialog.vue';
import { Input } from '@/components/ui/input';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Edit, GraduationCap, Search, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Subject {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    type: string;
    is_active: boolean;
    is_system: boolean;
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
    types: string[];
    filters: { search?: string };
}

const props = defineProps<Props>();

const dialogOpen = ref(false);
const deleteDialogOpen = ref(false);

const search = ref(props.filters?.search ?? '');
let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const doSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            window.location.pathname,
            search.value ? { search: search.value } : {},
            { preserveState: true, replace: true },
        );
    }, 400);
};

const confirmDelete = () => {
    router.delete(destroy.url({ subject: props.subject.uuid }), {
        onSuccess: () => router.visit(index.url()),
    });
};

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

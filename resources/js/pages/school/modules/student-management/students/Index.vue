<template>
    <SchoolLayout container title="Students" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Student Profiles</h2>
                <p class="text-muted-foreground">Manage school students and their records</p>
            </div>
            <Button @click="addOpen = true">
                <Plus class="mr-2 h-4 w-4" /> Add Student
            </Button>
        </div>

        <StudentFormDialog v-model:open="addOpen" />

        <!-- Filters -->
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search name, email, student no…" class="col-span-2 w-full sm:max-w-sm" @input="search" />

            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>
                                <Button variant="ghost" @click="sort('admission_number')" class="h-auto p-0 font-semibold">
                                    Admission No <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('admission_date')" class="h-auto p-0 font-semibold">
                                    Admission <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="studentProfiles.data.length === 0">
                            <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                                No student profiles found. Add the first one.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="sp in studentProfiles.data" :key="sp.uuid">
                            <TableCell>
                                <Badge variant="outline" class="font-mono">{{ sp.admission_number || '—' }}</Badge>
                            </TableCell>
                            <TableCell class="font-medium">{{ sp.user?.name ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground text-sm">{{ sp.user?.email ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ sp.admission_date ? new Date(sp.admission_date + 'T00:00:00').toLocaleDateString() : '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(sp.status)">{{ statusLabel(sp.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="show.url({ student: sp.uuid })">
                                    <Button variant="ghost" size="sm" title="View">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="studentProfiles.total > 0" class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ studentProfiles.from }} to {{ studentProfiles.to }} of {{ studentProfiles.total }} students
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!studentProfiles.prev_page_url" @click="goToPage(studentProfiles.current_page - 1)">Previous</Button>
                <Button variant="outline" size="sm" :disabled="!studentProfiles.next_page_url" @click="goToPage(studentProfiles.current_page + 1)">Next</Button>
            </div>
        </div>
    </SchoolLayout>

</template>

<script setup lang="ts">
import { index, show } from '@/routes/school/student-management/students';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import StudentFormDialog from './partials/StudentFormDialog.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Eye, Plus } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface User {
    id: number;
    name: string;
    email: string;
}

interface StudentProfile {
    uuid: string;
    user_id: number;
    admission_number?: string;
    admission_date?: string;
    status: string;
    notes?: string;
    user?: User;
}

interface PaginatedStudents {
    data: StudentProfile[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface SelectOption {
    value: string;
    label: string;
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
}

interface Props {
    studentProfiles: PaginatedStudents;
    statuses: SelectOption[];
    filters: Record<string, string>;
}

const props = defineProps<Props>();

const addOpen = ref(false);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Students', href: '/student-management/students' },
];

const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
    sort: props.filters?.sort || 'created_at',
    direction: props.filters?.direction || 'desc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(index.url(), filters, { preserveState: true, replace: true });
    }, 300);
};

const filter = () => {
    router.get(index.url(), filters, { preserveState: true, replace: true });
};

const sort = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'asc';
    }
    filter();
};

const goToPage = (page: number) => {
    router.get(index.url(), { ...filters, page }, { preserveState: true });
};

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info' => {
    return (props.statuses.find((s) => s.value === status)?.variant as any) ?? 'secondary';
};

const statusLabel = (status: string) => props.statuses.find(s => s.value === status)?.label ?? status;
</script>

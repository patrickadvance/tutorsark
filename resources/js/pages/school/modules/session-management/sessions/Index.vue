<template>
    <SchoolLayout container title="Academic Sessions" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Academic Sessions</h2>
                <p class="text-muted-foreground">Manage academic years and their terms</p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <Button @click="openCreate">
                    <Plus class="mr-2 h-4 w-4" />
                    New Session
                </Button>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            
                <Input v-model="filters.search" placeholder="Search sessions..." class="w-full sm:max-w-sm" @input="search" />
            
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Filter by status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Sessions</SelectItem>
                    <SelectItem value="draft">Draft</SelectItem>
                    <SelectItem value="upcoming">Upcoming</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="completed">Completed</SelectItem>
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
                                <Button variant="ghost" @click="sort('name')" class="h-auto p-0 font-semibold">
                                    Name
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead>Code</TableHead>
                            <TableHead>Terms</TableHead>
                            <TableHead>Start Date</TableHead>
                            <TableHead>End Date</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('created_at')" class="h-auto p-0 font-semibold">
                                    Created
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="sessions.data.length === 0">
                            <TableCell colspan="9" class="py-10 text-center text-muted-foreground">
                                No academic sessions found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="session in sessions.data" :key="session.uuid">
                            <TableCell class="font-medium">{{ session.name }}</TableCell>
                            <TableCell class="max-w-[200px] truncate text-muted-foreground">
                                {{ session.description || '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge v-if="session.code" variant="outline" class="font-mono text-xs">{{ session.code }}</Badge>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ session.terms_count }} term{{ session.terms_count !== 1 ? 's' : '' }}</Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ session.start_date ?? '—' }}
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ session.end_date ?? '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="sessionStatusVariant(session.status)">
                                    {{ sessionStatusLabel(session.status) }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ new Date(session.created_at).toLocaleDateString() }}</TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="show.url({ session: session.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>

                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="sessions.total > 0" class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ sessions.from }} to {{ sessions.to }} of {{ sessions.total }} sessions
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 order-first sm:order-last">
                <Button variant="outline" size="sm" :disabled="!sessions.prev_page_url" @click="goToPage(sessions.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!sessions.next_page_url" @click="goToPage(sessions.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>

        <!-- Session Form Dialog -->
        <SessionFormDialog
            v-model:open="dialogOpen"
            :multiple-academic-sessions="multiple_academic_sessions"
        />
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, show } from '@/routes/school/session-management/sessions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SessionFormDialog from './partials/SessionFormDialog.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Eye, Plus } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface AcademicSession {
    uuid: string;
    name: string;
    description?: string;
    code?: string;
    status: string;
    start_date?: string;
    end_date?: string;
    terms_count: number;
    created_at: string;
}

interface PaginatedSessions {
    data: AcademicSession[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Filters {
    search?: string;
    status?: string;
    sort?: string;
    direction?: string;
}

interface Props {
    sessions: PaginatedSessions;
    filters: Filters;
    multiple_academic_sessions: boolean;
}

const props = defineProps<Props>();

const dialogOpen = ref(false);

const openCreate = () => {
    dialogOpen.value = true;
};

// ─── Status helpers ───────────────────────────────────────────
const SESSION_STATUSES: Record<string, { label: string; variant: 'success' | 'info' | 'secondary' | 'outline' }> = {
    active:    { label: 'Active',    variant: 'success' },
    upcoming:  { label: 'Upcoming',  variant: 'info' },
    completed: { label: 'Completed', variant: 'secondary' },
    draft:     { label: 'Draft',     variant: 'outline' },
};

const sessionStatusVariant = (status: string) => SESSION_STATUSES[status]?.variant ?? 'outline';
const sessionStatusLabel   = (status: string) => SESSION_STATUSES[status]?.label   ?? status;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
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


</script>

<template>
    <SchoolLayout container title="Terms" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Academic Terms</h2>
                <p class="text-muted-foreground">Browse and manage terms across all sessions</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <Input
                v-model="filters.search"
                placeholder="Search terms..."
                class="w-full sm:max-w-xs"
                @input="search"
            />

            <Select v-model="filters.session" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[200px]">
                    <SelectValue placeholder="All Sessions" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Sessions</SelectItem>
                    <SelectItem v-for="s in sessions" :key="s.uuid" :value="s.uuid">
                        {{ s.name }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="opt in statuses" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-8">#</TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Session</TableHead>
                            <TableHead>Start Date</TableHead>
                            <TableHead>End Date</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="terms.data.length === 0">
                            <TableCell colspan="7" class="py-12 text-center text-muted-foreground">
                                No terms found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="term in terms.data" :key="term.uuid">
                            <TableCell class="text-muted-foreground">{{ term.position }}</TableCell>
                            <TableCell class="font-medium">{{ term.name }}</TableCell>
                            <TableCell>
                                <Link
                                    :href="sessionShow.url({ session: term.session?.uuid ?? '' })"
                                    class="text-sm text-primary hover:underline"
                                >
                                    {{ term.session?.name ?? '—' }}
                                </Link>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ term.start_date ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ term.end_date ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(term.status)">
                                    {{ statusLabel(term.status) }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="show.url({ term: term.uuid })">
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
        <div v-if="terms.total > 0" class="flex items-center justify-between px-2">
            <p class="text-sm text-muted-foreground">
                Showing {{ terms.from }} to {{ terms.to }} of {{ terms.total }} terms
            </p>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!terms.prev_page_url"
                    @click="goToPage(terms.current_page - 1)"
                >
                    Previous
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!terms.next_page_url"
                    @click="goToPage(terms.current_page + 1)"
                >
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index, show } from '@/routes/school/session-management/terms';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { type BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';
import { reactive } from 'vue';

interface Session {
    id: number;
    uuid: string;
    name: string;
}

interface Term {
    uuid: string;
    name: string;
    position: number;
    start_date?: string;
    end_date?: string;
    status: string;
    session?: Session;
}

interface Paginated<T> {
    data: T[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface StatusOption {
    value: string;
    label: string;
}

interface Props {
    terms: Paginated<Term>;
    sessions: Session[];
    statuses: StatusOption[];
    filters: { search?: string; session?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: 'Terms', href: '/session-management/terms' },
];

const TERM_STATUSES: Record<string, { label: string; variant: 'success' | 'info' | 'secondary' | 'outline' }> = {
    active:    { label: 'Active',    variant: 'success' },
    upcoming:  { label: 'Upcoming',  variant: 'info' },
    completed: { label: 'Completed', variant: 'secondary' },
    draft:     { label: 'Draft',     variant: 'outline' },
};

const statusVariant = (s: string) => TERM_STATUSES[s]?.variant ?? 'outline';
const statusLabel   = (s: string) => TERM_STATUSES[s]?.label   ?? s;

const filters = reactive({
    search:  props.filters?.search  ?? '',
    session: props.filters?.session ?? 'all',
    status:  props.filters?.status  ?? 'all',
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

const goToPage = (page: number) => {
    router.get(index.url(), { ...filters, page }, { preserveState: true });
};
</script>

<template>
    <Head title="Admission Schedules" />

    <SchoolLayout container title="Admission Schedules" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Admission Schedules</h2>
                <p class="text-muted-foreground">Manage admission windows and track applications per schedule</p>
            </div>
            <Button @click="router.visit(create.url())">
                <Plus class="mr-2 h-4 w-4" /> New Schedule
            </Button>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search name or slug…"
                class="w-full sm:max-w-xs"
                @input="search"
            />
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40"><SelectValue placeholder="All Statuses" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Schedule</TableHead>
                            <TableHead>Session</TableHead>
                            <TableHead>Opens</TableHead>
                            <TableHead>Closes</TableHead>
                            <TableHead class="text-right">Applications</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="schedules.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">No admission schedules found.</TableCell>
                        </TableRow>
                        <TableRow v-for="s in schedules.data" :key="s.uuid" class="cursor-pointer hover:bg-muted/40" @click="goToSchedule(s.uuid)">
                            <TableCell>
                                <p class="font-medium">{{ s.name }}</p>
                                <p class="text-xs text-muted-foreground font-mono">{{ s.slug }}</p>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ s.academic_session?.name ?? '—' }}</TableCell>
                            <TableCell class="text-sm">{{ formatDate(s.opens_at) }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ s.closes_at ? formatDate(s.closes_at) : '—' }}</TableCell>
                            <TableCell class="text-right font-mono text-sm">{{ s.applications_count }}</TableCell>
                            <TableCell>
                                <Badge :variant="s.is_active ? 'default' : 'secondary'">{{ s.is_active ? 'Active' : 'Inactive' }}</Badge>
                            </TableCell>
                            <TableCell @click.stop>
                                <Button variant="ghost" size="icon" class="h-8 w-8" @click="goToSchedule(s.uuid)">
                                    <Eye class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="schedules.last_page > 1" class="flex justify-end gap-2">
            <button
                v-for="link in schedules.links"
                :key="link.label"
                type="button"
                :disabled="!link.url"
                :class="[
                    'inline-flex h-9 items-center justify-center rounded-md border border-input bg-background px-3 text-sm shadow-sm transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50',
                    link.active ? 'font-bold' : 'font-normal',
                ]"
                @click="link.url && router.visit(link.url, { preserveScroll: true })"
                v-html="link.label"
            />
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router } from '@inertiajs/vue3';
import { create, index, show } from '@/routes/school/admission-management/schedules';
import { Eye, Plus } from 'lucide-vue-next';
import { reactive } from 'vue';
import type { BreadcrumbItem } from '@/types';

interface AcademicSession {
    id: number;
    name: string;
    year: number;
}

interface Schedule {
    uuid: string;
    name: string;
    slug: string;
    academic_session: AcademicSession | null;
    opens_at: string;
    closes_at: string | null;
    is_active: boolean;
    applications_count: number;
}

interface PaginatedSchedules {
    data: Schedule[];
    links: { url: string | null; label: string; active: boolean }[];
    last_page: number;
}

interface Props {
    schedules: PaginatedSchedules;
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Admission Schedules', href: '#' },
];

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => filter(), 400);
};
const filter = () => {
    const params: Record<string, string> = {};
    if (filters.search) params.search = filters.search;
    if (filters.status !== 'all') params.status = filters.status;
    router.get(index.url(), params, { preserveState: true, replace: true });
};

function goToSchedule(uuid: string) {
    router.visit(show.url({ schedule: uuid }));
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}
</script>

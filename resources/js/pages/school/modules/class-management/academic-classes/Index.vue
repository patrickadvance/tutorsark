<template>
    <SchoolLayout container title="Academic Classes" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Academic Classes</h2>
                <p class="text-muted-foreground">All classes across every academic session</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search class name…"
                class="col-span-2 w-full sm:max-w-xs"
                @input="debouncedApply"
            />

            <Select v-model="filters.session" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-52">
                    <SelectValue placeholder="All Sessions" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Sessions</SelectItem>
                    <SelectItem v-for="s in sessions" :key="s.uuid" :value="s.uuid">
                        {{ s.name }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="draft">Draft</SelectItem>
                    <SelectItem value="archived">Archived</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Class</TableHead>
                            <TableHead>Session</TableHead>
                            <TableHead>Classroom</TableHead>
                            <TableHead>Class Teacher</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="classes.data.length === 0">
                            <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                                No academic classes found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="cls in classes.data" :key="cls.uuid">
                            <TableCell class="font-medium">{{ cls.name }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.session?.name ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.classRoom?.name ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.teacher?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge v-if="cls.status === 'active'" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                                    Active
                                </Badge>
                                <Badge v-else-if="cls.status === 'draft'" variant="outline">Draft</Badge>
                                <Badge v-else variant="secondary">{{ cls.status }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="classShow.url({ academic_class: cls.uuid })" title="View class">
                                    <Button variant="ghost" size="sm">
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
        <div v-if="classes.total > classes.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ classes.from }}–{{ classes.to }} of {{ classes.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="classes.prev_page_url" :href="classes.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="classes.next_page_url" :href="classes.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index } from '@/routes/school/class-management/academic-classes';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';
import { reactive } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Session {
    uuid: string;
    name: string;
}

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    session: Session | null;
    classRoom: { name: string } | null;
    teacher: { name: string } | null;
}

interface Paginated {
    data: AcademicClass[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    classes: Paginated;
    sessions: Session[];
    filters: { search?: string; status?: string; session?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Classes', href: index.url() },
];

const filters = reactive({
    search:  props.filters?.search  || '',
    status:  props.filters?.status  || 'all',
    session: props.filters?.session || 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const debouncedApply = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 400);
};

const applyFilters = () => {
    const params: Record<string, string> = {};
    if (filters.search)              params.search  = filters.search;
    if (filters.status  !== 'all')   params.status  = filters.status;
    if (filters.session !== 'all')   params.session = filters.session;
    router.get(index.url(), params, { preserveState: true, replace: true });
};
</script>

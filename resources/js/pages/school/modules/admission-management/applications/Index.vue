<template>
    <Head title="Admission Applications" />

    <SchoolLayout container title="Admissions" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Admission Applications</h2>
                <p class="text-muted-foreground">Review and manage school admission applications</p>
            </div>
            <Link :href="apply.url()" target="_blank">
                <Button variant="outline" size="sm">
                    <ExternalLink class="mr-2 h-4 w-4" /> Admission Form
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search name, email, ref code…"
                class="col-span-2 w-full sm:max-w-sm"
                @input="search"
            />
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40"><SelectValue placeholder="Status" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.gender" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-36"><SelectValue placeholder="Gender" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Genders</SelectItem>
                    <SelectItem v-for="g in genders" :key="g.value" :value="g.value">{{ g.label }}</SelectItem>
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
                                <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('reference_code')">
                                    Ref Code <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>
                                <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('first_name')">
                                    Applicant <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Gender</TableHead>
                            <TableHead>Class</TableHead>
                            <TableHead>
                                <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('created_at')">
                                    Date <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="applications.data.length === 0">
                            <TableCell colspan="8" class="py-12 text-center text-muted-foreground">
                                No admission applications found. Share the admission form link to receive applications.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="app in applications.data" :key="app.uuid">
                            <TableCell>
                                <Badge variant="outline" class="font-mono text-xs">{{ app.reference_code }}</Badge>
                            </TableCell>
                            <TableCell class="font-medium">
                                {{ app.first_name }} {{ app.last_name }}
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ app.email ?? '—' }}</TableCell>
                            <TableCell class="text-sm capitalize">{{ app.gender ?? '—' }}</TableCell>
                            <TableCell class="text-sm">{{ app.school_class?.name ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ app.created_at ? new Date(app.created_at).toLocaleDateString() : '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(app.status)">{{ statusLabel(app.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Link :href="show.url({ application: app.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger as-child>
                                            <Button variant="ghost" size="sm">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem @click="openStatusDialog(app)">
                                                <RefreshCw class="mr-2 h-4 w-4" /> Change Status
                                            </DropdownMenuItem>

                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="applications.total > 0" class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ applications.from }} to {{ applications.to }} of {{ applications.total }} applications
            </div>
            <div class="flex items-center space-x-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!applications.prev_page_url"
                    @click="goToPage(applications.current_page - 1)"
                >
                    Previous
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!applications.next_page_url"
                    @click="goToPage(applications.current_page + 1)"
                >
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <!-- Change Status Dialog -->
    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="changeStatus.url({ application: statusApp?.uuid ?? '' })"
        :current-status="statusApp?.status ?? ''"
        :statuses="statuses"
        title="Change Application Status"
        :description="`Update the status for <strong>${statusApp?.first_name ?? ''} ${statusApp?.last_name ?? ''}</strong>.`"
    />


</template>

<script setup lang="ts">
import { index, show, changeStatus, apply } from '@/routes/school/admission-management/applications';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, ExternalLink, Eye, MoreHorizontal, RefreshCw } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface AdmissionApplication {
    uuid: string;
    reference_code: string;
    first_name: string;
    last_name: string;
    email?: string;
    gender?: string;
    class_id?: number;
    school_class?: { id: number; name: string; code: string };
    status: string;
    created_at?: string;
}

interface PaginatedApplications {
    data: AdmissionApplication[];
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
    variant?: 'default' | 'secondary' | 'destructive' | 'outline';
    destructive?: boolean;
}

interface Props {
    applications: PaginatedApplications;
    statuses: SelectOption[];
    genders: SelectOption[];
    filters: Record<string, string>;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Applications', href: '#' },
];

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    gender: props.filters.gender ?? 'all',
    sort: props.filters.sort ?? 'created_at',
    direction: props.filters.direction ?? 'desc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => filter(), 400);
};

const filter = () => {
    const params: Record<string, string> = {};
    if (filters.search) params.search = filters.search;
    if (filters.status && filters.status !== 'all') params.status = filters.status;
    if (filters.gender && filters.gender !== 'all') params.gender = filters.gender;
    if (filters.sort) params.sort = filters.sort;
    if (filters.direction) params.direction = filters.direction;
    router.get(index.url(), params, { preserveState: true, replace: true });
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
    router.get(index.url({ query: { ...filters, page } }), {}, { preserveState: true });
};

// Status helpers
const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    return (props.statuses.find((s) => s.value === status)?.variant as any) ?? 'secondary';
};
const statusLabel = (status: string) => props.statuses.find((s) => s.value === status)?.label ?? status;

// Change status
const statusDialogOpen = ref(false);
const statusApp = ref<AdmissionApplication | null>(null);

const openStatusDialog = (app: AdmissionApplication) => {
    statusApp.value = app;
    statusDialogOpen.value = true;
};


</script>

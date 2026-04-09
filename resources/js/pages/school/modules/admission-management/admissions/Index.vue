<template>
    <Head title="Admissions" />

    <SchoolLayout container title="Admissions" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Admissions</h2>
                <p class="text-muted-foreground">Formal admission records issued to accepted applicants</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search name, admission no, ref code…"
                class="col-span-2 w-full sm:max-w-sm"
                @input="search"
            />
            <Select v-model="filters.session" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-48"><SelectValue placeholder="Academic Session" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Sessions</SelectItem>
                    <SelectItem v-for="s in sessions" :key="s.id" :value="String(s.id)">{{ s.name ?? s.code }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.class" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40"><SelectValue placeholder="Class" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Classes</SelectItem>
                    <SelectItem v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-36"><SelectValue placeholder="Status" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in admissionStatuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Admission No.</TableHead>
                            <TableHead>
                                Applicant
                            </TableHead>
                            <TableHead>Class</TableHead>
                            <TableHead>Academic Session</TableHead>
                            <TableHead>
                                <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('admitted_at')">
                                    Admitted <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Student Profile</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="admissions.data.length === 0">
                            <TableCell colspan="8" class="py-12 text-center text-muted-foreground">
                                No admissions found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="adm in admissions.data" :key="adm.uuid">
                            <TableCell>
                                <Badge variant="outline" class="font-mono text-xs">{{ adm.admission_number }}</Badge>
                            </TableCell>
                            <TableCell class="font-medium">
                                <div>{{ adm.admission_application?.first_name }} {{ adm.admission_application?.last_name }}</div>
                                <div class="text-xs text-muted-foreground font-mono">{{ adm.admission_application?.reference_code }}</div>
                            </TableCell>
                            <TableCell class="text-sm">{{ adm.school_class?.name ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ adm.academic_session?.name ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ adm.admitted_at ? new Date(adm.admitted_at).toLocaleDateString() : '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge v-if="adm.student_profile" variant="secondary" class="text-xs gap-1">
                                    <CheckCircle2 class="h-3 w-3" /> Enrolled
                                </Badge>
                                <span v-else class="text-xs text-muted-foreground">Not enrolled</span>
                            </TableCell>
                            <TableCell>
                                <Badge v-if="adm.status" :variant="admissionStatusVariant(adm.status)" class="text-xs">
                                    {{ admissionStatusLabel(adm.status) }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="show.url({ admission: adm.uuid })">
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
        <div v-if="admissions.total > 0" class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ admissions.from }} to {{ admissions.to }} of {{ admissions.total }} admissions
            </div>
            <div class="flex items-center space-x-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!admissions.prev_page_url"
                    @click="goToPage(admissions.current_page - 1)"
                >
                    Previous
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!admissions.next_page_url"
                    @click="goToPage(admissions.current_page + 1)"
                >
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, show } from '@/routes/school/admission-management/admissions';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, CheckCircle2, Eye } from 'lucide-vue-next';
import { reactive } from 'vue';

interface AdmissionApplication {
    first_name: string;
    last_name: string;
    reference_code: string;
}

interface Admission {
    uuid: string;
    admission_number: string;
    admitted_at?: string;
    status?: string;
    admission_application?: AdmissionApplication;
    school_class?: { id: number; name: string };
    academic_session?: { id: number; name?: string; code: string };
    student_profile?: { id: number };
}

interface PaginatedAdmissions {
    data: Admission[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface SimpleOption {
    id: number;
    name?: string;
    code: string;
}

interface SelectOption {
    value: string;
    label: string;
    variant?: string;
}

interface Props {
    admissions: PaginatedAdmissions;
    sessions: SimpleOption[];
    classes: SimpleOption[];
    admissionStatuses: SelectOption[];
    filters: Record<string, string>;
}

const props = defineProps<Props>();

const admissionStatusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' =>
    (props.admissionStatuses.find((s) => s.value === status)?.variant as any) ?? 'secondary';
const admissionStatusLabel = (status: string) =>
    props.admissionStatuses.find((s) => s.value === status)?.label ?? status;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Admissions', href: '#' },
];

const filters = reactive({
    search: props.filters.search ?? '',
    session: props.filters.session ?? 'all',
    class: props.filters.class ?? 'all',
    status: props.filters.status ?? 'all',
    sort: props.filters.sort ?? 'admitted_at',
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
    if (filters.session && filters.session !== 'all') params.session = filters.session;
    if (filters.class && filters.class !== 'all') params.class = filters.class;
    if (filters.status && filters.status !== 'all') params.status = filters.status;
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
</script>

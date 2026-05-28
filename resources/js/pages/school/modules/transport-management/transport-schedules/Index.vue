<template>
    <SchoolLayout container title="Transport Schedules" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Transport Schedules</h2>
                <p class="text-muted-foreground">Assign vehicles and drivers to routes per term</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:flex-wrap">
            <Input
                v-model="filters.search"
                placeholder="Search route, vehicle, or driver..."
                class="w-full sm:max-w-sm"
                @input="search"
            />
            <Select v-model="filters.session_id" @update:model-value="onSessionFilterChange">
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue placeholder="All Sessions" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Sessions</SelectItem>
                    <SelectItem v-for="s in sessions" :key="s.id" :value="String(s.id)">
                        {{ s.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.term_id" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Terms" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Terms</SelectItem>
                    <SelectItem v-for="t in filteredTermsForFilter" :key="t.id" :value="String(t.id)">
                        {{ t.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Route</TableHead>
                            <TableHead>Term</TableHead>
                            <TableHead>Vehicle</TableHead>
                            <TableHead>Driver</TableHead>
                            <TableHead>Prices</TableHead>
                            <TableHead>Active</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="schedules.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">
                                No transport schedules found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="row in schedules.data" :key="row.uuid">
                            <TableCell>
                                <div class="font-medium">{{ row.transport_route?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.transport_route?.code || '' }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm">{{ row.term?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.academic_session?.name }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm font-medium">{{ row.vehicle?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.vehicle?.plate_number }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm font-medium">{{ row.driver?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.driver?.email }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="space-y-0.5">
                                    <div
                                        v-for="price in row.prices"
                                        :key="price.schedule_type"
                                        class="flex items-center gap-1.5 text-xs"
                                    >
                                        <Badge :variant="(getScheduleOption(price.schedule_type)?.variant ?? 'secondary') as any" class="text-[10px] px-1.5 py-0">
                                            {{ getScheduleOption(price.schedule_type)?.label ?? price.schedule_type }}
                                        </Badge>
                                        <span class="text-muted-foreground">{{ formatAmount(price.amount) }}</span>
                                    </div>
                                    <div v-if="!row.prices?.length" class="text-xs text-muted-foreground">—</div>
                                </div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="row.is_active ? 'success' : 'secondary'">
                                    {{ row.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Link :href="`/transport-management/transport-schedules/${row.uuid}`">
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

        <div v-if="schedules.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ schedules.from }} to {{ schedules.to }} of {{ schedules.total }} schedules
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!schedules.prev_page_url" @click="goToPage(schedules.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!schedules.next_page_url" @click="goToPage(schedules.current_page + 1)">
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

// ─── Types ───────────────────────────────────────────────────────────────────

interface ScheduleOption {
    value: string;
    label: string;
    variant?: string;
}

interface TermRow {
    id: number;
    name: string;
    academic_session_id?: number;
}

interface SessionRow {
    id: number;
    name: string;
    terms: TermRow[];
}

interface VehicleRow {
    id: number;
    name: string;
    plate_number: string;
}

interface DriverRow {
    id: number;
    name: string;
    email: string;
    license_class?: string | null;
}

interface RouteRow {
    id: number;
    name: string;
    code?: string | null;
}

interface PriceRow {
    schedule_type: string;
    amount: string | number;
}

interface ScheduleRow {
    uuid: string;
    academic_session: { id: number; name: string } | null;
    term: { id: number; name: string } | null;
    transport_route: { id: number; name: string; code?: string | null } | null;
    vehicle: { id: number; name: string; plate_number: string } | null;
    driver: { id: number; name: string; email: string } | null;
    prices: PriceRow[];
    is_active: boolean;
    notes?: string | null;
    academic_session_id: number;
    term_id: number;
    transport_route_id: number;
    vehicle_id: number;
    driver_id: number;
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

interface Props {
    schedules: Paginated<ScheduleRow>;
    scheduleTypes: ScheduleOption[];
    sessions: SessionRow[];
    filters: { search?: string; session_id?: string; term_id?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transport Schedules', href: '/transport-management/transport-schedules' },
];

// ─── Filters ─────────────────────────────────────────────────────────────────

const filters = reactive({
    search:     props.filters?.search     || '',
    session_id: props.filters?.session_id || 'all',
    term_id:    props.filters?.term_id    || 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const applyFilters = () => {
    router.get('/transport-management/transport-schedules', filters, { preserveState: true, replace: true });
};

const onSessionFilterChange = () => {
    filters.term_id = 'all';
    applyFilters();
};

const goToPage = (page: number) => {
    router.get('/transport-management/transport-schedules', { ...filters, page }, { preserveState: true });
};

const filteredTermsForFilter = computed<TermRow[]>(() => {
    if (filters.session_id === 'all') return props.sessions.flatMap((s) => s.terms);
    return props.sessions.find((s) => String(s.id) === filters.session_id)?.terms ?? [];
});

// ─── Delete ───────────────────────────────────────────────────────────────────

// ─── Helpers ──────────────────────────────────────────────────────────────────

const getScheduleOption = (value: string) => props.scheduleTypes.find((s) => s.value === value);

const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));
</script>

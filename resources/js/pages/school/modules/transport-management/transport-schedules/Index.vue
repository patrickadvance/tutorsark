<template>
    <SchoolLayout container title="Transport Schedules" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Transport Schedules</h2>
                <p class="text-muted-foreground">Assign vehicles and drivers to routes per term</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                New Schedule
            </Button>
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
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(row)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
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

    <!-- Create / Edit Dialog -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Schedule' : 'New Transport Schedule' }}</DialogTitle>
                <DialogDescription>Link a route, vehicle, and driver for a specific term.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <!-- Session + Term -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label>Academic Session</Label>
                        <Select v-model="form.academic_session_id" @update:model-value="onSessionFormChange">
                            <SelectTrigger>
                                <SelectValue placeholder="Select session" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="s in sessions" :key="s.id" :value="String(s.id)">
                                    {{ s.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.academic_session_id" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Term</Label>
                        <Select v-model="form.term_id" :disabled="filteredTermsForForm.length === 0">
                            <SelectTrigger>
                                <SelectValue placeholder="Select term" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="t in filteredTermsForForm" :key="t.id" :value="String(t.id)">
                                    {{ t.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.term_id" />
                    </div>
                </div>

                <!-- Route -->
                <div class="space-y-1.5">
                    <Label>Transport Route</Label>
                    <Select v-model="form.transport_route_id">
                        <SelectTrigger>
                            <SelectValue placeholder="Select route" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="r in routes" :key="r.id" :value="String(r.id)">
                                {{ r.name }}<span v-if="r.code" class="text-muted-foreground"> — {{ r.code }}</span>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.transport_route_id" />
                </div>

                <!-- Vehicle + Driver -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label>Vehicle</Label>
                        <Select v-model="form.vehicle_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Select vehicle" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="v in vehicles" :key="v.id" :value="String(v.id)">
                                    {{ v.name }} ({{ v.plate_number }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.vehicle_id" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Driver</Label>
                        <Select v-model="form.driver_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Select driver" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="d in drivers" :key="d.id" :value="String(d.id)">
                                    {{ d.name }}<span v-if="d.license_class" class="text-muted-foreground"> — {{ d.license_class }}</span>
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.driver_id" />
                    </div>
                </div>

                <!-- Prices -->
                <div class="space-y-2">
                    <Label>Prices <span class="text-muted-foreground text-xs font-normal">(at least one required)</span></Label>
                    <div class="grid grid-cols-3 gap-3">
                        <div v-for="st in scheduleTypes" :key="st.value" class="space-y-1.5">
                            <div class="flex items-center gap-1.5">
                                <Badge :variant="(st.variant ?? 'secondary') as any" class="text-[11px] px-1.5 py-0">{{ st.label }}</Badge>
                            </div>
                            <Input
                                v-model="form.prices[st.value]"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                            />
                            <InputError :message="(form.errors as any)[`prices.${st.value}`]" />
                        </div>
                    </div>
                    <InputError :message="form.errors.prices" />
                </div>

                <!-- Notes -->
                <div class="space-y-1.5">
                    <Label>Notes</Label>
                    <Textarea v-model="form.notes" placeholder="Optional notes..." rows="2" />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="submit">
                    {{ editing ? 'Save Changes' : 'Create Schedule' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@/components/InputError.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus } from 'lucide-vue-next';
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
    vehicles: VehicleRow[];
    drivers: DriverRow[];
    routes: RouteRow[];
    filters: { search?: string; session_id?: string; term_id?: string };
}

// ─── Props ────────────────────────────────────────────────────────────────────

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

// ─── Form ─────────────────────────────────────────────────────────────────────

const dialogOpen = ref(false);
const editing = ref<ScheduleRow | null>(null);

// prices keyed by schedule_type value
const emptyPrices = () => Object.fromEntries(props.scheduleTypes.map((st) => [st.value, ''])) as Record<string, string>;

const form = useForm({
    academic_session_id: '',
    term_id:             '',
    transport_route_id:  '',
    vehicle_id:          '',
    driver_id:           '',
    is_active:           'true',
    notes:               '',
    prices:              emptyPrices(),
});

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.academic_session_id = '';
    form.term_id             = '';
    form.transport_route_id  = '';
    form.vehicle_id          = '';
    form.driver_id           = '';
    form.is_active           = 'true';
    form.notes               = '';
    form.prices              = emptyPrices();
};

const filteredTermsForForm = computed<TermRow[]>(() => {
    if (!form.academic_session_id) return [];
    return props.sessions.find((s) => String(s.id) === form.academic_session_id)?.terms ?? [];
});

const onSessionFormChange = () => { form.term_id = ''; };

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (row: ScheduleRow) => {
    editing.value = row;
    form.academic_session_id = String(row.academic_session_id);
    form.term_id             = String(row.term_id);
    form.transport_route_id  = String(row.transport_route_id);
    form.vehicle_id          = String(row.vehicle_id);
    form.driver_id           = String(row.driver_id);
    form.is_active           = row.is_active ? 'true' : 'false';
    form.notes               = row.notes ?? '';
    // Populate prices from existing records
    form.prices = emptyPrices();
    for (const p of row.prices ?? []) {
        form.prices[p.schedule_type] = String(p.amount);
    }
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = () => {
    const payload = {
        ...form.data(),
        is_active: form.is_active === 'true',
        prices: Object.fromEntries(
            Object.entries(form.prices).map(([k, v]) => [k, v === '' ? null : Number(v)])
        ),
    };

    const options = {
        preserveScroll: true,
        onSuccess: () => { dialogOpen.value = false; resetForm(); editing.value = null; },
    };

    if (editing.value) {
        form.transform(() => payload).put(`/transport-management/transport-schedules/${editing.value!.uuid}`, options);
        return;
    }

    form.transform(() => payload).post('/transport-management/transport-schedules', options);
};

// ─── Helpers ──────────────────────────────────────────────────────────────────

const getScheduleOption = (value: string) => props.scheduleTypes.find((s) => s.value === value);

const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));
</script>

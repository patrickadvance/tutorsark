<template>
    <SchoolLayout container :title="`Fuel Logs — ${vehicle.name ?? vehicle.plate_number}`" class="space-y-4 pb-6" :breadcrumbs="breadcrumbs">

        <!-- ─── Header ────────────────────────────────────────────────────────── -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight">Fuel Logs</h2>
                <p class="text-sm text-muted-foreground">{{ vehicle.name ?? vehicle.plate_number }} · {{ vehicle.plate_number }}</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Log Fill-up
            </Button>
        </div>

        <!-- ─── Stats strip ───────────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Total Cost</p>
                <p class="mt-1 text-lg font-bold">{{ formatCurrency(stats.total_cost) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Total Litres</p>
                <p class="mt-1 text-lg font-bold">{{ formatNumber(stats.total_liters) }} L</p>
            </div>
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Avg ₦ / Litre</p>
                <p class="mt-1 text-lg font-bold">{{ stats.avg_cost_liter ? formatCurrency(Number(stats.avg_cost_liter)) : '—' }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Last Fill</p>
                <p class="mt-1 text-sm font-bold">{{ stats.last_logged_at ? formatDate(stats.last_logged_at) : '—' }}</p>
            </div>
        </div>

        <!-- ─── Search ────────────────────────────────────────────────────────── -->
        <div class="flex items-center gap-2">
            <Input v-model="filters.search" placeholder="Search station, fuel type..." class="max-w-sm" @input="search" />
        </div>

        <!-- ─── Table ─────────────────────────────────────────────────────────── -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Date</TableHead>
                            <TableHead>Litres</TableHead>
                            <TableHead>Cost / L</TableHead>
                            <TableHead>Total Cost</TableHead>
                            <TableHead>Odometer</TableHead>
                            <TableHead>Station</TableHead>
                            <TableHead>Logged By</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="logs.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">No fuel logs yet.</TableCell>
                        </TableRow>
                        <TableRow v-for="log in logs.data" :key="log.uuid">
                            <TableCell>
                                <div class="text-sm font-medium">{{ formatDate(log.fueled_at) }}</div>
                                <div v-if="log.fuel_type" class="text-xs capitalize text-muted-foreground">{{ log.fuel_type }}</div>
                            </TableCell>
                            <TableCell class="font-medium">{{ formatNumber(Number(log.quantity)) }} L</TableCell>
                            <TableCell>{{ log.unit_price ? formatCurrency(Number(log.unit_price)) : '—' }}</TableCell>
                            <TableCell class="font-medium">{{ log.total_cost ? formatCurrency(Number(log.total_cost)) : '—' }}</TableCell>
                            <TableCell>{{ log.odometer_reading ? `${formatNumber(Number(log.odometer_reading))} km` : '—' }}</TableCell>
                            <TableCell>{{ log.fuel_station ?? '—' }}</TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ log.recorded_by?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(log)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- ─── Pagination ────────────────────────────────────────────────────── -->
        <div v-if="logs.total > 0" class="flex items-center justify-between px-2">
            <p class="text-sm text-muted-foreground">Showing {{ logs.from }} to {{ logs.to }} of {{ logs.total }}</p>
            <div class="flex gap-2">
                <Button variant="outline" size="sm" :disabled="!logs.prev_page_url" @click="goToPage(logs.current_page - 1)">Previous</Button>
                <Button variant="outline" size="sm" :disabled="!logs.next_page_url" @click="goToPage(logs.current_page + 1)">Next</Button>
            </div>
        </div>

    </SchoolLayout>

    <!-- ─── Create / Edit Dialog ─────────────────────────────────────────────── -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Fuel Log' : 'Log Fill-up' }}</DialogTitle>
                <DialogDescription>Record a fuel fill-up for {{ vehicle.name ?? vehicle.plate_number }}.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label>Date <span class="text-destructive">*</span></Label>
                        <Input v-model="form.fueled_at" type="date" />
                        <InputError :message="form.errors.fueled_at" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Fuel Type <span class="text-destructive">*</span></Label>
                        <Select v-model="form.fuel_type">
                            <SelectTrigger><SelectValue placeholder="Select type" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="petrol">Petrol</SelectItem>
                                <SelectItem value="diesel">Diesel</SelectItem>
                                <SelectItem value="cng">CNG</SelectItem>
                                <SelectItem value="electric">Electric</SelectItem>
                                <SelectItem value="hybrid">Hybrid</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.fuel_type" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Quantity (L) <span class="text-destructive">*</span></Label>
                        <Input
                            v-model="form.quantity"
                            type="number"
                            min="0.01"
                            step="0.01"
                            placeholder="0.00"
                            :max="vehicle.fuel_capacity != null ? Number(vehicle.fuel_capacity) : undefined"
                            @input="autoComputeTotal"
                        />
                        <p v-if="vehicle.fuel_capacity" class="text-[11px] text-muted-foreground">
                            Max capacity: {{ vehicle.fuel_capacity }} L
                        </p>
                        <InputError :message="form.errors.quantity" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Unit Price (₦/L) <span class="text-destructive">*</span></Label>
                        <Input v-model="form.unit_price" type="number" min="0" step="0.01" placeholder="0.00" @input="autoComputeTotal" />
                        <InputError :message="form.errors.unit_price" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Total Cost (₦) <span class="text-destructive">*</span></Label>
                        <Input
                            :model-value="form.total_cost"
                            type="number"
                            placeholder="Fill quantity &amp; unit price"
                            readonly
                            class="bg-muted/50 cursor-not-allowed"
                        />
                        <p class="text-[11px] text-muted-foreground">Calculated automatically from quantity × unit price</p>
                        <InputError :message="form.errors.total_cost" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Odometer (km) <span class="text-destructive">*</span></Label>
                        <Input v-model="form.odometer_reading" type="number" min="0" placeholder="Current reading" />
                        <InputError :message="form.errors.odometer_reading" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Fuel Station <span class="text-destructive">*</span></Label>
                        <Input v-model="form.fuel_station" placeholder="Station name or location" />
                        <InputError :message="form.errors.fuel_station" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Reference Number</Label>
                        <Input v-model="form.reference_number" placeholder="Receipt or reference no." />
                        <InputError :message="form.errors.reference_number" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Notes</Label>
                        <Textarea v-model="form.notes" placeholder="Any additional notes..." rows="2" />
                        <InputError :message="form.errors.notes" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : editing ? 'Save Changes' : 'Log Fill-up' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>


</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as vehiclesIndex, show as vehicleShow } from '@/routes/school/transport-management/vehicles';
import { index as fuelLogsIndex, store as fuelLogsStore, update as fuelLogsUpdate } from '@/routes/school/transport-management/fuel-logs';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Loader2, Pencil, Plus } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface VehicleSummary { uuid: string; name?: string | null; plate_number: string; fuel_capacity?: string | number | null }

interface FuelLogRow {
    uuid: string;
    fueled_at: string;
    fuel_type: string;
    quantity: string | number;
    unit_price?: string | number | null;
    total_cost?: string | number | null;
    odometer_reading?: number | null;
    fuel_station?: string | null;
    reference_number?: string | null;
    notes?: string | null;
    recorded_by?: { id: number; name: string } | null;
}

interface Paginated<T> {
    data: T[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

interface Stats {
    total_cost: number;
    total_liters: number;
    avg_cost_liter?: number | null;
    last_logged_at?: string | null;
}

interface Props {
    vehicle: VehicleSummary;
    logs: Paginated<FuelLogRow>;
    stats: Stats;
    filters: { search?: string };
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Vehicles', href: vehiclesIndex.url() },
    { title: props.vehicle.name ?? props.vehicle.plate_number, href: vehicleShow.url(props.vehicle) },
    { title: 'Fuel Logs', href: '#' },
];

// ─── Filters / pagination ─────────────────────────────────────────────────────
const filters = reactive({ search: props.filters?.search ?? '' });
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const applyFilters = () => {
    router.get(fuelLogsIndex.url(props.vehicle), filters, { preserveState: true, replace: true });
};

const goToPage = (page: number) => {
    router.get(fuelLogsIndex.url(props.vehicle), { ...filters, page }, { preserveState: true });
};

// ─── Dialog state ─────────────────────────────────────────────────────────────
const dialogOpen = ref(false);
const editing = ref<FuelLogRow | null>(null);

const today = () => new Date().toISOString().slice(0, 10);

const form = useForm({
    fueled_at:        today(),
    fuel_type:        '',
    quantity:         '',
    unit_price:       '',
    total_cost:       '',
    odometer_reading: '',
    fuel_station:     '',
    reference_number: '',
    notes:            '',
});

const resetForm = () => {
    form.fueled_at        = today();
    form.fuel_type        = '';
    form.quantity         = '';
    form.unit_price       = '';
    form.total_cost       = '';
    form.odometer_reading = '';
    form.fuel_station     = '';
    form.reference_number = '';
    form.notes            = '';
    form.clearErrors();
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (log: FuelLogRow) => {
    editing.value = log;
    form.fueled_at        = log.fueled_at.slice(0, 10);
    form.fuel_type        = log.fuel_type;
    form.quantity         = String(log.quantity);
    form.unit_price       = log.unit_price != null ? String(log.unit_price) : '';
    form.odometer_reading = log.odometer_reading != null ? String(log.odometer_reading) : '';
    form.fuel_station     = log.fuel_station ?? '';
    form.reference_number = log.reference_number ?? '';
    form.notes            = log.notes ?? '';
    form.clearErrors();
    // recompute total from current qty × unit_price
    autoComputeTotal();
    dialogOpen.value = true;
};

const autoComputeTotal = () => {
    const qty = parseFloat(form.quantity);
    const unitPrice = parseFloat(form.unit_price);
    if (!isNaN(qty) && !isNaN(unitPrice) && qty > 0 && unitPrice > 0) {
        form.total_cost = String((qty * unitPrice).toFixed(2));
    } else {
        form.total_cost = '';
    }
};

const normalizePayload = (data: Record<string, any>) => ({
    ...data,
    quantity:         data.quantity === '' ? null : Number(data.quantity),
    unit_price:       data.unit_price === '' ? null : Number(data.unit_price),
    total_cost:       data.total_cost === '' ? null : Number(data.total_cost),
    odometer_reading: data.odometer_reading === '' ? null : Number(data.odometer_reading),
    fuel_type:        data.fuel_type === '' ? null : data.fuel_type,
    fuel_station:     data.fuel_station.trim() === '' ? null : data.fuel_station.trim(),
    reference_number: data.reference_number === '' ? null : data.reference_number,
    notes:            data.notes === '' ? null : data.notes,
});

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => { dialogOpen.value = false; resetForm(); editing.value = null; },
    };

    form.transform((data) => normalizePayload(data));

    if (editing.value) {
        form.put(fuelLogsUpdate.url({ vehicle: props.vehicle, fuelLog: editing.value }), options);
        return;
    }
    form.post(fuelLogsStore.url(props.vehicle), options);
};

// ─── Formatters ───────────────────────────────────────────────────────────────
const formatCurrency = (amount: number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);

const formatNumber = (n: number) =>
    new Intl.NumberFormat('en-NG', { maximumFractionDigits: 2 }).format(n);

const formatDate = (value: string) =>
    new Date(value).toLocaleDateString('en-NG', { year: 'numeric', month: 'short', day: 'numeric' });
</script>

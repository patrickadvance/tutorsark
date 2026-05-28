<template>
    <SchoolLayout container :title="`Maintenance — ${vehicle.name ?? vehicle.plate_number}`" class="space-y-4 pb-6" :breadcrumbs="breadcrumbs">

        <!-- ─── Header ────────────────────────────────────────────────────────── -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight">Maintenance Records</h2>
                <p class="text-sm text-muted-foreground">{{ vehicle.name ?? vehicle.plate_number }} · {{ vehicle.plate_number }}</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Record
            </Button>
        </div>

        <!-- ─── Stats strip ───────────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Total Cost</p>
                <p class="mt-1 text-lg font-bold">{{ formatCurrency(stats.total_cost) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Open Items</p>
                <p class="mt-1 text-lg font-bold">{{ stats.open_count }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Last Service</p>
                <p class="mt-1 text-sm font-bold">{{ stats.last_service ? formatDate(stats.last_service) : '—' }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4 shadow-sm">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Next Due</p>
                <p class="mt-1 text-sm font-bold" :class="isOverdue(stats.next_due) ? 'text-destructive' : ''">
                    {{ stats.next_due ? formatDate(stats.next_due) : '—' }}
                </p>
            </div>
        </div>

        <!-- ─── Filters ───────────────────────────────────────────────────────── -->
        <div class="flex flex-wrap gap-2">
                <Input v-model="filters.search" placeholder="Search title, service provider..." class="w-full sm:max-w-xs" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40"><SelectValue placeholder="Status" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in maintenanceStatuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.type" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-44"><SelectValue placeholder="Type" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="t in maintenanceTypes" :key="t.value" :value="t.value">{{ t.label }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- ─── Table ─────────────────────────────────────────────────────────── -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Date</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Title / Vendor</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Cost</TableHead>
                            <TableHead>Next Due</TableHead>
                            <TableHead>Logged By</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="records.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">No maintenance records yet.</TableCell>
                        </TableRow>
                        <TableRow v-for="rec in records.data" :key="rec.uuid">
                            <TableCell>
                                <div class="text-sm font-medium">{{ formatDate(rec.maintenance_date) }}</div>
                                <div v-if="rec.completed_date" class="text-xs text-muted-foreground">Done {{ formatDate(rec.completed_date) }}</div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getTypeOption(rec.maintenance_type)?.variant ?? 'secondary') as any" class="text-[10px]">
                                    {{ getTypeOption(rec.maintenance_type)?.label ?? rec.maintenance_type }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm font-medium">{{ rec.title }}</div>
                                <div v-if="rec.service_provider" class="text-xs text-muted-foreground">{{ rec.service_provider }}</div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusOption(rec.status)?.variant ?? 'secondary') as any" class="text-[10px]">
                                    {{ getStatusOption(rec.status)?.label ?? rec.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="font-medium">{{ rec.cost ? formatCurrency(Number(rec.cost)) : '—' }}</TableCell>
                            <TableCell>
                                <span v-if="rec.next_maintenance_date" :class="isOverdue(rec.next_maintenance_date) ? 'text-destructive font-medium' : 'text-muted-foreground'">
                                    {{ formatDate(rec.next_maintenance_date) }}
                                </span>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-xs text-muted-foreground">{{ rec.recorded_by?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(rec)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete" @click="confirmDelete(rec)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- ─── Pagination ────────────────────────────────────────────────────── -->
        <div v-if="records.total > 0" class="flex items-center justify-between px-2">
            <p class="text-sm text-muted-foreground">Showing {{ records.from }} to {{ records.to }} of {{ records.total }}</p>
            <div class="flex gap-2">
                <Button variant="outline" size="sm" :disabled="!records.prev_page_url" @click="goToPage(records.current_page - 1)">Previous</Button>
                <Button variant="outline" size="sm" :disabled="!records.next_page_url" @click="goToPage(records.current_page + 1)">Next</Button>
            </div>
        </div>

    </SchoolLayout>

    <!-- ─── Create / Edit Dialog ─────────────────────────────────────────────── -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Maintenance Record' : 'Add Maintenance Record' }}</DialogTitle>
                <DialogDescription>{{ vehicle.name ?? vehicle.plate_number }}</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Title <span class="text-destructive">*</span></Label>
                        <Input v-model="form.title" placeholder="e.g. Oil change + filter" />
                        <InputError :message="form.errors.title" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Type <span class="text-destructive">*</span></Label>
                        <Select v-model="form.maintenance_type">
                            <SelectTrigger><SelectValue placeholder="Select type" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="t in maintenanceTypes" :key="t.value" :value="t.value">{{ t.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.maintenance_type" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Status <span class="text-destructive">*</span></Label>
                        <Select v-model="form.status">
                            <SelectTrigger><SelectValue placeholder="Select status" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="s in maintenanceStatuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.status" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Scheduled Date</Label>
                        <Input v-model="form.scheduled_date" type="date" />
                        <InputError :message="form.errors.scheduled_date" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Maintenance Date <span class="text-destructive">*</span></Label>
                        <Input v-model="form.maintenance_date" type="date" />
                        <InputError :message="form.errors.maintenance_date" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Completion Date</Label>
                        <Input v-model="form.completed_date" type="date" />
                        <InputError :message="form.errors.completed_date" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Service Provider</Label>
                        <Input v-model="form.service_provider" placeholder="Workshop / vendor name" />
                        <InputError :message="form.errors.service_provider" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Cost (₦)</Label>
                        <Input v-model="form.cost" type="number" min="0" step="0.01" placeholder="0.00" />
                        <InputError :message="form.errors.cost" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Odometer (km)</Label>
                        <Input v-model="form.odometer_reading" type="number" min="0" placeholder="Current reading" />
                        <InputError :message="form.errors.odometer_reading" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Next Service Date</Label>
                        <Input v-model="form.next_maintenance_date" type="date" />
                        <InputError :message="form.errors.next_maintenance_date" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Next Service Odometer (km)</Label>
                        <Input v-model="form.next_service_odometer" type="number" min="0" placeholder="Next service reading" />
                        <InputError :message="form.errors.next_service_odometer" />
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
                    {{ form.processing ? 'Saving…' : editing ? 'Save Changes' : 'Add Record' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- ─── Delete Confirm ───────────────────────────────────────────────────── -->
    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Maintenance Record</AlertDialogTitle>
                <AlertDialogDescription>
                    Delete <strong>{{ deleteTarget?.title }}</strong>? This cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive text-destructive-foreground hover:bg-destructive/90" @click="executeDelete">
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as vehiclesIndex, show as vehicleShow } from '@/routes/school/transport-management/vehicles';
import { index as maintenanceIndex, store as maintenanceStore, update as maintenanceUpdate, destroy as maintenanceDestroy } from '@/routes/school/transport-management/maintenance';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Loader2, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface TypeOption    { value: string; label: string; variant?: string }
interface StatusOption  { value: string; label: string; variant?: string; destructive?: boolean }
interface VehicleSummary { uuid: string; name?: string | null; plate_number: string }

interface MaintenanceRow {
    uuid: string;
    maintenance_type: string;
    title: string;
    status: string;
    service_provider?: string | null;
    cost?: string | number | null;
    odometer_reading?: number | null;
    scheduled_date?: string | null;
    maintenance_date: string;
    completed_date?: string | null;
    next_maintenance_date?: string | null;
    next_service_odometer?: number | null;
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
    open_count: number;
    last_service?: string | null;
    next_due?: string | null;
}

interface Props {
    vehicle: VehicleSummary;
    records: Paginated<MaintenanceRow>;
    stats: Stats;
    maintenanceTypes: TypeOption[];
    maintenanceStatuses: StatusOption[];
    filters: { search?: string; status?: string; type?: string };
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Vehicles', href: vehiclesIndex.url() },
    { title: props.vehicle.name ?? props.vehicle.plate_number, href: vehicleShow.url(props.vehicle) },
    { title: 'Maintenance', href: '#' },
];

const getTypeOption   = (v: string) => props.maintenanceTypes.find((t) => t.value === v);
const getStatusOption = (v: string) => props.maintenanceStatuses.find((s) => s.value === v);

// ─── Filters / pagination ─────────────────────────────────────────────────────
const filters = reactive({
    search: props.filters?.search ?? '',
    status: props.filters?.status ?? 'all',
    type:   props.filters?.type ?? 'all',
});
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const applyFilters = () => {
    router.get(maintenanceIndex.url(props.vehicle), filters, { preserveState: true, replace: true });
};

const goToPage = (page: number) => {
    router.get(maintenanceIndex.url(props.vehicle), { ...filters, page }, { preserveState: true });
};

// ─── Dialog state ─────────────────────────────────────────────────────────────
const dialogOpen = ref(false);
const editing = ref<MaintenanceRow | null>(null);
const deleteDialogOpen = ref(false);
const deleteTarget = ref<MaintenanceRow | null>(null);

const today = () => new Date().toISOString().slice(0, 10);

const form = useForm({
    maintenance_type:      '',
    title:                 '',
    status:                'scheduled',
    service_provider:      '',
    cost:                  '',
    odometer_reading:      '',
    scheduled_date:        '',
    maintenance_date:      today(),
    completed_date:        '',
    next_maintenance_date: '',
    next_service_odometer: '',
    notes:                 '',
});

const resetForm = () => {
    form.maintenance_type      = '';
    form.title                 = '';
    form.status                = 'scheduled';
    form.service_provider      = '';
    form.cost                  = '';
    form.odometer_reading      = '';
    form.scheduled_date        = '';
    form.maintenance_date      = today();
    form.completed_date        = '';
    form.next_maintenance_date = '';
    form.next_service_odometer = '';
    form.notes                 = '';
    form.clearErrors();
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (rec: MaintenanceRow) => {
    editing.value = rec;
    form.maintenance_type      = rec.maintenance_type;
    form.title                 = rec.title;
    form.status                = rec.status;
    form.service_provider      = rec.service_provider ?? '';
    form.cost                  = rec.cost != null ? String(rec.cost) : '';
    form.odometer_reading      = rec.odometer_reading != null ? String(rec.odometer_reading) : '';
    form.scheduled_date        = rec.scheduled_date ? rec.scheduled_date.slice(0, 10) : '';
    form.maintenance_date      = rec.maintenance_date.slice(0, 10);
    form.completed_date        = rec.completed_date ? rec.completed_date.slice(0, 10) : '';
    form.next_maintenance_date = rec.next_maintenance_date ? rec.next_maintenance_date.slice(0, 10) : '';
    form.next_service_odometer = rec.next_service_odometer != null ? String(rec.next_service_odometer) : '';
    form.notes                 = rec.notes ?? '';
    form.clearErrors();
    dialogOpen.value = true;
};

const normalizePayload = (data: Record<string, any>) => ({
    ...data,
    cost:                  data.cost === '' ? null : Number(data.cost),
    odometer_reading:      data.odometer_reading === '' ? null : Number(data.odometer_reading),
    scheduled_date:        data.scheduled_date === '' ? null : data.scheduled_date,
    completed_date:        data.completed_date === '' ? null : data.completed_date,
    next_maintenance_date: data.next_maintenance_date === '' ? null : data.next_maintenance_date,
    next_service_odometer: data.next_service_odometer === '' ? null : Number(data.next_service_odometer),
    service_provider:      data.service_provider === '' ? null : data.service_provider,
    notes:                 data.notes === '' ? null : data.notes,
});

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => { dialogOpen.value = false; resetForm(); editing.value = null; },
    };

    form.transform((data) => normalizePayload(data));

    if (editing.value) {
        form.put(maintenanceUpdate.url({ vehicle: props.vehicle, maintenance: editing.value }), options);
        return;
    }
    form.post(maintenanceStore.url(props.vehicle), options);
};

const confirmDelete = (rec: MaintenanceRow) => {
    deleteTarget.value = rec;
    deleteDialogOpen.value = true;
};

const executeDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(maintenanceDestroy.url({ vehicle: props.vehicle, maintenance: deleteTarget.value }), {
        preserveScroll: true,
        onSuccess: () => { deleteDialogOpen.value = false; deleteTarget.value = null; },
    });
};

// ─── Formatters ───────────────────────────────────────────────────────────────
const formatCurrency = (amount: number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);

const formatDate = (value: string) =>
    new Date(value).toLocaleDateString('en-NG', { year: 'numeric', month: 'short', day: 'numeric' });

const isOverdue = (date?: string | null) => {
    if (!date) return false;
    return new Date(date) < new Date();
};
</script>

<template>
    <SchoolLayout container title="Vehicles" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Vehicles</h2>
                <p class="text-muted-foreground">Manage the school transport fleet details and status tracking</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Vehicle
            </Button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search plate, vehicle name, brand, or model..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-52">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
                    <SelectItem value="maintenance">Maintenance</SelectItem>
                    <SelectItem value="out_of_service">Out Of Service</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Vehicle</TableHead>
                            <TableHead>Plate</TableHead>
                            <TableHead>Fuel Type</TableHead>
                            <TableHead>Capacities</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Tracker</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="vehicles.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">No vehicles found.</TableCell>
                        </TableRow>
                        <TableRow v-for="vehicle in vehicles.data" :key="vehicle.uuid">
                            <TableCell>
                                <div class="font-medium">{{ vehicle.name || 'Unnamed vehicle' }}</div>
                                <div class="text-sm text-muted-foreground">{{ vehicle.brand || '—' }} {{ vehicle.model || '' }} {{ vehicle.year || '' }}</div>
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="font-mono">{{ vehicle.plate_number }}</Badge>
                            </TableCell>
                            <TableCell>{{ vehicle.fuel_type || '—' }}</TableCell>
                            <TableCell>
                                <div class="text-sm">
                                    Seats: {{ vehicle.seat_capacity ?? 0 }}
                                </div>
                                <div class="text-sm text-muted-foreground">
                                    Fuel: {{ vehicle.fuel_capacity ?? 0 }} L
                                </div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="getStatusOption(vehicle.status)?.variant ?? 'secondary'">
                                    {{ getStatusOption(vehicle.status)?.label ?? prettyStatus(vehicle.status) }}
                                </Badge>
                                <div class="mt-1 text-xs text-muted-foreground" v-if="vehicle.status_at">
                                    {{ formatDateTime(vehicle.status_at) }}
                                </div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm">{{ vehicle.tracker_device_id || '—' }}</div>
                                <div class="text-xs text-muted-foreground" v-if="vehicle.current_latitude !== null && vehicle.current_longitude !== null">
                                    {{ vehicle.current_latitude }}, {{ vehicle.current_longitude }}
                                </div>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(vehicle)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Change Status" @click="openStatus(vehicle)">
                                        <RefreshCw class="h-4 w-4 text-blue-600" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="vehicles.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ vehicles.from }} to {{ vehicles.to }} of {{ vehicles.total }} vehicles
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!vehicles.prev_page_url" @click="goToPage(vehicles.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!vehicles.next_page_url" @click="goToPage(vehicles.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Vehicle' : 'Add Vehicle' }}</DialogTitle>
                <DialogDescription>Keep transport fleet details up to date.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="vehicle-name">Vehicle Name</Label>
                        <Input id="vehicle-name" v-model="form.name" placeholder="School Bus A" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle-plate">Plate Number</Label>
                        <Input id="vehicle-plate" v-model="form.plate_number" placeholder="ABC-123XY" />
                        <InputError :message="form.errors.plate_number" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle-brand">Brand</Label>
                        <Input id="vehicle-brand" v-model="form.brand" placeholder="Toyota" />
                        <InputError :message="form.errors.brand" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle-model">Model</Label>
                        <Input id="vehicle-model" v-model="form.model" placeholder="Hiace" />
                        <InputError :message="form.errors.model" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle-year">Year</Label>
                        <Input id="vehicle-year" v-model="form.year" type="number" min="1900" max="2100" />
                        <InputError :message="form.errors.year" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle-fuel">Fuel Type</Label>
                        <Select v-model="form.fuel_type">
                            <SelectTrigger id="vehicle-fuel">
                                <SelectValue placeholder="Select fuel type" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="petrol">Petrol</SelectItem>
                                <SelectItem value="diesel">Diesel</SelectItem>
                                <SelectItem value="electric">Electric</SelectItem>
                                <SelectItem value="hybrid">Hybrid</SelectItem>
                                <SelectItem value="cng">CNG</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.fuel_type" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle-tracker">Tracker Device ID</Label>
                        <Input id="vehicle-tracker" v-model="form.tracker_device_id" placeholder="TRK-001" />
                        <InputError :message="form.errors.tracker_device_id" />
                    </div>


                    <div class="space-y-1.5">
                        <Label for="vehicle-seat-capacity">Seat Capacity</Label>
                        <Input id="vehicle-seat-capacity" v-model="form.seat_capacity" type="number" min="0" />
                        <InputError :message="form.errors.seat_capacity" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle-fuel-capacity">Fuel Capacity (L)</Label>
                        <Input id="vehicle-fuel-capacity" v-model="form.fuel_capacity" type="number" min="0" step="0.01" />
                        <InputError :message="form.errors.fuel_capacity" />
                    </div>
                    
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="vehicle-notes">Notes</Label>
                        <Textarea id="vehicle-notes" v-model="form.notes" placeholder="Condition, service schedule, and route notes..." />
                        <InputError :message="form.errors.notes" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="submit">
                    {{ editing ? 'Save Changes' : 'Create Vehicle' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="statusVehicle ? `/transport-management/vehicles/${statusVehicle.uuid}/status` : ''"
        :current-status="statusVehicle?.status ?? ''"
        :statuses="statuses"
        title="Change Vehicle Status"
        :description="`Update the status for <strong>${statusVehicle?.name ?? statusVehicle?.plate_number ?? 'this vehicle'}</strong>.`"
    />
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@/components/InputError.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, RefreshCw } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface StatusOption {
    value: string;
    label: string;
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    destructive?: boolean;
}

interface VehicleRow {
    uuid: string;
    name?: string | null;
    plate_number: string;
    brand?: string | null;
    model?: string | null;
    fuel_type?: string | null;
    tracker_device_id?: string | null;
    current_latitude?: string | number | null;
    current_longitude?: string | number | null;
    year?: number | null;
    seat_capacity?: number | null;
    fuel_capacity?: string | number | null;
    status: 'active' | 'inactive' | 'maintenance' | 'out_of_service';
    status_at?: string | null;
    notes?: string | null;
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
    vehicles: Paginated<VehicleRow>;
    statuses: StatusOption[];
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Vehicles', href: '/transport-management/vehicles' },
];

const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const applyFilters = () => {
    router.get('/transport-management/vehicles', filters, { preserveState: true, replace: true });
};

const goToPage = (page: number) => {
    router.get('/transport-management/vehicles', { ...filters, page }, { preserveState: true });
};

const dialogOpen = ref(false);
const editing = ref<VehicleRow | null>(null);
const statusDialogOpen = ref(false);
const statusVehicle = ref<VehicleRow | null>(null);

const form = useForm({
    name: '',
    plate_number: '',
    brand: '',
    model: '',
    fuel_type: 'petrol',
    tracker_device_id: '',
    year: '',
    seat_capacity: '0',
    fuel_capacity: '0',
    notes: '',
});

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.name = '';
    form.plate_number = '';
    form.brand = '';
    form.model = '';
    form.fuel_type = 'petrol';
    form.tracker_device_id = '';
    form.year = '';
    form.seat_capacity = '0';
    form.fuel_capacity = '0';
    form.notes = '';
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (vehicle: VehicleRow) => {
    editing.value = vehicle;
    form.name = vehicle.name || '';
    form.plate_number = vehicle.plate_number;
    form.brand = vehicle.brand || '';
    form.model = vehicle.model || '';
    form.fuel_type = vehicle.fuel_type || 'petrol';
    form.tracker_device_id = vehicle.tracker_device_id || '';
    form.year = vehicle.year ? String(vehicle.year) : '';
    form.seat_capacity = String(vehicle.seat_capacity ?? 0);
    form.fuel_capacity = String(vehicle.fuel_capacity ?? 0);
    form.notes = vehicle.notes || '';
    form.clearErrors();
    dialogOpen.value = true;
};

const openStatus = (vehicle: VehicleRow) => {
    statusVehicle.value = vehicle;
    statusDialogOpen.value = true;
};

const normalizePayload = (data: Record<string, unknown>) => ({
    ...data,
    year: data.year === '' ? null : Number(data.year),
    seat_capacity: data.seat_capacity === '' ? 0 : Number(data.seat_capacity),
    fuel_capacity: data.fuel_capacity === '' ? 0 : Number(data.fuel_capacity),
    tracker_device_id: data.tracker_device_id === '' ? null : data.tracker_device_id,
    notes: data.notes === '' ? null : data.notes,
});

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            resetForm();
            editing.value = null;
        },
    };

    form.transform((data) => normalizePayload(data));

    if (editing.value) {
        form.put(`/transport-management/vehicles/${editing.value.uuid}`, options);
        return;
    }

    form.post('/transport-management/vehicles', options);
};

const getStatusOption = (value: string) => props.statuses.find((status) => status.value === value);

const prettyStatus = (status: VehicleRow['status']) => {
    return status.replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase());
};

const formatDateTime = (value?: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleString();
};
</script>

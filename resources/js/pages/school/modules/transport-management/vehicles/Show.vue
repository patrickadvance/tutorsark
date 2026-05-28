<template>
    <SchoolLayout container :title="vehicle.name ?? vehicle.plate_number" class="space-y-4 pb-6" :breadcrumbs="breadcrumbs">

        <!-- ─── Vehicle header card ───────────────────────────────────────────── -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">

            <!-- Title row -->
            <div class="flex items-start justify-between gap-4 p-4 sm:p-5">
                <div class="flex min-w-0 items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 ring-2 ring-primary/20">
                        <Truck class="h-5 w-5 text-primary" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h1 class="text-base font-semibold leading-tight">{{ vehicle.name ?? 'Unnamed Vehicle' }}</h1>
                            <Badge variant="outline" class="font-mono text-[10px]">{{ vehicle.plate_number }}</Badge>
                            <Badge :variant="(getStatusOption(vehicle.status)?.variant ?? 'secondary') as any" class="text-[10px]">
                                {{ getStatusOption(vehicle.status)?.label ?? vehicle.status }}
                            </Badge>
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            <span v-if="vehicle.brand">{{ vehicle.brand }}</span>
                            <span v-if="vehicle.brand && vehicle.model"> {{ vehicle.model }}</span>
                            <span v-else-if="vehicle.model">{{ vehicle.model }}</span>
                            <span v-if="vehicle.year"> · {{ vehicle.year }}</span>
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 gap-2">
                    <template v-if="canEdit">
                        <Button variant="outline" size="sm" class="gap-1.5" @click="openEdit">
                            <Pencil class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Edit</span>
                        </Button>
                        <Button variant="outline" size="sm" class="gap-1.5" @click="statusDialogOpen = true">
                            <RefreshCw class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Status</span>
                        </Button>
                    </template>
                    <Button v-if="canDelete" variant="outline" size="sm" class="gap-1.5 border-destructive/30 text-destructive hover:bg-destructive/10" @click="deleteDialogOpen = true">
                        <Trash2 class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Delete</span>
                    </Button>
                </div>
            </div>

            <!-- Info strip -->
            <div class="grid grid-cols-2 divide-x border-t sm:grid-cols-4 sm:divide-y-0">
                <div class="px-4 py-3 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Fuel Type</p>
                    <p class="mt-0.5 text-sm font-medium capitalize">{{ vehicle.fuel_type ?? '—' }}</p>
                </div>
                <div class="px-4 py-3 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Seat Capacity</p>
                    <p class="mt-0.5 text-sm font-medium">{{ vehicle.seat_capacity ?? 0 }}</p>
                </div>
                <div class="border-t px-4 py-3 sm:border-t-0 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Fuel Capacity</p>
                    <p class="mt-0.5 text-sm font-medium">{{ vehicle.fuel_capacity ?? 0 }} L</p>
                </div>
                <div class="border-t px-4 py-3 sm:border-t-0 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Tracker ID</p>
                    <p class="mt-0.5 truncate font-mono text-xs font-medium">{{ vehicle.tracker_device_id ?? '—' }}</p>
                </div>
            </div>

            <!-- Notes strip -->
            <div v-if="vehicle.notes" class="border-t px-4 py-3 sm:px-5">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Notes</p>
                <p class="mt-0.5 text-sm leading-relaxed text-muted-foreground">{{ vehicle.notes }}</p>
            </div>
        </div>

        <!-- ─── Navigation grid ───────────────────────────────────────────────── -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <!-- Fuel Logs -->
            <Link :href="fuelLogsIndex.url(vehicle)" class="block">
                <div class="group flex items-center justify-between rounded-xl border bg-card p-4 shadow-sm transition-colors hover:bg-muted/40">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10">
                            <Fuel class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">Fuel Logs</p>
                            <p class="text-xs text-muted-foreground">
                                <span v-if="fuelLogCount > 0">{{ fuelLogCount }} entr{{ fuelLogCount === 1 ? 'y' : 'ies' }}</span>
                                <span v-else>Track refuelling fill-ups</span>
                            </p>
                        </div>
                    </div>
                    <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                </div>
            </Link>

            <!-- Maintenance -->
            <Link :href="maintenanceIndex.url(vehicle)" class="block">
                <div class="group flex items-center justify-between rounded-xl border bg-card p-4 shadow-sm transition-colors hover:bg-muted/40">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10">
                            <Wrench class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">Maintenance</p>
                            <p class="text-xs text-muted-foreground">
                                <span v-if="maintenanceCount > 0">{{ maintenanceCount }} record{{ maintenanceCount === 1 ? '' : 's' }}</span>
                                <span v-else>Service and repair history</span>
                            </p>
                        </div>
                    </div>
                    <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                </div>
            </Link>
        </div>

    </SchoolLayout>

    <!-- ─── Edit Dialog (reuse same form as Index.vue) ────────────────────────── -->
    <Dialog :open="editDialogOpen" @update:open="editDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Edit Vehicle</DialogTitle>
                <DialogDescription>Keep transport fleet details up to date.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Vehicle Name</Label>
                        <Input v-model="editForm.name" placeholder="School Bus A" />
                        <InputError :message="editForm.errors.name" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Plate Number <span class="text-destructive">*</span></Label>
                        <Input v-model="editForm.plate_number" placeholder="ABC-123XY" />
                        <InputError :message="editForm.errors.plate_number" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Brand</Label>
                        <Input v-model="editForm.brand" placeholder="Toyota" />
                        <InputError :message="editForm.errors.brand" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Model</Label>
                        <Input v-model="editForm.model" placeholder="Hiace" />
                        <InputError :message="editForm.errors.model" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Year</Label>
                        <Input v-model="editForm.year" type="number" min="1900" max="2100" />
                        <InputError :message="editForm.errors.year" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Fuel Type</Label>
                        <Select v-model="editForm.fuel_type">
                            <SelectTrigger><SelectValue placeholder="Select fuel type" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="petrol">Petrol</SelectItem>
                                <SelectItem value="diesel">Diesel</SelectItem>
                                <SelectItem value="cng">CNG</SelectItem>
                                <SelectItem value="electric">Electric</SelectItem>
                                <SelectItem value="hybrid">Hybrid</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="editForm.errors.fuel_type" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Seat Capacity</Label>
                        <Input v-model="editForm.seat_capacity" type="number" min="0" />
                        <InputError :message="editForm.errors.seat_capacity" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Fuel Capacity (L)</Label>
                        <Input v-model="editForm.fuel_capacity" type="number" min="0" step="0.01" />
                        <InputError :message="editForm.errors.fuel_capacity" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Tracker Device ID</Label>
                        <Input v-model="editForm.tracker_device_id" placeholder="Device ID" />
                        <InputError :message="editForm.errors.tracker_device_id" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Notes</Label>
                        <Textarea v-model="editForm.notes" placeholder="Condition, service schedule..." rows="2" />
                        <InputError :message="editForm.errors.notes" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="editDialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="editForm.processing" @click="submitEdit">
                    <Loader2 v-if="editForm.processing" class="h-4 w-4 animate-spin" />
                    {{ editForm.processing ? 'Saving…' : 'Save Changes' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="`/transport-management/vehicles/${vehicle.uuid}/status`"
        :current-status="vehicle.status"
        :statuses="statuses"
        title="Change Vehicle Status"
        :description="`Update the status for <strong>${vehicle.name ?? vehicle.plate_number}</strong>.`"
    />

    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Vehicle</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to delete <strong>{{ vehicle.name ?? vehicle.plate_number }}</strong>?
                    This action can be undone by an administrator.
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
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as vehiclesIndex } from '@/routes/school/transport-management/vehicles';
import { index as fuelLogsIndex } from '@/routes/school/transport-management/fuel-logs';
import { index as maintenanceIndex } from '@/routes/school/transport-management/maintenance';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ChevronRight, Fuel, Loader2, Pencil, RefreshCw, Trash2, Truck, Wrench } from 'lucide-vue-next';
import { ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface VehicleDetail {
    uuid: string;
    name?: string | null;
    plate_number: string;
    brand?: string | null;
    model?: string | null;
    fuel_type?: string | null;
    tracker_device_id?: string | null;
    year?: number | null;
    seat_capacity?: number | null;
    fuel_capacity?: string | number | null;
    status: string;
    notes?: string | null;
}

interface Props {
    vehicle: VehicleDetail;
    statuses: StatusOption[];
    canEdit: boolean;
    canDelete: boolean;
    fuelLogCount: number;
    maintenanceCount: number;
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Vehicles', href: vehiclesIndex.url() },
    { title: props.vehicle.name ?? props.vehicle.plate_number, href: '#' },
];

const getStatusOption = (value: string) => props.statuses.find((s) => s.value === value);

// ─── Edit dialog ──────────────────────────────────────────────────────────────
const editDialogOpen = ref(false);
const statusDialogOpen = ref(false);
const deleteDialogOpen = ref(false);

const executeDelete = () => {
    router.delete(`/transport-management/vehicles/${props.vehicle.uuid}`, {
        onSuccess: () => router.visit(vehiclesIndex.url()),
    });
};

const editForm = useForm({
    name:              props.vehicle.name ?? '',
    plate_number:      props.vehicle.plate_number,
    brand:             props.vehicle.brand ?? '',
    model:             props.vehicle.model ?? '',
    fuel_type:         props.vehicle.fuel_type ?? 'petrol',
    tracker_device_id: props.vehicle.tracker_device_id ?? '',
    year:              props.vehicle.year ? String(props.vehicle.year) : '',
    seat_capacity:     String(props.vehicle.seat_capacity ?? 0),
    fuel_capacity:     String(props.vehicle.fuel_capacity ?? 0),
    notes:             props.vehicle.notes ?? '',
});

const openEdit = () => {
    editForm.name              = props.vehicle.name ?? '';
    editForm.plate_number      = props.vehicle.plate_number;
    editForm.brand             = props.vehicle.brand ?? '';
    editForm.model             = props.vehicle.model ?? '';
    editForm.fuel_type         = props.vehicle.fuel_type ?? 'petrol';
    editForm.tracker_device_id = props.vehicle.tracker_device_id ?? '';
    editForm.year              = props.vehicle.year ? String(props.vehicle.year) : '';
    editForm.seat_capacity     = String(props.vehicle.seat_capacity ?? 0);
    editForm.fuel_capacity     = String(props.vehicle.fuel_capacity ?? 0);
    editForm.notes             = props.vehicle.notes ?? '';
    editForm.clearErrors();
    editDialogOpen.value = true;
};

const submitEdit = () => {
    editForm
        .transform((data) => ({
            ...data,
            year:              data.year === '' ? null : Number(data.year),
            seat_capacity:     data.seat_capacity === '' ? 0 : Number(data.seat_capacity),
            fuel_capacity:     data.fuel_capacity === '' ? 0 : Number(data.fuel_capacity),
            tracker_device_id: data.tracker_device_id === '' ? null : data.tracker_device_id,
            notes:             data.notes === '' ? null : data.notes,
        }))
        .put(`/transport-management/vehicles/${props.vehicle.uuid}`, {
            preserveScroll: true,
            onSuccess: () => { editDialogOpen.value = false; },
        });
};
</script>

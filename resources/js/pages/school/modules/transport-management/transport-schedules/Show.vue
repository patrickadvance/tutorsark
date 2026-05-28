<template>
    <SchoolLayout container :title="schedule.transport_route?.name ?? 'Schedule'" class="space-y-4 pb-6" :breadcrumbs="breadcrumbs">

        <!-- ─── Main card ─────────────────────────────────────────────────────── -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">

            <!-- Title row -->
            <div class="flex items-start justify-between gap-4 p-4 sm:p-5">
                <div class="flex min-w-0 items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 ring-2 ring-primary/20">
                        <Bus class="h-5 w-5 text-primary" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h1 class="text-base font-semibold leading-tight">{{ schedule.transport_route?.name ?? '—' }}</h1>
                            <Badge v-if="schedule.transport_route?.code" variant="outline" class="font-mono text-[10px]">
                                {{ schedule.transport_route.code }}
                            </Badge>
                            <Badge :variant="schedule.is_active ? 'success' : 'secondary'" class="text-[10px]">
                                {{ schedule.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ schedule.academic_session?.name }}<span v-if="schedule.term"> · {{ schedule.term.name }}</span>
                        </p>
                        <p
                            v-if="schedule.transport_route?.start_location || schedule.transport_route?.end_location"
                            class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground"
                        >
                            <MapPin class="h-3 w-3 shrink-0" />
                            {{ schedule.transport_route?.start_location ?? '—' }}
                            <ArrowRight class="h-3 w-3 shrink-0" />
                            {{ schedule.transport_route?.end_location ?? '—' }}
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <Button variant="outline" size="sm" class="gap-1.5" @click="openEdit">
                        <Pencil class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Edit</span>
                    </Button>
                    <Button
                        v-if="canDelete"
                        variant="outline"
                        size="sm"
                        class="gap-1.5 text-destructive hover:bg-destructive/10 hover:text-destructive"
                        :disabled="hasEnrollments"
                        :title="hasEnrollments ? 'Cannot delete: this schedule has active enrollments' : 'Delete schedule'"
                        @click="deleteDialogOpen = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Delete</span>
                    </Button>
                </div>
            </div>

            <!-- Vehicle / Driver strip -->
            <div class="grid grid-cols-1 divide-y border-t sm:grid-cols-2 sm:divide-x sm:divide-y-0">
                <div class="flex items-center gap-3 px-4 py-3 sm:px-5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted">
                        <Truck class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Vehicle</p>
                        <p class="truncate text-sm font-medium">{{ schedule.vehicle?.name ?? '—' }}</p>
                        <p class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                            <span v-if="schedule.vehicle?.plate_number" class="rounded bg-muted px-1.5 py-0.5 font-mono text-[10px]">
                                {{ schedule.vehicle.plate_number }}
                            </span>
                            <span v-if="schedule.vehicle?.seat_capacity">{{ schedule.vehicle.seat_capacity }} seats</span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3 px-4 py-3 sm:px-5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted">
                        <UserRound class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Driver</p>
                        <p class="truncate text-sm font-medium">{{ schedule.driver?.name ?? '—' }}</p>
                        <p v-if="schedule.driver?.email" class="truncate text-xs text-muted-foreground">{{ schedule.driver.email }}</p>
                    </div>
                </div>
            </div>

            <!-- Pricing strip -->
            <div class="border-t">
                <p class="px-4 pb-1 pt-3 text-[10px] font-medium uppercase tracking-wide text-muted-foreground sm:px-5">Pricing</p>
                <div v-if="schedule.prices?.length" class="grid divide-x border-t" :class="schedule.prices.length >= 3 ? 'grid-cols-3' : schedule.prices.length === 2 ? 'grid-cols-2' : 'grid-cols-1'">
                    <div v-for="price in schedule.prices" :key="price.schedule_type" class="px-4 py-3 sm:px-5">
                        <Badge :variant="(getScheduleOption(price.schedule_type)?.variant ?? 'secondary') as any" class="text-[10px]">
                            {{ getScheduleOption(price.schedule_type)?.label ?? price.schedule_type }}
                        </Badge>
                        <p class="mt-1.5 text-lg font-bold tracking-tight">{{ formatAmount(price.amount) }}</p>
                    </div>
                </div>
                <p v-else class="border-t px-4 py-3 text-xs text-muted-foreground sm:px-5">No prices configured.</p>
            </div>

            <!-- Notes strip -->
            <div v-if="schedule.notes" class="border-t px-4 py-3 sm:px-5">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Notes</p>
                <p class="mt-0.5 text-sm leading-relaxed text-muted-foreground">{{ schedule.notes }}</p>
            </div>
        </div>

        <!-- ─── Navigation grid ───────────────────────────────────────────────── -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <!-- Enrollments -->
            <Link :href="enrollmentsIndex.url(schedule)" class="block">
                <div class="group flex items-center justify-between rounded-xl border bg-card p-4 shadow-sm transition-colors hover:bg-muted/40">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10">
                            <Users class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">Enrollments</p>
                            <p v-if="capacity > 0" class="text-xs text-muted-foreground">{{ enrolledCount }} / {{ capacity }} seats filled</p>
                            <p v-else class="text-xs text-muted-foreground">Manage enrolled passengers</p>
                            <div v-if="capacity > 0" class="mt-1.5 h-1.5 w-28 overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="occupancyPercent >= 100 ? 'bg-destructive' : occupancyPercent >= 80 ? 'bg-orange-500' : 'bg-primary'"
                                    :style="`width: ${Math.min(occupancyPercent, 100)}%`"
                                />
                            </div>
                        </div>
                    </div>
                    <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                </div>
            </Link>

            <!-- Trips -->
            <div
                class="rounded-xl border bg-card shadow-sm"
                :class="enrolledCount === 0 ? 'opacity-60' : ''"
            >
                <template v-if="enrolledCount > 0">
                    <Link :href="tripsIndex.url(schedule)" class="block">
                        <div class="group flex items-center justify-between p-4 transition-colors hover:bg-muted/40">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10">
                                    <ClipboardList class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <p class="text-sm font-medium">Trips</p>
                                    <p class="text-xs text-muted-foreground">Log daily runs and mark boarding attendance</p>
                                </div>
                            </div>
                            <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                    </Link>
                </template>
                <template v-else>
                    <div class="flex items-center justify-between p-4 cursor-not-allowed">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-muted">
                                <ClipboardList class="h-5 w-5 text-muted-foreground" />
                            </div>
                            <div>
                                <p class="text-sm font-medium">Trips</p>
                                <p class="text-xs text-muted-foreground">Enroll passengers first before logging trips</p>
                            </div>
                        </div>
                        <LockKeyhole class="h-4 w-4 text-muted-foreground" />
                    </div>
                </template>
            </div>
        </div>

    </SchoolLayout>

    <!-- ─── Edit Dialog ──────────────────────────────────────────────────────── -->
    <Dialog :open="editDialogOpen" @update:open="editDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Edit Schedule</DialogTitle>
                <DialogDescription>Update vehicle, driver, prices or status.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <!-- Context (read-only) -->
                <div class="rounded-md border bg-muted/30 px-3 py-2 text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">{{ schedule.academic_session?.name }}</span>
                    <span class="mx-1.5">·</span>
                    <span class="font-medium text-foreground">{{ schedule.term?.name }}</span>
                    <span class="mx-1.5">·</span>
                    {{ schedule.transport_route?.name }}
                </div>

                <!-- Vehicle + Driver -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label>Vehicle <span class="text-destructive">*</span></Label>
                        <Select v-model="editForm.vehicle_id">
                            <SelectTrigger><SelectValue placeholder="Select vehicle" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="v in vehicles" :key="v.id" :value="String(v.id)">
                                    {{ v.name }} ({{ v.plate_number }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="editForm.errors.vehicle_id" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Driver <span class="text-destructive">*</span></Label>
                        <Select v-model="editForm.driver_id">
                            <SelectTrigger><SelectValue placeholder="Select driver" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="d in drivers" :key="d.id" :value="String(d.id)">
                                    {{ d.name }}<span v-if="d.license_class" class="text-muted-foreground"> — {{ d.license_class }}</span>
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="editForm.errors.driver_id" />
                    </div>
                </div>

                <!-- Prices -->
                <div class="space-y-2">
                    <Label>Prices <span class="text-destructive">*</span></Label>
                    <div class="grid grid-cols-3 gap-3">
                        <div v-for="st in scheduleTypes" :key="st.value" class="space-y-1.5">
                            <Badge :variant="(st.variant ?? 'secondary') as any" class="px-1.5 py-0 text-[11px]">{{ st.label }}</Badge>
                            <Input v-model="editForm.prices[st.value]" type="number" min="0" step="0.01" placeholder="0.00" />
                            <InputError :message="(editForm.errors as any)[`prices.${st.value}`]" />
                        </div>
                    </div>
                    <InputError :message="editForm.errors.prices" />
                </div>

                <!-- Notes -->
                <div class="space-y-1.5">
                    <Label>Notes</Label>
                    <Textarea v-model="editForm.notes" placeholder="Optional notes..." rows="2" />
                    <InputError :message="editForm.errors.notes" />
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

    <!-- ─── Delete Confirm ───────────────────────────────────────────────────── -->
    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Transport Schedule</AlertDialogTitle>
                <AlertDialogDescription>
                    Delete the schedule for
                    <strong>{{ schedule.transport_route?.name }}</strong>?
                    This cannot be undone if any enrollments have been paid.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <div v-if="deleteError" class="mx-4 rounded-md border border-destructive/30 bg-destructive/10 px-3 py-2 text-sm text-destructive">
                {{ deleteError }}
            </div>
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
import { index as termTransportSchedulesIndex } from '@/routes/school/transport-management/terms/transport-schedules';
import { index as termsIndex, show as termShow } from '@/routes/school/session-management/terms';
import { index as enrollmentsIndex } from '@/routes/school/transport-management/enrollments';
import { index as tripsIndex } from '@/routes/school/transport-management/trips';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Bus, ChevronRight, ClipboardList, Loader2, LockKeyhole, MapPin, Pencil, Trash2, Truck, UserRound, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface ScheduleOption { value: string; label: string; variant?: string }
interface VehicleRow     { id: number; name: string; plate_number: string; seat_capacity?: number | null }
interface DriverRow      { id: number; name: string; license_class?: string | null }
interface PriceRow       { schedule_type: string; amount: string | number }

interface Schedule {
    id: number;
    uuid: string;
    is_active: boolean;
    notes?: string | null;
    academic_session_id: number;
    term_id: number;
    transport_route_id: number;
    vehicle_id: number;
    driver_id: number;
    academic_session?: { id: number; uuid: string; name: string } | null;
    term?: { id: number; uuid: string; name: string } | null;
    transport_route?: { name: string; code?: string | null; start_location?: string | null; end_location?: string | null } | null;
    vehicle?: { name: string; plate_number: string; seat_capacity?: number | null } | null;
    driver?: { name: string; email?: string } | null;
    prices: PriceRow[];
}

interface Props {
    schedule: Schedule;
    vehicles: VehicleRow[];
    drivers: DriverRow[];
    scheduleTypes: ScheduleOption[];
    sessions: { id: number; name: string; terms: { id: number; name: string }[] }[];
    enrolledCount: number;
    capacity: number;
    canDelete: boolean;
    hasEnrollments: boolean;
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const occupancyPercent = computed(() =>
    props.capacity > 0 ? Math.round((props.enrolledCount / props.capacity) * 100) : 0,
);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Terms', href: termsIndex.url() },
    { title: props.schedule.term?.name ?? 'Term', href: termShow.url(props.schedule.term ?? '') },
    { title: 'Transport Schedules', href: termTransportSchedulesIndex.url(props.schedule.term ?? '') },
    { title: props.schedule.transport_route?.name ?? 'Schedule', href: '#' },
];

// ─── Edit dialog ─────────────────────────────────────────────────────────────
const editDialogOpen = ref(false);
const emptyPrices = () => Object.fromEntries(props.scheduleTypes.map((st) => [st.value, ''])) as Record<string, string>;

const editForm = useForm({
    academic_session_id: String(props.schedule.academic_session_id),
    term_id:             String(props.schedule.term_id),
    transport_route_id:  String(props.schedule.transport_route_id),
    vehicle_id:          String(props.schedule.vehicle_id),
    driver_id:           String(props.schedule.driver_id),
    notes:               props.schedule.notes ?? '',
    prices:              (() => {
        const p = emptyPrices();
        for (const pr of props.schedule.prices ?? []) p[pr.schedule_type] = String(pr.amount);
        return p;
    })(),
});

const openEdit = () => {
    editForm.vehicle_id = String(props.schedule.vehicle_id);
    editForm.driver_id  = String(props.schedule.driver_id);
    editForm.notes      = props.schedule.notes ?? '';
    editForm.prices     = emptyPrices();
    for (const pr of props.schedule.prices ?? []) editForm.prices[pr.schedule_type] = String(pr.amount);
    editForm.clearErrors();
    editDialogOpen.value = true;
};

const submitEdit = () => {
    const payload = {
        ...editForm.data(),
        prices: Object.fromEntries(
            Object.entries(editForm.prices).map(([k, v]) => [k, v === '' ? null : Number(v)])
        ),
    };
    editForm.transform(() => payload).put(`/transport-management/transport-schedules/${props.schedule.uuid}`, {
        preserveScroll: true,
        onSuccess: () => { editDialogOpen.value = false; },
    });
};

// ─── Delete ──────────────────────────────────────────────────────────────────
const deleteDialogOpen = ref(false);
const deleteError = ref<string | null>(null);

const executeDelete = () => {
    deleteError.value = null;
    router.delete(`/transport-management/transport-schedules/${props.schedule.uuid}`, {
        preserveScroll: true,
        onError: (errors) => {
            deleteError.value = errors.delete ?? 'An error occurred while deleting this schedule.';
        },
        onSuccess: () => { deleteDialogOpen.value = false; },
    });
};

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getScheduleOption = (v: string) => props.scheduleTypes.find((s: ScheduleOption) => s.value === v);
const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));
</script>

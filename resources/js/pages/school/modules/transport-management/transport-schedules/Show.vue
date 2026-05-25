<template>
    <SchoolLayout container :title="schedule.transport_route?.name ?? 'Schedule'" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- ─── Hero card ──────────────────────────────────────────────────────── -->
        <div class="relative overflow-hidden rounded-xl border bg-card shadow-sm">
            <!-- Decorative blobs -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
            </div>

            <div class="relative px-5 py-5 sm:px-6">
                <!-- Top row: icon + info + edit button -->
                <div class="flex flex-wrap items-start gap-4">
                    <!-- Icon -->
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-2 ring-primary/20">
                        <Bus class="h-6 w-6 text-primary" />
                    </div>

                    <!-- Main info -->
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-bold leading-tight tracking-tight">
                                {{ schedule.transport_route?.name }}
                            </h1>
                            <Badge v-if="schedule.transport_route?.code" variant="outline" class="font-mono text-xs">
                                {{ schedule.transport_route.code }}
                            </Badge>
                            <Badge :variant="schedule.is_active ? 'success' : 'secondary'" class="text-xs">
                                {{ schedule.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ schedule.academic_session?.name }}
                            <span class="mx-1">·</span>
                            {{ schedule.term?.name }}
                        </p>
                        <div
                            v-if="schedule.transport_route?.start_location || schedule.transport_route?.end_location"
                            class="flex flex-wrap items-center gap-1 text-xs text-muted-foreground"
                        >
                            <MapPin class="h-3 w-3 shrink-0" />
                            <span>{{ schedule.transport_route?.start_location ?? '—' }}</span>
                            <ArrowRight class="h-3 w-3 shrink-0" />
                            <span>{{ schedule.transport_route?.end_location ?? '—' }}</span>
                        </div>
                    </div>

                    <!-- Edit button -->
                    <Button variant="outline" size="sm" class="shrink-0" @click="openEdit">
                        <Pencil class="mr-1.5 h-3.5 w-3.5" />
                        Edit
                    </Button>
                </div>

                <!-- Divider + compact details -->
                <div class="mt-4 border-t pt-4">
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                        <!-- Vehicle -->
                        <div class="flex items-start gap-2.5">
                            <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-muted">
                                <Truck class="h-3.5 w-3.5 text-muted-foreground" />
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">Vehicle</dt>
                                <dd class="truncate text-sm font-medium">{{ schedule.vehicle?.name ?? '—' }}</dd>
                                <dd class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                    <span v-if="schedule.vehicle?.plate_number" class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px]">
                                        {{ schedule.vehicle.plate_number }}
                                    </span>
                                    <span v-if="schedule.vehicle?.seat_capacity">{{ schedule.vehicle.seat_capacity }} seats</span>
                                </dd>
                            </div>
                        </div>

                        <!-- Driver -->
                        <div class="flex items-start gap-2.5">
                            <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-muted">
                                <UserRound class="h-3.5 w-3.5 text-muted-foreground" />
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">Driver</dt>
                                <dd class="truncate text-sm font-medium">{{ schedule.driver?.name ?? '—' }}</dd>
                                <dd v-if="schedule.driver?.email" class="truncate text-xs text-muted-foreground">
                                    {{ schedule.driver.email }}
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- ─── Pricing ───────────────────────────────────────────────────────── -->
        <Card>
            <CardHeader class="pb-3">
                <div class="flex items-center gap-2">
                    <Banknote class="h-4 w-4 text-muted-foreground" />
                    <CardTitle class="text-sm font-semibold">Pricing</CardTitle>
                </div>
            </CardHeader>
            <Separator />
            <CardContent class="pt-4">
                <div v-if="!schedule.prices?.length" class="py-5 text-center text-sm text-muted-foreground">
                    No prices configured.
                </div>
                <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div
                        v-for="price in schedule.prices"
                        :key="price.schedule_type"
                        class="rounded-lg border bg-muted/30 px-4 py-3"
                    >
                        <Badge
                            :variant="(getScheduleOption(price.schedule_type)?.variant ?? 'secondary') as any"
                            class="text-[11px]"
                        >
                            {{ getScheduleOption(price.schedule_type)?.label ?? price.schedule_type }}
                        </Badge>
                        <p class="mt-2 text-lg font-bold tracking-tight">{{ formatAmount(price.amount) }}</p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- ─── Notes ─────────────────────────────────────────────────────────── -->
        <Card v-if="schedule.notes">
            <CardHeader class="pb-3">
                <div class="flex items-center gap-2">
                    <FileText class="h-4 w-4 text-muted-foreground" />
                    <CardTitle class="text-sm font-semibold">Notes</CardTitle>
                </div>
            </CardHeader>
            <Separator />
            <CardContent class="pt-4">
                <p class="text-sm leading-relaxed text-muted-foreground">{{ schedule.notes }}</p>
            </CardContent>
        </Card>

        <!-- ─── Enrollments nav ───────────────────────────────────────────────── -->
        <a :href="enrollmentsIndex.url(schedule)" class="block">
            <Card class="transition-colors hover:bg-muted/40">
                <CardContent class="flex items-center justify-between px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-muted">
                            <Users class="h-4 w-4 text-muted-foreground" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">Enrollments</p>
                            <p class="text-xs text-muted-foreground">Manage students and staff enrolled in this schedule</p>
                        </div>
                    </div>
                    <ChevronRight class="h-4 w-4 text-muted-foreground" />
                </CardContent>
            </Card>
        </a>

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
                        <Label>Vehicle</Label>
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
                        <Label>Driver</Label>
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
                    <Label>Prices <span class="text-xs font-normal text-muted-foreground">(at least one required)</span></Label>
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
                <Button type="button" :disabled="editForm.processing" @click="submitEdit">Save Changes</Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as termTransportSchedulesIndex } from '@/routes/school/transport-management/terms/transport-schedules';
import { index as termsIndex, show as termShow } from '@/routes/school/session-management/terms';
import { index as enrollmentsIndex } from '@/routes/school/transport-management/enrollments';
import type { BreadcrumbItem } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { ArrowRight, Banknote, Bus, ChevronRight, FileText, MapPin, Pencil, Truck, UserRound, Users } from 'lucide-vue-next';
import { ref } from 'vue';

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
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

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

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getScheduleOption = (v: string) => props.scheduleTypes.find((s: ScheduleOption) => s.value === v);
const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));
</script>

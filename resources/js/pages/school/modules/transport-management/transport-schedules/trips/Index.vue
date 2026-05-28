<template>
    <SchoolLayout container :title="`${schedule.transport_route?.name ?? 'Schedule'} — Trips`" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- ─── Schedule context banner ────────────────────────────────────────── -->
        <div class="relative overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
            </div>
            <div class="relative flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-2 ring-primary/20">
                        <Bus class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold leading-tight">{{ schedule.transport_route?.name }}</span>
                            <Badge v-if="schedule.transport_route?.code" variant="outline" class="font-mono text-xs">
                                {{ schedule.transport_route.code }}
                            </Badge>
                        </div>
                        <div class="text-xs text-muted-foreground">
                            {{ schedule.academic_session?.name }} · {{ schedule.term?.name }}
                            <span v-if="schedule.driver?.name"> · {{ schedule.driver.name }}</span>
                            <span v-if="schedule.vehicle?.name"> · {{ schedule.vehicle.name }}</span>
                        </div>
                    </div>
                </div>
                <Button v-if="canCreate" size="sm" @click="openCreate">
                    <Plus class="mr-1.5 h-3.5 w-3.5" />
                    New Trip
                </Button>
            </div>
        </div>

        <!-- ─── Filters ─────────────────────────────────────────────────────────── -->
        <div class="flex flex-wrap gap-3">
            <input
                v-model="filters.date"
                type="date"
                class="h-9 rounded-md border bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                @change="applyFilters"
            />
            <Select :model-value="filters.status" @update:model-value="(v) => { filters.status = v as string; applyFilters() }">
                <SelectTrigger class="h-9 w-36">
                    <SelectValue placeholder="All statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All statuses</SelectItem>
                    <SelectItem v-for="s in tripStatuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select :model-value="filters.schedule_type" @update:model-value="(v) => { filters.schedule_type = v as string; applyFilters() }">
                <SelectTrigger class="h-9 w-36">
                    <SelectValue placeholder="All types" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All types</SelectItem>
                    <SelectItem v-for="t in scheduleTypes" :key="t.value" :value="t.value">{{ t.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Button v-if="hasFilters" variant="ghost" size="sm" class="h-9" @click="clearFilters">
                <X class="mr-1.5 h-3.5 w-3.5" />
                Clear
            </Button>
        </div>

        <!-- ─── Trips table ─────────────────────────────────────────────────────── -->
        <Card>
            <CardContent class="p-0">
                <div v-if="!trips.data.length" class="py-16 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                        <Route class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="text-sm font-medium">No trips found</p>
                    <div class="text-xs text-muted-foreground">Create a trip to get started.</div>
                </div>

                <Table v-else>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Date</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden md:table-cell">Driver</TableHead>
                            <TableHead class="hidden lg:table-cell">Est. Times</TableHead>
                            <TableHead class="hidden lg:table-cell">Actual Times</TableHead>
                            <TableHead>Boarded / Absent</TableHead>
                            <TableHead class="w-16" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="trip in trips.data" :key="trip.uuid">
                            <TableCell class="font-medium">{{ trip.date }}</TableCell>
                            <TableCell>
                                <Badge :variant="(getTypeOption(trip.schedule_type)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getTypeOption(trip.schedule_type)?.label ?? trip.schedule_type }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusOption(trip.status)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getStatusOption(trip.status)?.label ?? trip.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden md:table-cell">
                                <div v-if="trip.relief_driver" class="flex items-center gap-1.5">
                                    <span class="text-sm">{{ trip.relief_driver.name }}</span>
                                    <Badge variant="warning" class="px-1.5 py-0 text-[10px]">Relief</Badge>
                                </div>
                                <span v-else class="text-sm text-muted-foreground">{{ schedule.driver?.name ?? '—' }}</span>
                            </TableCell>
                            <TableCell class="hidden lg:table-cell text-sm text-muted-foreground whitespace-nowrap">
                                <template v-if="trip.estimated_departure_at || trip.estimated_arrival_at">
                                    {{ trip.estimated_departure_at ?? '—' }} → {{ trip.estimated_arrival_at ?? '—' }}
                                </template>
                                <template v-else>—</template>
                            </TableCell>
                            <TableCell class="hidden lg:table-cell text-sm text-muted-foreground whitespace-nowrap">
                                <template v-if="trip.departed_at || trip.arrived_at">
                                    {{ trip.departed_at ?? '—' }} → {{ trip.arrived_at ?? '—' }}
                                </template>
                                <template v-else>—</template>
                            </TableCell>
                            <TableCell class="text-sm whitespace-nowrap">
                                <span class="text-green-600 dark:text-green-400">{{ trip.total_boarded }}</span>
                                <span class="text-muted-foreground"> / </span>
                                <span class="text-red-500">{{ trip.total_absent }}</span>
                            </TableCell>
                            <TableCell>
                                <Link :href="flatShow.url({ transport_trip: trip })">
                                    <Button variant="ghost" size="icon" class="h-8 w-8" title="View trip">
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
        <div v-if="trips.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Page {{ trips.current_page }} of {{ trips.last_page }}</span>
            <div class="flex gap-2">
                <Link v-if="trips.prev_page_url" :href="trips.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="trips.next_page_url" :href="trips.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>

    <!-- ─── Create Trip Dialog ──────────────────────────────────────────────────── -->
    <Dialog :open="createOpen" @update:open="createOpen = $event">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 ring-2 ring-primary/15">
                        <Plus class="h-5 w-5 text-primary" />
                    </div>
                    <div class="space-y-0.5">
                        <DialogTitle class="text-base">New Trip</DialogTitle>
                        <DialogDescription class="text-xs">Schedule a trip for this route.</DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div class="space-y-4">
                <div class="space-y-1.5">
                    <Label class="text-xs">Date <span class="text-destructive">*</span></Label>
                    <Input v-model="createForm.date" type="date" />
                    <InputError :message="createForm.errors.date" />
                </div>
                <div class="space-y-1.5">
                    <Label class="text-xs">Schedule Type <span class="text-destructive">*</span></Label>
                    <Select :model-value="createForm.schedule_type" @update:model-value="(v) => createForm.schedule_type = v as string">
                        <SelectTrigger>
                            <SelectValue placeholder="Select type" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="t in scheduleTypes" :key="t.value" :value="t.value">{{ t.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="createForm.errors.schedule_type" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs">Est. Departure <span class="text-destructive">*</span></Label>
                        <Input v-model="createForm.estimated_departure_at" type="time" class="text-sm" />
                        <InputError :message="createForm.errors.estimated_departure_at" />
                    </div>
                    <div class="space-y-1.5">
                        <Label class="text-xs">Est. Arrival <span class="text-destructive">*</span></Label>
                        <Input v-model="createForm.estimated_arrival_at" type="time" class="text-sm" />
                        <InputError :message="createForm.errors.estimated_arrival_at" />
                    </div>
                </div>
                <div class="space-y-1.5">
                    <Label class="text-xs">Notes</Label>
                    <Textarea v-model="createForm.notes" placeholder="Optional notes…" rows="2" />
                    <InputError :message="createForm.errors.notes" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" size="sm" type="button" @click="createOpen = false">Cancel</Button>
                <Button size="sm" type="button" class="gap-1.5" :disabled="createForm.processing" @click="submitCreate">
                    <Loader2 v-if="createForm.processing" class="h-3.5 w-3.5 animate-spin" />
                    <Plus v-else class="h-3.5 w-3.5" />
                    {{ createForm.processing ? 'Creating…' : 'Create Trip' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as tripsIndex, store as tripsStore, flatShow } from '@/routes/school/transport-management/trips';
import { show as scheduleShow } from '@/routes/school/transport-management/transport-schedules';
import { index as termsIndex, show as termShow } from '@/routes/school/session-management/terms';
import { index as termTransportSchedulesIndex } from '@/routes/school/transport-management/terms/transport-schedules';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Bus, Eye, Loader2, Plus, Route, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

interface Option { value: string; label: string; variant?: string }

interface TripRow {
    uuid: string;
    date: string;
    schedule_type: string;
    status: string;
    relief_driver: { id: number; name: string } | null;
    relief_vehicle: { id: number; uuid: string; name: string; plate_number: string } | null;
    departed_at: string | null;
    arrived_at: string | null;
    estimated_departure_at: string | null;
    estimated_arrival_at: string | null;
    total_boarded: number;
    total_absent: number;
    total_delivered: number;
    notes: string | null;
}

interface Schedule {
    uuid: string;
    academic_session?: { name: string } | null;
    term?: { id: number; uuid: string; name: string } | null;
    transport_route?: { name: string; code?: string | null } | null;
    vehicle?: { uuid: string; name: string; plate_number?: string | null } | null;
    driver?: { id: number; name: string } | null;
}

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    schedule: Schedule;
    trips: Paginated<TripRow>;
    scheduleTypes: Option[];
    tripStatuses: Option[];
    canCreate: boolean;
    canEdit: boolean;
    filters: { date?: string; status?: string; schedule_type?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Terms', href: termsIndex.url() },
    { title: props.schedule.term?.name ?? 'Term', href: termShow.url(props.schedule.term ?? '') },
    { title: 'Transport Schedules', href: termTransportSchedulesIndex.url(props.schedule.term ?? '') },
    { title: props.schedule.transport_route?.name ?? 'Schedule', href: scheduleShow.url(props.schedule) },
    { title: 'Trips', href: '#' },
];

const filters = reactive({
    date:          props.filters.date          ?? '',
    status:        props.filters.status        ?? 'all',
    schedule_type: props.filters.schedule_type ?? 'all',
});

const hasFilters = computed(() => filters.date || (filters.status && filters.status !== 'all') || (filters.schedule_type && filters.schedule_type !== 'all'));

const applyFilters = () => {
    router.get(tripsIndex.url(props.schedule), {
        date:          filters.date          || undefined,
        status:        filters.status !== 'all'        ? filters.status        : undefined,
        schedule_type: filters.schedule_type !== 'all' ? filters.schedule_type : undefined,
    }, { preserveState: true, replace: true });
};

const clearFilters = () => {
    filters.date = '';
    filters.status = 'all';
    filters.schedule_type = 'all';
    applyFilters();
};

// ─── Create dialog ────────────────────────────────────────────────────────────
const createOpen = ref(false);
const createForm = useForm({ date: '', schedule_type: '', estimated_departure_at: '', estimated_arrival_at: '', notes: '' });

const openCreate = () => {
    createForm.reset();
    createForm.clearErrors();
    createOpen.value = true;
};

const submitCreate = () => {
    createForm.post(tripsStore.url(props.schedule), {
        preserveScroll: true,
        onSuccess: () => { createOpen.value = false; },
    });
};

const getTypeOption   = (v: string) => props.scheduleTypes.find((s) => s.value === v);
const getStatusOption = (v: string) => props.tripStatuses.find((s) => s.value === v);
</script>

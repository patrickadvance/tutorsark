<template>
    <SchoolLayout container title="All Trips" class="space-y-5" :breadcrumbs="breadcrumbs">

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
                        <Bus class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <p class="text-sm font-medium">No trips found</p>
                    <p class="text-xs text-muted-foreground">Trips are created from the Transport Schedules section.</p>
                </div>

                <Table v-else>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Date</TableHead>
                            <TableHead>Route</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden md:table-cell">Driver</TableHead>
                            <TableHead class="hidden lg:table-cell">Est. Times</TableHead>
                            <TableHead>Boarded / Absent</TableHead>
                            <TableHead class="w-12" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="trip in trips.data" :key="trip.uuid">
                            <TableCell class="font-medium whitespace-nowrap">{{ trip.date }}</TableCell>
                            <TableCell>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm font-medium">{{ trip.schedule?.transport_route?.name ?? '—' }}</span>
                                    <Badge v-if="trip.schedule?.transport_route?.code" variant="outline" class="px-1.5 py-0 font-mono text-[10px]">
                                        {{ trip.schedule.transport_route.code }}
                                    </Badge>
                                </div>
                                <div v-if="trip.schedule?.term" class="text-xs text-muted-foreground">{{ trip.schedule.term.name }}</div>
                            </TableCell>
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
                                    <Badge variant="warning" class="px-1 py-0 text-[10px]">Relief</Badge>
                                </div>
                                <span v-else class="text-sm text-muted-foreground">{{ trip.schedule?.driver?.name ?? '—' }}</span>
                            </TableCell>
                            <TableCell class="hidden lg:table-cell text-sm text-muted-foreground whitespace-nowrap">
                                <template v-if="trip.estimated_departure_at || trip.estimated_arrival_at">
                                    {{ trip.estimated_departure_at ?? '—' }} → {{ trip.estimated_arrival_at ?? '—' }}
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
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { all, flatShow } from '@/routes/school/transport-management/trips';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Bus, Eye, X } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

interface Option { value: string; label: string; variant?: string }

interface TripRow {
    uuid: string;
    date: string;
    schedule_type: string;
    status: string;
    relief_driver: { id: number; name: string } | null;
    relief_vehicle: { id: number; uuid: string; name: string; plate_number: string } | null;
    estimated_departure_at: string | null;
    estimated_arrival_at: string | null;
    departed_at: string | null;
    arrived_at: string | null;
    total_boarded: number;
    total_absent: number;
    total_delivered: number;
    schedule: {
        uuid: string;
        transport_route?: { name: string; code?: string | null } | null;
        term?: { uuid: string; name: string } | null;
        driver?: { id: number; name: string } | null;
        vehicle?: { uuid: string; name: string } | null;
    } | null;
}

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    trips: Paginated<TripRow>;
    scheduleTypes: Option[];
    tripStatuses: Option[];
    filters: { date?: string; status?: string; schedule_type?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'All Trips', href: '#' },
];

const filters = reactive({
    date:          props.filters.date          ?? '',
    status:        props.filters.status        ?? 'all',
    schedule_type: props.filters.schedule_type ?? 'all',
});

const hasFilters = computed(() =>
    !!filters.date ||
    (!!filters.status && filters.status !== 'all') ||
    (!!filters.schedule_type && filters.schedule_type !== 'all')
);

const applyFilters = () => {
    router.get(all.url(), {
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

const getTypeOption   = (v: string) => props.scheduleTypes.find((s) => s.value === v);
const getStatusOption = (v: string) => props.tripStatuses.find((s) => s.value === v);
</script>

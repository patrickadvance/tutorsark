<template>
    <SchoolLayout container title="Transport Dashboard" class="space-y-6 pb-8" :breadcrumbs="breadcrumbs">

        <!-- ─── Page header ──────────────────────────────────────────────────────── -->
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">Transport Dashboard</h2>
                <p class="text-sm text-muted-foreground">Operations overview · {{ todayFormatted }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="vehiclesIndex.url()">
                    <Button variant="outline" size="sm" class="gap-1.5">
                        <Truck class="h-3.5 w-3.5" />Vehicles
                    </Button>
                </Link>
                <Link :href="schedulesIndex.url()">
                    <Button variant="outline" size="sm" class="gap-1.5">
                        <CalendarClock class="h-3.5 w-3.5" />Schedules
                    </Button>
                </Link>
            </div>
        </div>

        <!-- ─── Attention banner (only when issues exist) ────────────────────────── -->
        <div
            v-if="vehicleStats.out_of_service > 0 || openMaintenanceCount > 0"
            class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 dark:border-amber-900/50 dark:bg-amber-950/30 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-2">
                <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <span class="text-sm font-semibold text-amber-800 dark:text-amber-300">Needs attention</span>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link
                    v-if="vehicleStats.out_of_service > 0"
                    :href="vehiclesIndex.url()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-amber-800 shadow-sm transition-colors hover:bg-amber-50 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-300"
                >
                    <Truck class="h-3.5 w-3.5" />
                    {{ vehicleStats.out_of_service }} vehicle{{ vehicleStats.out_of_service !== 1 ? 's' : '' }} out of service
                </Link>
                <Link
                    v-if="openMaintenanceCount > 0"
                    :href="vehiclesIndex.url()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-amber-800 shadow-sm transition-colors hover:bg-amber-50 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-300"
                >
                    <Wrench class="h-3.5 w-3.5" />
                    {{ openMaintenanceCount }} open maintenance task{{ openMaintenanceCount !== 1 ? 's' : '' }}
                </Link>
            </div>
        </div>

        <!-- ─── KPI strip ────────────────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">

            <Link :href="vehiclesIndex.url()" class="group block">
                <div class="rounded-xl border bg-card p-4 shadow-sm transition-colors group-hover:bg-muted/40">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Vehicles</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-500/10">
                            <Truck class="h-4 w-4 text-blue-600" />
                        </div>
                    </div>
                    <p class="mt-3 text-3xl font-bold tracking-tight">{{ vehicleStats.total }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <span class="font-medium text-green-600">{{ vehicleStats.active }} active</span>
                        <template v-if="vehicleStats.out_of_service > 0">
                            <span class="opacity-40"> · </span><span class="font-medium text-red-600">{{ vehicleStats.out_of_service }} offline</span>
                        </template>
                    </p>
                </div>
            </Link>

            <Link :href="driverProfilesIndex.url()" class="group block">
                <div class="rounded-xl border bg-card p-4 shadow-sm transition-colors group-hover:bg-muted/40">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Drivers</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-500/10">
                            <Users class="h-4 w-4 text-violet-600" />
                        </div>
                    </div>
                    <p class="mt-3 text-3xl font-bold tracking-tight">{{ driverStats.total }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <span class="font-medium text-green-600">{{ driverStats.active }} active</span>
                    </p>
                </div>
            </Link>

            <Link :href="schedulesIndex.url()" class="group block">
                <div class="rounded-xl border bg-card p-4 shadow-sm transition-colors group-hover:bg-muted/40">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Schedules</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-500/10">
                            <CalendarClock class="h-4 w-4 text-orange-600" />
                        </div>
                    </div>
                    <p class="mt-3 text-3xl font-bold tracking-tight">{{ scheduleStats.total }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <span class="font-medium text-green-600">{{ scheduleStats.active }} active</span>
                    </p>
                </div>
            </Link>

            <Link :href="enrollmentsIndex.url()" class="group block">
                <div class="rounded-xl border bg-card p-4 shadow-sm transition-colors group-hover:bg-muted/40">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Enrollments</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-500/10">
                            <BookUser class="h-4 w-4 text-teal-600" />
                        </div>
                    </div>
                    <p class="mt-3 text-3xl font-bold tracking-tight">{{ enrollmentCount }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <span class="font-medium text-green-600">{{ enrollmentStats.confirmed }} confirmed</span>
                        <template v-if="enrollmentStats.pending > 0">
                            <span class="opacity-40"> · </span><span class="text-amber-600">{{ enrollmentStats.pending }} pending</span>
                        </template>
                    </p>
                </div>
            </Link>
        </div>

        <!-- ─── Fleet status + Today's operations ─────────────────────────────────── -->
        <div class="grid gap-4 lg:grid-cols-3">

            <!-- Fleet Status (2/3) -->
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm lg:col-span-2">
                <div class="flex items-center justify-between border-b px-5 py-3.5">
                    <p class="text-sm font-semibold">Fleet Status</p>
                    <Link :href="vehiclesIndex.url()" class="text-xs text-primary hover:underline">Manage</Link>
                </div>
                <div class="grid grid-cols-2 divide-x divide-y sm:grid-cols-4 sm:divide-y-0">
                    <div class="px-5 py-4">
                        <div class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">
                            <span class="h-2 w-2 rounded-full bg-green-500 ring-2 ring-green-500/20"></span>Active
                        </div>
                        <p class="mt-2 text-2xl font-bold">{{ vehicleStats.active }}</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">{{ fleetPct(vehicleStats.active) }}% of fleet</p>
                    </div>
                    <div class="px-5 py-4">
                        <div class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">
                            <span class="h-2 w-2 rounded-full bg-yellow-500 ring-2 ring-yellow-500/20"></span>Servicing
                        </div>
                        <p class="mt-2 text-2xl font-bold">{{ vehicleStats.maintenance }}</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">Under maintenance</p>
                    </div>
                    <div class="px-5 py-4">
                        <div class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">
                            <span class="h-2 w-2 rounded-full bg-red-500 ring-2 ring-red-500/20"></span>Out of service
                        </div>
                        <p class="mt-2 text-2xl font-bold">{{ vehicleStats.out_of_service }}</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">Needs attention</p>
                    </div>
                    <div class="px-5 py-4">
                        <div class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">
                            <span class="h-2 w-2 rounded-full bg-slate-400 ring-2 ring-slate-400/20"></span>Inactive
                        </div>
                        <p class="mt-2 text-2xl font-bold">{{ vehicleStats.inactive }}</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">Not in use</p>
                    </div>
                </div>
                <!-- Fleet utilization bar -->
                <div v-if="vehicleStats.total > 0" class="border-t px-5 py-3.5">
                    <p class="mb-2 text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Fleet utilization</p>
                    <div class="flex h-2 w-full overflow-hidden rounded-full bg-muted">
                        <div class="bg-green-500 transition-all" :style="{ width: fleetPct(vehicleStats.active) + '%' }"></div>
                        <div class="bg-yellow-400 transition-all" :style="{ width: fleetPct(vehicleStats.maintenance) + '%' }"></div>
                        <div class="bg-red-500 transition-all" :style="{ width: fleetPct(vehicleStats.out_of_service) + '%' }"></div>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                        <span class="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>Active {{ fleetPct(vehicleStats.active) }}%
                        </span>
                        <span v-if="vehicleStats.maintenance > 0" class="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                            <span class="h-1.5 w-1.5 rounded-full bg-yellow-400"></span>Servicing {{ fleetPct(vehicleStats.maintenance) }}%
                        </span>
                        <span v-if="vehicleStats.out_of_service > 0" class="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>Out of service {{ fleetPct(vehicleStats.out_of_service) }}%
                        </span>
                        <span v-if="vehicleStats.inactive > 0" class="flex items-center gap-1.5 text-[10px] text-muted-foreground">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>Inactive {{ fleetPct(vehicleStats.inactive) }}%
                        </span>
                    </div>
                </div>
            </div>

            <!-- Today's Operations (1/3) -->
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                <div class="border-b px-5 py-3.5">
                    <p class="text-sm font-semibold">Today's Operations</p>
                </div>
                <div class="divide-y">
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-7 w-7 items-center justify-center rounded-md bg-primary/10">
                                <Route class="h-3.5 w-3.5 text-primary" />
                            </div>
                            <span class="text-sm">Trips scheduled</span>
                        </div>
                        <Badge :variant="tripStats.today > 0 ? 'default' : 'secondary'" class="tabular-nums">{{ tripStats.today }}</Badge>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-7 w-7 items-center justify-center rounded-md bg-blue-500/10">
                                <Truck class="h-3.5 w-3.5 text-blue-600" />
                            </div>
                            <span class="text-sm">In progress</span>
                        </div>
                        <Badge :variant="(tripStats.in_progress > 0 ? 'info' : 'secondary') as any" class="tabular-nums">{{ tripStats.in_progress }}</Badge>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-7 w-7 items-center justify-center rounded-md bg-green-500/10">
                                <CheckCircle2 class="h-3.5 w-3.5 text-green-600" />
                            </div>
                            <span class="text-sm">Completed today</span>
                        </div>
                        <Badge :variant="(tripStats.completed_today > 0 ? 'success' : 'secondary') as any" class="tabular-nums">{{ tripStats.completed_today }}</Badge>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-7 w-7 items-center justify-center rounded-md bg-yellow-500/10">
                                <Wrench class="h-3.5 w-3.5 text-yellow-600" />
                            </div>
                            <span class="text-sm">Open maintenance</span>
                        </div>
                        <Badge :variant="(openMaintenanceCount > 0 ? 'warning' : 'secondary') as any" class="tabular-nums">{{ openMaintenanceCount }}</Badge>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-7 w-7 items-center justify-center rounded-md bg-green-500/10">
                                <Fuel class="h-3.5 w-3.5 text-green-600" />
                            </div>
                            <span class="text-sm">Fuel (this month)</span>
                        </div>
                        <span class="text-sm font-semibold tabular-nums">{{ formatCurrency(fuelThisMonth) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── Enrollment breakdown + Top routes ────────────────────────────────── -->
        <div class="grid gap-4 lg:grid-cols-3">

            <!-- Enrollment Status Breakdown (1/3) -->
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                <div class="flex items-center justify-between border-b px-5 py-3.5">
                    <p class="text-sm font-semibold">Enrollment Breakdown</p>
                    <Link :href="enrollmentsIndex.url()" class="text-xs text-primary hover:underline">View all</Link>
                </div>
                <div v-if="enrollmentTotal === 0" class="flex flex-col items-center justify-center gap-1 py-10 text-center">
                    <BookUser class="h-8 w-8 text-muted-foreground/40" />
                    <p class="text-xs text-muted-foreground">No enrollments recorded yet.</p>
                </div>
                <div v-else class="space-y-4 px-5 py-4">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                                <span class="h-2 w-2 rounded-full bg-green-500"></span>Confirmed
                            </span>
                            <span class="text-xs font-semibold tabular-nums">{{ enrollmentStats.confirmed }}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-green-500 transition-all" :style="{ width: enrollmentPct(enrollmentStats.confirmed) + '%' }"></div>
                        </div>
                    </div>
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                                <span class="h-2 w-2 rounded-full bg-amber-400"></span>Pending
                            </span>
                            <span class="text-xs font-semibold tabular-nums">{{ enrollmentStats.pending }}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-amber-400 transition-all" :style="{ width: enrollmentPct(enrollmentStats.pending) + '%' }"></div>
                        </div>
                    </div>
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                                <span class="h-2 w-2 rounded-full bg-red-400"></span>Cancelled
                            </span>
                            <span class="text-xs font-semibold tabular-nums">{{ enrollmentStats.cancelled }}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-red-400 transition-all" :style="{ width: enrollmentPct(enrollmentStats.cancelled) + '%' }"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Routes by Enrollment (2/3) -->
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm lg:col-span-2">
                <div class="flex items-center justify-between border-b px-5 py-3.5">
                    <div>
                        <p class="text-sm font-semibold">Top Routes by Enrollment</p>
                        <p class="text-[11px] text-muted-foreground">Most enrolled transport routes</p>
                    </div>
                    <Link :href="routesIndex.url()" class="text-xs text-primary hover:underline">All routes</Link>
                </div>
                <div v-if="topRoutes.length === 0" class="flex flex-col items-center justify-center gap-1 py-10 text-center">
                    <Map class="h-8 w-8 text-muted-foreground/40" />
                    <p class="text-xs text-muted-foreground">No route data yet.</p>
                </div>
                <div v-else class="divide-y">
                    <div
                        v-for="(route, idx) in topRoutes"
                        :key="route.id"
                        class="flex items-center gap-4 px-5 py-3.5"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-muted text-[10px] font-bold text-muted-foreground">
                            {{ idx + 1 }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ route.name }}</p>
                            <p class="truncate text-[11px] text-muted-foreground">{{ route.start_location }} → {{ route.end_location }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <div class="hidden h-1.5 w-20 overflow-hidden rounded-full bg-muted sm:block">
                                <div
                                    class="h-full rounded-full bg-primary/60 transition-all"
                                    :style="{ width: topRoutesMax > 0 ? (route.enrollment_count / topRoutesMax * 100) + '%' : '0%' }"
                                ></div>
                            </div>
                            <Badge variant="secondary" class="tabular-nums text-xs">{{ route.enrollment_count }}</Badge>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── Quick Navigation ─────────────────────────────────────────────────── -->
        <div>
            <p class="mb-3 text-xs font-semibold uppercase tracking-widest text-muted-foreground">Quick Access</p>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                <Link v-for="nav in quickNavLinks" :key="nav.label" :href="nav.href" class="group block">
                    <div class="flex flex-col items-center gap-2 rounded-xl border bg-card px-2 py-4 text-center shadow-sm transition-all group-hover:border-primary/30 group-hover:bg-primary/5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-muted transition-colors group-hover:bg-primary/10">
                            <component :is="nav.icon" class="h-5 w-5 text-muted-foreground transition-colors group-hover:text-primary" />
                        </div>
                        <p class="text-[11px] font-medium leading-tight text-muted-foreground group-hover:text-foreground">{{ nav.label }}</p>
                    </div>
                </Link>
            </div>
        </div>

        <!-- ─── Recent Trips ─────────────────────────────────────────────────────── -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="flex items-center justify-between border-b px-5 py-3.5">
                <div>
                    <p class="text-sm font-semibold">Recent Trips</p>
                    <p class="text-[11px] text-muted-foreground">Last 8 recorded trips across all schedules</p>
                </div>
                <Link :href="tripsAll.url()" class="text-xs text-primary hover:underline">View all</Link>
            </div>
            <div v-if="recentTrips.length === 0" class="flex flex-col items-center justify-center gap-2 py-12 text-center">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                    <Route class="h-5 w-5 text-muted-foreground" />
                </div>
                <p class="text-sm font-medium">No trips yet</p>
                <p class="text-xs text-muted-foreground">Trips will appear here once recorded.</p>
            </div>
            <Table v-else>
                <TableHeader>
                    <TableRow>
                        <TableHead>Date</TableHead>
                        <TableHead>Route</TableHead>
                        <TableHead class="hidden md:table-cell">Vehicle</TableHead>
                        <TableHead class="hidden sm:table-cell">Term</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead>Status</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="trip in recentTrips" :key="trip.uuid">
                        <TableCell class="whitespace-nowrap text-sm font-medium">{{ formatDate(trip.date) }}</TableCell>
                        <TableCell class="text-sm">{{ trip.schedule?.transport_route?.name ?? '—' }}</TableCell>
                        <TableCell class="hidden text-xs text-muted-foreground md:table-cell">
                            {{ trip.schedule?.vehicle?.name ?? '—' }}
                        </TableCell>
                        <TableCell class="hidden text-xs text-muted-foreground sm:table-cell">
                            {{ trip.schedule?.term?.name ?? '—' }}
                        </TableCell>
                        <TableCell>
                            <Badge :variant="scheduleTypeBadge(trip.schedule_type) as any" class="text-[10px] capitalize">
                                {{ trip.schedule_type?.replace('_', ' ') ?? '—' }}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <Badge :variant="tripStatusBadge(trip.status) as any" class="text-[10px] capitalize">
                                {{ trip.status.replace('_', ' ') }}
                            </Badge>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { dashboard as dashboardRoute } from '@/routes/school/transport-management';
import { index as driverProfilesIndex } from '@/routes/school/transport-management/driver-profiles';
import { index as routesIndex } from '@/routes/school/transport-management/transport-routes';
import { index as schedulesIndex } from '@/routes/school/transport-management/transport-schedules';
import { index as enrollmentsIndex } from '@/routes/school/transport-management/transport-enrollments';
import { all as tripsAll } from '@/routes/school/transport-management/trips';
import { index as vehiclesIndex } from '@/routes/school/transport-management/vehicles';
import type { BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, BookUser, CalendarClock, CheckCircle2, Fuel, Map, Route, Truck, Users, Wrench } from 'lucide-vue-next';
import { computed } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface VehicleStats {
    total: number;
    active: number;
    maintenance: number;
    out_of_service: number;
    inactive: number;
}
interface DriverStats     { total: number; active: number }
interface ScheduleStats   { total: number; active: number }
interface TripStats       { today: number; in_progress: number; completed: number; completed_today: number }
interface EnrollmentStats { confirmed: number; pending: number; cancelled: number }

interface TopRouteRow {
    id: number;
    name: string;
    code?: string | null;
    start_location: string;
    end_location: string;
    enrollment_count: number;
}

interface TripRow {
    uuid: string;
    date: string;
    status: string;
    schedule_type?: string | null;
    schedule?: {
        transport_route?: { name: string } | null;
        vehicle?: { name: string } | null;
        term?: { name: string } | null;
    } | null;
}

interface Props {
    vehicleStats: VehicleStats;
    driverStats: DriverStats;
    scheduleStats: ScheduleStats;
    tripStats: TripStats;
    routeCount: number;
    enrollmentCount: number;
    enrollmentStats: EnrollmentStats;
    openMaintenanceCount: number;
    fuelThisMonth: number;
    topRoutes: TopRouteRow[];
    recentTrips: TripRow[];
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transport', href: dashboardRoute.url() },
];

// ─── Quick nav ────────────────────────────────────────────────────────────────
const quickNavLinks = [
    { label: 'Vehicles',    href: vehiclesIndex.url(),        icon: Truck },
    { label: 'Drivers',     href: driverProfilesIndex.url(),  icon: Users },
    { label: 'Routes',      href: routesIndex.url(),          icon: Map },
    { label: 'Schedules',   href: schedulesIndex.url(),       icon: CalendarClock },
    { label: 'Enrollments', href: enrollmentsIndex.url(),     icon: BookUser },
    { label: 'Trips',       href: tripsAll.url(),             icon: Route },
];

// ─── Computed ─────────────────────────────────────────────────────────────────
const enrollmentTotal = computed(() =>
    props.enrollmentStats.confirmed + props.enrollmentStats.pending + props.enrollmentStats.cancelled
);
const topRoutesMax = computed(() =>
    props.topRoutes.length > 0 ? Math.max(...props.topRoutes.map(r => r.enrollment_count)) : 0
);
const todayFormatted = new Date().toLocaleDateString('en-NG', {
    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
});

// ─── Helpers ──────────────────────────────────────────────────────────────────
const fleetPct = (count: number) =>
    props.vehicleStats.total > 0 ? Math.round((count / props.vehicleStats.total) * 100) : 0;

const enrollmentPct = (count: number) =>
    enrollmentTotal.value > 0 ? Math.round((count / enrollmentTotal.value) * 100) : 0;

const tripStatusBadge = (status: string) => {
    switch (status) {
        case 'completed':   return 'success';
        case 'in_progress': return 'info';
        case 'cancelled':   return 'destructive';
        default:            return 'secondary';
    }
};

const scheduleTypeBadge = (type?: string | null) => {
    switch (type) {
        case 'pickup':     return 'info';
        case 'dropoff':    return 'warning';
        case 'round_trip': return 'success';
        default:           return 'secondary';
    }
};

const formatCurrency = (amount: number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);

const formatDate = (value: string) =>
    new Date(value).toLocaleDateString('en-NG', { year: 'numeric', month: 'short', day: 'numeric' });
</script>

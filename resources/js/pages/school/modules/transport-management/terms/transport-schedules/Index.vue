<template>
    <SchoolLayout container title="Transport Schedules" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="mt-0.5 text-xl font-bold tracking-tight sm:text-2xl">Transport Schedules</h2>
            
            <Button v-if="canCreate" @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                New Schedule
            </Button>
        </div>

        <!-- Search -->
        <div>
            <Input
                v-model="filters.search"
                placeholder="Search route, vehicle, or driver..."
                class="w-full sm:max-w-sm"
                @input="doSearch"
            />
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Route</TableHead>
                            <TableHead>Vehicle</TableHead>
                            <TableHead>Driver</TableHead>
                            <TableHead>Prices</TableHead>
                            <TableHead>Active</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="schedules.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No transport schedules for this term.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="row in schedules.data" :key="row.uuid">
                            <TableCell>
                                <div class="font-medium">{{ row.transport_route?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.transport_route?.code || '' }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm font-medium">{{ row.vehicle?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.vehicle?.plate_number }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm font-medium">{{ row.driver?.name }}</div>
                            </TableCell>
                            <TableCell>
                                <div class="space-y-0.5">
                                    <div v-for="price in row.prices" :key="price.schedule_type" class="flex items-center gap-1.5 text-xs">
                                        <Badge :variant="(getScheduleOption(price.schedule_type)?.variant ?? 'secondary') as any" class="px-1.5 py-0 text-[10px]">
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
                                <Link :href="scheduleShow.url({ transport_schedule: row.uuid })">
                                    <Button variant="ghost" size="sm" title="View">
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
        <div v-if="schedules.total > 0" class="flex items-center justify-between px-2">
            <p class="text-sm text-muted-foreground">
                Showing {{ schedules.from }} to {{ schedules.to }} of {{ schedules.total }} schedules
            </p>
            <div class="flex gap-2">
                <Button variant="outline" size="sm" :disabled="!schedules.prev_page_url" @click="goToPage(schedules.current_page - 1)">Previous</Button>
                <Button variant="outline" size="sm" :disabled="!schedules.next_page_url" @click="goToPage(schedules.current_page + 1)">Next</Button>
            </div>
        </div>
    </SchoolLayout>

    <!-- Create Dialog -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>New Transport Schedule</DialogTitle>
                <DialogDescription>
                    Adding a schedule for <span class="font-medium text-foreground">{{ term.name }}</span>.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <!-- Route -->
                <div class="space-y-1.5">
                    <Label>Transport Route <span class="text-destructive">*</span></Label>
                    <Select v-model="form.transport_route_id">
                        <SelectTrigger><SelectValue placeholder="Select route" /></SelectTrigger>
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
                        <Label>Vehicle <span class="text-destructive">*</span></Label>
                        <Select v-model="form.vehicle_id">
                            <SelectTrigger><SelectValue placeholder="Select vehicle" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="v in vehicles" :key="v.id" :value="String(v.id)">
                                    {{ v.name }} ({{ v.plate_number }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.vehicle_id" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Driver <span class="text-destructive">*</span></Label>
                        <Select v-model="form.driver_id">
                            <SelectTrigger><SelectValue placeholder="Select driver" /></SelectTrigger>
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
                    <Label>Prices <span class="text-destructive">*</span></Label>
                    <div class="grid grid-cols-3 gap-3">
                        <div v-for="st in scheduleTypes" :key="st.value" class="space-y-1.5">
                            <Badge :variant="(st.variant ?? 'secondary') as any" class="px-1.5 py-0 text-[11px]">{{ st.label }}</Badge>
                            <Input v-model="form.prices[st.value]" type="number" min="0" step="0.01" placeholder="0.00" />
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
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Creating…' : 'Create Schedule' }}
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
import { show as termShow, index as termsIndex } from '@/routes/school/session-management/terms';
import { index as termSchedulesIndex } from '@/routes/school/transport-management/terms/transport-schedules';
import { show as scheduleShow, store as scheduleStore } from '@/routes/school/transport-management/transport-schedules';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Eye, Loader2, Plus } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface ScheduleOption { value: string; label: string; variant?: string }
interface VehicleRow    { id: number; name: string; plate_number: string }
interface DriverRow     { id: number; name: string; license_class?: string | null }
interface RouteRow      { id: number; name: string; code?: string | null }
interface PriceRow      { schedule_type: string; amount: string | number }
interface TermSession   { id: number; uuid: string; name: string }
interface Term          { id: number; uuid: string; name: string; session?: TermSession | null }

interface ScheduleRow {
    uuid: string;
    transport_route?: { name: string; code?: string | null } | null;
    vehicle?: { name: string; plate_number: string } | null;
    driver?: { name: string } | null;
    prices: PriceRow[];
    is_active: boolean;
    notes?: string | null;
    transport_route_id: number;
    vehicle_id: number;
    driver_id: number;
}

interface Paginated<T> {
    data: T[];
    from: number; to: number; total: number;
    current_page: number;
    prev_page_url?: string; next_page_url?: string;
}

interface Props {
    term: Term;
    schedules: Paginated<ScheduleRow>;
    vehicles: VehicleRow[];
    drivers: DriverRow[];
    routes: RouteRow[];
    scheduleTypes: ScheduleOption[];
    filters: { search?: string };
    canCreate: boolean;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Terms', href: termsIndex.url() },
    { title: props.term.name, href: termShow.url({ term: props.term.uuid }) },
    { title: 'Transport Schedules', href: termSchedulesIndex.url({ term: props.term.uuid }) },
];

// ─── Filters ─────────────────────────────────────────────────────────────────
const baseUrl = termSchedulesIndex.url({ term: props.term.uuid });
const filters = reactive({ search: props.filters?.search ?? '' });

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const doSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => router.get(baseUrl, filters, { preserveState: true, replace: true }), 300);
};
const goToPage = (page: number) => router.get(baseUrl, { ...filters, page }, { preserveState: true });

// ─── Create form ─────────────────────────────────────────────────────────────
const dialogOpen = ref(false);
const emptyPrices = () => Object.fromEntries(props.scheduleTypes.map((st) => [st.value, ''])) as Record<string, string>;

const form = useForm({
    academic_session_id: String(props.term.session?.id ?? ''),
    term_id:             String(props.term.id),
    transport_route_id:  '',
    vehicle_id:          '',
    driver_id:           '',
    notes:               '',
    prices:              emptyPrices(),
});

const openCreate = () => {
    form.reset();
    form.clearErrors();
    form.academic_session_id = String(props.term.session?.id ?? '');
    form.term_id             = String(props.term.id);
    form.prices              = emptyPrices();
    dialogOpen.value = true;
};

const submit = () => {
    const payload = {
        ...form.data(),
        prices: Object.fromEntries(
            Object.entries(form.prices).map(([k, v]) => [k, v === '' ? null : Number(v)])
        ),
    };
    form.transform(() => payload).post(scheduleStore.url(), {
        preserveScroll: true,
        onSuccess: () => { dialogOpen.value = false; },
    });
};

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getScheduleOption = (value: string) => props.scheduleTypes.find((s) => s.value === value);
const formatAmount = (amount: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount));
</script>

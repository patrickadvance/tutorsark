<template>
    <SchoolLayout container :title="`Enrollment — ${enrollment.user?.name ?? 'Unknown'}`" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- ─── Hero card ───────────────────────────────────────────────────── -->
        <div class="relative overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
            </div>

            <div class="relative px-5 py-5 sm:px-6">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-2 ring-primary/20">
                        <UserRound class="h-6 w-6 text-primary" />
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-bold leading-tight tracking-tight">
                                {{ enrollment.user?.name }}
                            </h1>
                            <Badge
                                :variant="(getStatusOption(enrollment.status)?.variant ?? 'secondary') as any"
                                class="text-xs"
                            >
                                {{ getStatusOption(enrollment.status)?.label ?? enrollment.status }}
                            </Badge>
                        </div>
                        <p class="text-xs text-muted-foreground">{{ enrollment.user?.email }}</p>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                            <Bus class="h-3 w-3 shrink-0" />
                            <span>{{ schedule.transport_route?.name }}</span>
                            <template v-if="schedule.transport_route?.code">
                                <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px]">{{ schedule.transport_route.code }}</span>
                            </template>
                            <span class="mx-1">·</span>
                            <Badge :variant="(getTypeOption(enrollment.schedule_type)?.variant ?? 'secondary') as any" class="text-[11px]">
                                {{ getTypeOption(enrollment.schedule_type)?.label ?? enrollment.schedule_type }}
                            </Badge>
                        </div>
                    </div>

                    <div class="text-right">
                        <p class="text-2xl font-bold tracking-tight">{{ formatAmount(enrollment.amount) }}</p>
                        <p class="text-xs text-muted-foreground">transport fee</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

            <!-- ─── Left column ────────────────────────────────────────────── -->
            <div class="space-y-5 lg:col-span-2">

                <!-- Pickup Address card -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <MapPin class="h-4 w-4 text-muted-foreground" />
                                <CardTitle class="text-sm font-semibold">Pickup / Drop-off Address</CardTitle>
                            </div>
                            <Button v-if="canEdit" variant="outline" size="sm" @click="openAddressDialog">
                                <Pencil class="mr-1.5 h-3.5 w-3.5" />
                                Edit
                            </Button>
                        </div>
                    </CardHeader>
                    <Separator />
                    <CardContent class="pt-4">
                        <div v-if="enrollment.pickup_address" class="space-y-0.5">
                            <p class="text-sm font-medium">{{ enrollment.pickup_address.address }}</p>
                            <p v-if="enrollment.pickup_address.city || enrollment.pickup_address.state || enrollment.pickup_address.country" class="text-xs text-muted-foreground">
                                {{ [enrollment.pickup_address.city, enrollment.pickup_address.state, enrollment.pickup_address.country].filter(Boolean).join(', ') }}
                            </p>
                            <p v-if="enrollment.pickup_address.postal_code" class="text-xs text-muted-foreground">
                                {{ enrollment.pickup_address.postal_code }}
                            </p>
                            <p v-if="enrollment.pickup_address.latitude && enrollment.pickup_address.longitude" class="pt-1 font-mono text-[11px] text-muted-foreground">
                                {{ enrollment.pickup_address.latitude }}, {{ enrollment.pickup_address.longitude }}
                            </p>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">No pickup address set.</p>
                    </CardContent>
                </Card>

                <!-- Notes card -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <StickyNote class="h-4 w-4 text-muted-foreground" />
                                <CardTitle class="text-sm font-semibold">Notes</CardTitle>
                            </div>
                        </div>
                    </CardHeader>
                    <Separator />
                    <CardContent class="pt-4">
                        <template v-if="canEdit">
                            <Textarea
                                v-model="notesForm.notes"
                                placeholder="Optional notes about this enrollment..."
                                rows="3"
                            />
                            <div v-if="notesForm.isDirty" class="mt-2 flex justify-end gap-2">
                                <Button variant="outline" size="sm" type="button" @click="notesForm.reset()">Cancel</Button>
                                <Button size="sm" type="button" class="gap-1.5" :disabled="notesForm.processing" @click="saveNotes">
                                    <Loader2 v-if="notesForm.processing" class="h-3.5 w-3.5 animate-spin" />
                                    {{ notesForm.processing ? 'Saving…' : 'Save Notes' }}
                                </Button>
                            </div>
                            <InputError :message="notesForm.errors.notes" class="mt-1" />
                        </template>
                        <p v-else-if="enrollment.notes" class="text-sm">{{ enrollment.notes }}</p>
                        <p v-else class="text-sm text-muted-foreground">No notes.</p>
                    </CardContent>
                </Card>
            </div>

            <!-- ─── Right column ───────────────────────────────────────────── -->
            <div class="space-y-5">

                <!-- Invoice card -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center gap-2">
                            <Banknote class="h-4 w-4 text-muted-foreground" />
                            <CardTitle class="text-sm font-semibold">Invoice</CardTitle>
                        </div>
                    </CardHeader>
                    <Separator />
                    <CardContent class="pt-4 space-y-2">
                        <template v-if="enrollment.invoice_item?.invoice">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-muted-foreground">Status</span>
                                <Badge
                                    :variant="invoiceStatusVariant(enrollment.invoice_item.invoice.status)"
                                    class="text-xs capitalize"
                                >
                                    {{ enrollment.invoice_item.invoice.status }}
                                </Badge>
                            </div>
                            <div v-if="enrollment.invoice_item.invoice.total" class="flex items-center justify-between">
                                <span class="text-xs text-muted-foreground">Total</span>
                                <span class="text-sm font-semibold">{{ formatAmount(enrollment.invoice_item.invoice.total) }}</span>
                            </div>
                            <div v-if="enrollment.invoice_item.invoice.due_date" class="flex items-center justify-between">
                                <span class="text-xs text-muted-foreground">Due</span>
                                <span class="text-sm">{{ formatDate(enrollment.invoice_item.invoice.due_date) }}</span>
                            </div>
                        </template>
                        <p v-else class="text-xs text-muted-foreground">No invoice linked.</p>
                    </CardContent>
                </Card>

                <!-- Enrollment details card -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center gap-2">
                            <Info class="h-4 w-4 text-muted-foreground" />
                            <CardTitle class="text-sm font-semibold">Details</CardTitle>
                        </div>
                    </CardHeader>
                    <Separator />
                    <CardContent class="pt-4">
                        <dl class="space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-xs text-muted-foreground">Session</dt>
                                <dd class="font-medium">{{ schedule.academic_session?.name ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-xs text-muted-foreground">Term</dt>
                                <dd class="font-medium">{{ schedule.term?.name ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-xs text-muted-foreground">Enrolled at</dt>
                                <dd class="font-medium">{{ formatDate(enrollment.created_at) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-xs text-muted-foreground">Active</dt>
                                <dd>
                                    <Badge :variant="enrollment.is_active ? 'success' : 'secondary'" class="text-xs">
                                        {{ enrollment.is_active ? 'Yes' : 'No' }}
                                    </Badge>
                                </dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>
            </div>
        </div>

    </SchoolLayout>

    <!-- ─── Edit Address Dialog ───────────────────────────────────────────────── -->
    <Dialog :open="addressDialogOpen" @update:open="addressDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">

            <!-- Custom header: icon + title/description side-by-side -->
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 ring-2 ring-primary/15">
                        <MapPin class="h-5 w-5 text-primary" />
                    </div>
                    <div class="space-y-0.5">
                        <DialogTitle class="text-base">Pickup Location</DialogTitle>
                        <DialogDescription class="text-xs leading-snug">
                            {{ userAddresses.length ? 'Pick a saved address or enter a custom one.' : 'Set the pickup address for this enrollment.' }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <!-- Saved address cards -->
            <template v-if="userAddresses.length">
                <div class="space-y-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Saved addresses</p>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <button
                            v-for="addr in userAddresses"
                            :key="addr.id"
                            type="button"
                            :class="[
                                'relative rounded-xl border p-3 text-left text-xs transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary',
                                addressForm.address_id === String(addr.id)
                                    ? 'border-primary bg-primary/5 shadow-sm ring-1 ring-primary/30'
                                    : 'hover:border-muted-foreground/30 hover:bg-muted/40',
                            ]"
                            @click="fillFromSaved(addr)"
                        >
                            <div class="flex items-start gap-2">
                                <!-- Address text -->
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <p class="truncate font-semibold leading-tight">{{ addr.address }}</p>
                                    <p v-if="addr.city || addr.state" class="truncate text-muted-foreground">
                                        {{ [addr.city, addr.state].filter(Boolean).join(', ') }}
                                    </p>
                                    <p v-if="addr.country" class="text-muted-foreground">{{ addr.country }}</p>
                                </div>
                                <!-- Radio checkmark -->
                                <div
                                    :class="[
                                        'mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 transition-colors',
                                        addressForm.address_id === String(addr.id)
                                            ? 'border-primary bg-primary'
                                            : 'border-muted-foreground/30',
                                    ]"
                                >
                                    <div v-if="addressForm.address_id === String(addr.id)" class="h-1.5 w-1.5 rounded-full bg-primary-foreground" />
                                </div>
                            </div>
                            <!-- Footer row: badges -->
                            <div class="mt-2 flex items-center gap-1.5">
                                <Badge v-if="addr.is_primary" variant="secondary" class="px-1.5 py-0 text-[9px] font-semibold">Primary</Badge>
                                <span v-if="addr.latitude && addr.longitude" class="flex items-center gap-0.5 text-[10px] text-muted-foreground" title="Has GPS coordinates">
                                    <Navigation class="h-2.5 w-2.5" />GPS
                                </span>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Divider -->
                <div class="relative flex items-center gap-3">
                    <div class="h-px flex-1 bg-border" />
                    <span class="text-[11px] text-muted-foreground">or enter manually</span>
                    <div class="h-px flex-1 bg-border" />
                </div>
            </template>

            <!-- Source indicator banner -->
            <div
                v-if="addressForm.address_id"
                class="flex items-center gap-2 rounded-lg border border-primary/20 bg-primary/5 px-3 py-2 text-xs text-primary"
            >
                <MapPin class="h-3.5 w-3.5 shrink-0" />
                <span>Pre-filled from saved address — edits apply to this enrollment only.</span>
            </div>

            <!-- Form fields -->
            <div class="space-y-3">
                <div class="space-y-1.5">
                    <Label class="text-xs">Street Address <span class="text-destructive">*</span></Label>
                    <Input v-model="addressForm.address" placeholder="e.g. 12 Bode Thomas Street" class="text-sm" />
                    <InputError :message="(addressForm.errors as any)['pickup_address.address']" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs">City</Label>
                        <Input v-model="addressForm.city" placeholder="Lagos" class="text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <Label class="text-xs">State / Province</Label>
                        <Input v-model="addressForm.state" placeholder="Lagos State" class="text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs">Country</Label>
                        <Input v-model="addressForm.country" placeholder="Nigeria" class="text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <Label class="text-xs">Postal Code</Label>
                        <Input v-model="addressForm.postal_code" placeholder="100001" class="text-sm" />
                    </div>
                </div>

                <!-- Coordinates -->
                <div class="relative flex items-center gap-3 pt-1">
                    <div class="h-px flex-1 bg-border" />
                    <span class="flex items-center gap-1 text-[11px] text-muted-foreground">
                        <Navigation class="h-3 w-3" />Coordinates
                    </span>
                    <div class="h-px flex-1 bg-border" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs">Latitude</Label>
                        <Input v-model="addressForm.latitude" type="number" step="any" placeholder="e.g. 6.5244" class="font-mono text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <Label class="text-xs">Longitude</Label>
                        <Input v-model="addressForm.longitude" type="number" step="any" placeholder="e.g. 3.3792" class="font-mono text-sm" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" size="sm" type="button" @click="addressDialogOpen = false">Cancel</Button>
                <Button
                    size="sm"
                    type="button"
                    class="gap-1.5"
                    :disabled="addressForm.processing || !addressForm.address.trim()"
                    @click="saveAddress"
                >
                    <Loader2 v-if="addressForm.processing" class="h-3.5 w-3.5 animate-spin" />
                    <Check v-else class="h-3.5 w-3.5" />
                    {{ addressForm.processing ? 'Saving…' : 'Save Location' }}
                </Button>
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
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as enrollmentsIndex } from '@/routes/school/transport-management/enrollments';
import { index as termsIndex, show as termShow } from '@/routes/school/session-management/terms';
import { show as scheduleShow } from '@/routes/school/transport-management/transport-schedules';
import { index as termTransportSchedulesIndex } from '@/routes/school/transport-management/terms/transport-schedules';
import type { BreadcrumbItem } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Banknote, Bus, Check, Info, Loader2, MapPin, Navigation, Pencil, StickyNote, UserRound } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface ScheduleOption { value: string; label: string; variant?: string }

interface AddressRow {
    id: number;
    address: string;
    city?: string | null;
    state?: string | null;
    country?: string | null;
    postal_code?: string | null;
    latitude?: number | null;
    longitude?: number | null;
    is_primary: boolean;
}

interface PickupAddress {
    address: string;
    city?: string | null;
    state?: string | null;
    country?: string | null;
    postal_code?: string | null;
    latitude?: number | null;
    longitude?: number | null;
}

interface Enrollment {
    uuid: string;
    schedule_type: string;
    pickup_address?: PickupAddress | null;
    amount: string | number;
    status: string;
    is_active: boolean;
    notes?: string | null;
    created_at: string;
    user?: { id: number; name: string; email: string; addresses?: AddressRow[] } | null;
    invoice_item?: {
        invoice?: {
            uuid: string;
            status: string;
            total?: string | number | null;
            due_date?: string | null;
        } | null;
    } | null;
}

interface Schedule {
    uuid: string;
    academic_session?: { name: string } | null;
    term?: { id: number; uuid: string; name: string } | null;
    transport_route?: { name: string; code?: string | null } | null;
}

interface Props {
    schedule: Schedule;
    enrollment: Enrollment;
    scheduleTypes: ScheduleOption[];
    enrollmentStatuses: ScheduleOption[];
    canEdit: boolean;
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Terms', href: termsIndex.url() },
    { title: props.schedule.term?.name ?? 'Term', href: termShow.url(props.schedule.term ?? '') },
    { title: 'Transport Schedules', href: termTransportSchedulesIndex.url(props.schedule.term ?? '') },
    { title: props.schedule.transport_route?.name ?? 'Schedule', href: scheduleShow.url(props.schedule) },
    { title: 'Enrollments', href: enrollmentsIndex.url(props.schedule) },
    { title: props.enrollment.user?.name ?? 'Enrollment', href: '#' },
];

const userAddresses = computed<AddressRow[]>(() => props.enrollment.user?.addresses ?? []);

// ─── Address dialog ───────────────────────────────────────────────────────────
const addressDialogOpen = ref(false);

const addressForm = useForm({
    address_id:   '',
    address:      '',
    city:         '',
    state:        '',
    country:      '',
    postal_code:  '',
    latitude:     '',
    longitude:    '',
});

const openAddressDialog = () => {
    const snap = props.enrollment.pickup_address;
    addressForm.address_id  = '';
    addressForm.address     = snap?.address     ?? '';
    addressForm.city        = snap?.city        ?? '';
    addressForm.state       = snap?.state       ?? '';
    addressForm.country     = snap?.country     ?? '';
    addressForm.postal_code = snap?.postal_code ?? '';
    addressForm.latitude    = snap?.latitude    != null ? String(snap.latitude)  : '';
    addressForm.longitude   = snap?.longitude   != null ? String(snap.longitude) : '';
    addressForm.clearErrors();
    addressDialogOpen.value = true;
};

const fillFromSaved = (addr: AddressRow) => {
    // Toggle off if already selected
    if (addressForm.address_id === String(addr.id)) {
        addressForm.address_id = '';
        return;
    }
    addressForm.address_id  = String(addr.id);
    addressForm.address     = addr.address;
    addressForm.city        = addr.city        ?? '';
    addressForm.state       = addr.state       ?? '';
    addressForm.country     = addr.country     ?? '';
    addressForm.postal_code = addr.postal_code ?? '';
    addressForm.latitude    = addr.latitude    != null ? String(addr.latitude)  : '';
    addressForm.longitude   = addr.longitude   != null ? String(addr.longitude) : '';
};

const saveAddress = () => {
    addressForm
        .transform((d) => ({
            address_id:     d.address_id || null,
            pickup_address: d.address.trim()
                ? {
                    address:      d.address,
                    city:         d.city         || null,
                    state:        d.state        || null,
                    country:      d.country      || null,
                    postal_code:  d.postal_code  || null,
                    latitude:     d.latitude  !== '' ? parseFloat(d.latitude)  : null,
                    longitude:    d.longitude !== '' ? parseFloat(d.longitude) : null,
                  }
                : null,
            notes: props.enrollment.notes ?? null,
        }))
        .put(
            `/transport-management/transport-schedules/${props.schedule.uuid}/enrollments/${props.enrollment.uuid}`,
            { preserveScroll: true, onSuccess: () => { addressDialogOpen.value = false; } },
        );
};

// ─── Notes form ───────────────────────────────────────────────────────────────
const notesForm = useForm({
    notes: props.enrollment.notes ?? '',
});

const saveNotes = () => {
    notesForm
        .transform((d) => ({
            notes: d.notes || null,
        }))
        .put(
            `/transport-management/transport-schedules/${props.schedule.uuid}/enrollments/${props.enrollment.uuid}`,
            { preserveScroll: true, onSuccess: () => notesForm.defaults({ notes: notesForm.notes }).reset() },
        );
};

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getTypeOption   = (v: string) => props.scheduleTypes.find((s) => s.value === v);
const getStatusOption = (v: string) => props.enrollmentStatuses.find((s) => s.value === v);

const invoiceStatusVariant = (status: string) => {
    if (status === 'paid') return 'success';
    if (status === 'overdue') return 'destructive';
    return 'secondary';
};

const formatAmount = (amount: string | number | null | undefined) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(Number(amount ?? 0));

const formatDate = (date: string | null | undefined) => {
    if (!date) return '—';
    return new Date(date).toLocaleDateString('en-NG', { day: 'numeric', month: 'short', year: 'numeric' });
};
</script>

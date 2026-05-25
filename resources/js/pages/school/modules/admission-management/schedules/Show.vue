<template>
    <Head :title="schedule.name" />

    <SchoolLayout container :title="schedule.name" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- ── Header ─────────────────────────────────────────────────────────── -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight sm:text-2xl truncate">{{ schedule.name }}</h2>
                    <Badge :variant="schedule.is_active ? 'default' : 'secondary'">
                        {{ schedule.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </div>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-sm text-muted-foreground">
                    <span class="font-mono text-xs">{{ schedule.slug }}</span>
                    <template v-if="schedule.academic_session">
                        <span class="opacity-40">·</span>
                        <span>{{ schedule.academic_session.name }}</span>
                    </template>
                    <template v-if="schedule.capacity">
                        <span class="opacity-40">·</span>
                        <span>{{ totalApplications }}/{{ schedule.capacity }} capacity</span>
                    </template>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <Button variant="outline" size="sm" @click="copyLink">
                    <component :is="linkCopied ? CheckCircle2 : Copy" class="mr-1.5 h-3.5 w-3.5" :class="linkCopied ? 'text-green-600' : ''" />
                    {{ linkCopied ? 'Copied!' : 'Copy Link' }}
                </Button>
                <a :href="applyUrl" target="_blank">
                    <Button variant="outline" size="sm">
                        <ExternalLink class="mr-1.5 h-3.5 w-3.5" /> Public Form
                    </Button>
                </a>
                <Button size="sm" variant="outline" @click="router.visit(editRoute.url({ schedule: schedule.uuid }))">
                    <Pencil class="mr-1.5 h-3.5 w-3.5" /> Edit
                </Button>
                <Button
                    size="sm"
                    :variant="schedule.is_active ? 'destructive' : 'default'"
                    @click="toggleActive"
                >
                    {{ schedule.is_active ? 'Deactivate' : 'Activate' }}
                </Button>
            </div>
        </div>

        <!-- ── Schedule status banner ─────────────────────────────────────────── -->
        <div
            class="flex items-start gap-3 rounded-lg border px-4 py-3 text-sm"
            :class="bannerClass"
        >
            <component :is="bannerIcon" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ bannerText }}</span>
        </div>

        <!-- ── Stat cards ─────────────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <!-- Applications / Capacity -->
            <Card class="sm:col-span-2">
                <CardContent class="p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Applications</p>
                        <Users class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="mt-2 flex items-end gap-2">
                        <p class="font-mono text-2xl font-bold tabular-nums">{{ totalApplications }}</p>
                        <p v-if="schedule.capacity" class="mb-0.5 text-sm text-muted-foreground">/ {{ schedule.capacity }}</p>
                        <p v-else class="mb-0.5 text-xs text-muted-foreground">total</p>
                    </div>
                    <!-- Capacity bar -->
                    <div v-if="schedule.capacity" class="mt-2 h-1.5 w-full rounded-full bg-muted">
                        <div
                            class="h-1.5 rounded-full transition-all"
                            :class="capacityPct >= 100 ? 'bg-destructive' : capacityPct >= 80 ? 'bg-amber-500' : 'bg-primary'"
                            :style="{ width: Math.min(100, capacityPct) + '%' }"
                        />
                    </div>
                    <p v-if="schedule.capacity" class="mt-1 text-xs text-muted-foreground">
                        {{ capacityPct >= 100 ? 'At capacity' : `${Math.round(100 - capacityPct)}% remaining` }}
                    </p>
                </CardContent>
            </Card>

            <!-- Opens -->
            <Card>
                <CardContent class="p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Opens</p>
                        <CalendarCheck class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <p class="mt-2 text-sm font-semibold">{{ formatDate(schedule.opens_at) }}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">{{ relativeDate(schedule.opens_at) }}</p>
                </CardContent>
            </Card>

            <!-- Closes -->
            <Card>
                <CardContent class="p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Closes</p>
                        <CalendarX class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <p class="mt-2 text-sm font-semibold" :class="isClosingSoon && !isClosed ? 'text-amber-600 font-bold' : ''">
                        {{ schedule.closes_at ? formatDate(schedule.closes_at) : 'No deadline' }}
                    </p>
                    <p v-if="schedule.closes_at" class="mt-0.5 text-xs" :class="isClosed ? 'text-destructive' : isClosingSoon ? 'text-amber-600' : 'text-muted-foreground'">
                        {{ relativeDate(schedule.closes_at) }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- ── Status breakdown ───────────────────────────────────────────────── -->
        <div v-if="totalApplications > 0" class="flex flex-wrap gap-2">
            <button
                v-for="s in statuses.filter(s => (statusCounts[s.value] ?? 0) > 0)"
                :key="s.value"
                type="button"
                class="flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-colors hover:bg-muted"
                :class="filters.status === s.value ? 'bg-muted ring-1 ring-foreground/20' : ''"
                @click="filterByStatus(s.value)"
            >
                <span
                    class="h-2 w-2 rounded-full"
                    :class="statusDotClass(s.variant)"
                />
                {{ s.label }}
                <span class="font-bold tabular-nums">{{ statusCounts[s.value] ?? 0 }}</span>
            </button>
            <button
                v-if="filters.status !== 'all'"
                type="button"
                class="flex items-center gap-1 rounded-full border px-3 py-1 text-xs text-muted-foreground hover:bg-muted"
                @click="filterByStatus('all')"
            >
                <X class="h-3 w-3" /> Clear
            </button>
        </div>

        <!-- ── Description + Payment Instructions ────────────────────────────── -->
        <div v-if="schedule.description || schedule.fee_payment_instructions || schedule.application_fee" class="grid gap-4 sm:grid-cols-2">
            <Card v-if="schedule.application_fee">
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600">
                        <Banknote class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Application Fee</p>
                        <p class="text-lg font-bold">{{ formatAmount(Number(schedule.application_fee)) }}</p>
                    </div>
                </CardContent>
            </Card>
            <Card v-if="schedule.description">
                <CardHeader class="pb-2"><CardTitle class="text-sm font-semibold">Description</CardTitle></CardHeader>
                <CardContent class="pt-0"><p class="whitespace-pre-line text-sm text-muted-foreground">{{ schedule.description }}</p></CardContent>
            </Card>
            <Card v-if="schedule.fee_payment_instructions">
                <CardHeader class="pb-2"><CardTitle class="text-sm font-semibold">Payment Instructions</CardTitle></CardHeader>
                <CardContent class="pt-0"><p class="whitespace-pre-line text-sm text-muted-foreground">{{ schedule.fee_payment_instructions }}</p></CardContent>
            </Card>
        </div>

        <!-- ── Applications table ─────────────────────────────────────────────── -->
        <Card>
            <CardHeader class="pb-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <CardTitle class="text-base">Applications</CardTitle>
                    <div class="flex flex-wrap gap-2">
                        <Input
                            v-model="filters.search"
                            placeholder="Search name, email, ref…"
                            class="h-8 w-full text-sm sm:w-56"
                            @input="search"
                        />
                        <Select v-model="filters.status" @update:model-value="filter">
                            <SelectTrigger class="h-8 w-full text-sm sm:w-40"><SelectValue placeholder="All Statuses" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All Statuses</SelectItem>
                                <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Applicant</TableHead>
                            <TableHead>Ref Code</TableHead>
                            <TableHead>Class</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden sm:table-cell">Submitted</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <!-- Empty state -->
                        <TableRow v-if="applications.data.length === 0">
                            <TableCell colspan="6" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-muted-foreground">
                                    <Users class="h-8 w-8 opacity-30" />
                                    <p class="font-medium">
                                        {{ filters.search || filters.status !== 'all' ? 'No matching applications' : 'No applications yet' }}
                                    </p>
                                    <p v-if="!filters.search && filters.status === 'all'" class="text-xs">
                                        Share the public form link to start receiving applications.
                                    </p>
                                    <button
                                        v-if="!filters.search && filters.status === 'all'"
                                        type="button"
                                        class="mt-1 flex items-center gap-1.5 text-xs text-primary underline underline-offset-2"
                                        @click="copyLink"
                                    >
                                        <Copy class="h-3 w-3" /> Copy public form link
                                    </button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="app in applications.data"
                            :key="app.uuid"
                            class="cursor-pointer hover:bg-muted/40"
                            @click="goToApp(app.uuid)"
                        >
                            <TableCell class="font-medium">{{ app.first_name }} {{ app.last_name }}</TableCell>
                            <TableCell class="font-mono text-xs text-muted-foreground">{{ app.reference_code }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ app.school_class?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(app.status)">{{ statusLabel(app.status) }}</Badge>
                            </TableCell>
                            <TableCell class="hidden text-sm text-muted-foreground sm:table-cell">{{ formatDate(app.submitted_at) }}</TableCell>
                            <TableCell>
                                <ChevronRight class="h-4 w-4 text-muted-foreground" />
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="applications.last_page > 1" class="flex justify-end gap-2">
            <button
                v-for="link in applications.links"
                :key="link.label"
                type="button"
                :disabled="!link.url"
                :class="[
                    'inline-flex h-8 items-center justify-center rounded-md border border-input bg-background px-3 text-sm shadow-sm transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50',
                    link.active ? 'font-semibold ring-1 ring-foreground/20' : '',
                ]"
                @click="link.url && router.visit(link.url, { preserveScroll: true })"
                v-html="link.label"
            />
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router } from '@inertiajs/vue3';
import { show as appShow } from '@/routes/school/admission-management/applications';
import { edit as editRoute, toggleActive as toggleActiveRoute } from '@/routes/school/admission-management/schedules';
import {
    AlertCircle, AlertTriangle, Banknote, CalendarCheck, CalendarX,
    CheckCircle2, ChevronRight, Clock, Copy, ExternalLink,
    Pencil, Users, X,
} from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import type { BreadcrumbItem } from '@/types';
import type { Component } from 'vue';

interface Schedule {
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    academic_session: { id: number; name: string } | null;
    opens_at: string;
    closes_at: string | null;
    capacity: number | null;
    application_fee: string | null;
    bank_account_id: number | null;
    fee_payment_instructions: string | null;
    is_active: boolean;
}

interface Application {
    uuid: string;
    first_name: string;
    last_name: string;
    reference_code: string;
    status: string;
    submitted_at: string;
    school_class: { name: string } | null;
}

interface Props {
    schedule: Schedule;
    applications: {
        data: Application[];
        links: { url: string | null; label: string; active: boolean }[];
        last_page: number;
        total: number;
    };
    statusCounts: Record<string, number>;
    statuses: { value: string; label: string; variant: string }[];
    applyUrl: string;
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Admission Schedules', href: '#' },
    { title: props.schedule.name, href: '#' },
];

// ── Filters ──────────────────────────────────────────────────────────────────

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

function search() {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => filter(), 350);
}

function filter() {
    router.get(
        window.location.pathname,
        { search: filters.search || undefined, status: filters.status !== 'all' ? filters.status : undefined },
        { preserveState: true, replace: true },
    );
}

function filterByStatus(status: string) {
    filters.status = status;
    filter();
}

// ── Computed stats ────────────────────────────────────────────────────────────

const totalApplications = computed(() => props.applications.total);

const capacityPct = computed(() =>
    props.schedule.capacity ? (totalApplications.value / props.schedule.capacity) * 100 : 0,
);

// ── Schedule open/close state ─────────────────────────────────────────────────

const now = new Date();
const opensAt = computed(() => new Date(props.schedule.opens_at));
const closesAt = computed(() => props.schedule.closes_at ? new Date(props.schedule.closes_at) : null);

const isUpcoming = computed(() => now < opensAt.value);
const isClosed   = computed(() => closesAt.value !== null && now > closesAt.value);

// Closes within 7 days
const isClosingSoon = computed(() =>
    closesAt.value !== null && !isClosed.value && (closesAt.value.getTime() - now.getTime()) < 7 * 24 * 60 * 60 * 1000,
);

const bannerClass = computed((): string => {
    if (!props.schedule.is_active)     return 'border-destructive/30 bg-destructive/5 text-destructive';
    if (isUpcoming.value)              return 'border-amber-300 bg-amber-50 text-amber-800 dark:bg-amber-950/30 dark:text-amber-400';
    if (isClosed.value)                return 'border-muted bg-muted/50 text-muted-foreground';
    if (isClosingSoon.value)           return 'border-amber-300 bg-amber-50 text-amber-800 dark:bg-amber-950/30 dark:text-amber-400';
    return 'border-green-300 bg-green-50 text-green-800 dark:bg-green-950/30 dark:text-green-400';
});

const bannerIcon = computed((): Component => {
    if (!props.schedule.is_active) return AlertCircle;
    if (isUpcoming.value)          return Clock;
    if (isClosed.value)            return CalendarX;
    if (isClosingSoon.value)       return AlertTriangle;
    return CheckCircle2;
});

const bannerText = computed((): string => {
    if (!props.schedule.is_active) return 'This schedule is inactive and not accepting applications.';
    if (isUpcoming.value)          return `Opens on ${formatDate(props.schedule.opens_at)} — not yet accepting applications.`;
    if (isClosed.value)            return `Closed on ${formatDate(props.schedule.closes_at!)} — no longer accepting applications.`;
    if (isClosingSoon.value)       return `Accepting applications · Closing soon on ${formatDate(props.schedule.closes_at!)}.`;
    return props.schedule.closes_at
        ? `Accepting applications · Closes on ${formatDate(props.schedule.closes_at)}.`
        : 'Accepting applications · No closing deadline.';
});

// ── Helpers ───────────────────────────────────────────────────────────────────

const linkCopied = ref(false);

async function copyLink() {
    await navigator.clipboard.writeText(props.applyUrl);
    linkCopied.value = true;
    setTimeout(() => { linkCopied.value = false; }, 2000);
}

function goToApp(uuid: string) {
    router.visit(appShow.url({ application: uuid }));
}

function toggleActive() {
    router.patch(toggleActiveRoute.url({ schedule: props.schedule.uuid }), {}, { preserveScroll: true });
}

function statusLabel(val: string): string {
    return props.statuses.find((s) => s.value === val)?.label ?? val;
}

function statusVariant(val: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    return (props.statuses.find((s) => s.value === val)?.variant as any) ?? 'secondary';
}

function statusDotClass(variant: string): string {
    const map: Record<string, string> = {
        default:     'bg-foreground',
        secondary:   'bg-muted-foreground',
        destructive: 'bg-destructive',
        outline:     'bg-muted-foreground',
        warning:     'bg-amber-500',
        success:     'bg-green-500',
        info:        'bg-blue-500',
    };
    return map[variant] ?? 'bg-muted-foreground';
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}

function relativeDate(iso: string): string {
    const diff = Math.round((new Date(iso).getTime() - now.getTime()) / 86_400_000);
    if (diff === 0)  return 'Today';
    if (diff === 1)  return 'Tomorrow';
    if (diff === -1) return 'Yesterday';
    if (diff > 0)    return `In ${diff} days`;
    return `${Math.abs(diff)} days ago`;
}

function formatAmount(amount: number): string {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);
}
</script>


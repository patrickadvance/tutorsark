<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import * as schoolsRoute from '@/routes/staff/staff/schools';
import * as subscriptionsRoute from '@/routes/staff/staff/subscriptions';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Progress } from '@/components/ui/progress';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import {
    AlertTriangle,
    ArrowUpRight,
    Banknote,
    BookOpen,
    Briefcase,
    Building2,
    CalendarCheck,
    CalendarClock,
    CheckCircle2,
    Clock,
    CreditCard,
    DoorOpen,
    ExternalLink,
    Globe,
    GraduationCap,
    HardDrive,
    Layers,
    LayoutGrid,
    LibraryBig,
    Mail,
    MapPin,
    Phone,
    Plus,
    Receipt,
    Shield,
    Users,
    User,
    UserRound,
    XCircle,
} from 'lucide-vue-next';

interface RecentInvoice {
    id: number;
    invoice_number: string;
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    charge_type: string;
    charge_type_label: string;
    total: number;
    currency: string;
    due_date: string | null;
    created_at: string;
}

interface PlanLimits {
    staff: number | null;
    students: number | null;
    class_arms: number | null;
    storage_gb: number | null;
}

interface SchoolSubscription {
    id: number;
    uuid: string;
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    billing_cycle: string;
    amount: number;
    currency: string;
    starts_at: string | null;
    ends_at: string | null;
    trial_ends_at: string | null;
    grace_period_ends_at: string | null;
    days_remaining: number | null;
    invoice_count: number;
    paid_count: number;
    total_paid: number;
    plan: { id: number; name: string; slug: string; limits: PlanLimits | null } | null;
    recent_invoices: RecentInvoice[];
}

interface SchoolStats {
    academic_sessions: number;
    terms: number;
    academic_classes: number;
    class_arms: number;
    class_rooms: number;
    departments: number;
    staff: number;
    students: number;
    subjects: number;
    guardians: number;
    fee_structures: number;
    school_classes: number;
}

interface School {
    id: number;
    uuid: string;
    name: string;
    email: string | null;
    phone: string | null;
    address: string | null;
    logo: string | null;
    status: string;
    motto: string | null;
    divisions: string[];
    users_count: number;
    deleted_at: string | null;
    created_at: string;
    updated_at: string;
    domains: { domain: string; url: string }[];
    admin: { id: number; name: string; email: string } | null;
    subscription: SchoolSubscription | null;
    stats: SchoolStats;
}

const props = defineProps<{ school: School }>();

const schoolTab = ref('profile');
const subTab    = ref('overview');

function formatDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function formatAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}

function formatDivision(div: string) {
    return div.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
}

const sub = computed(() => props.school.subscription);

// For TRIAL subscriptions days_remaining is already computed from trial_ends_at by the controller
const daysRemainingVariant = computed(() => {
    const d = sub.value?.days_remaining;
    if (d === null || d === undefined) return 'secondary';
    if (d < 0) return 'destructive';
    if (d <= 7) return 'warning';
    if (d <= 30) return 'info';
    return 'success';
});

const daysRemainingLabel = computed(() => {
    const d = sub.value?.days_remaining;
    if (d === null || d === undefined) return '—';
    if (d < 0) return `Expired ${Math.abs(d)}d ago`;
    if (d === 0) return 'Expires today';
    return `${d}d remaining`;
});

// Billing period progress (0–100)
const billingProgress = computed(() => {
    if (!sub.value) return 0;
    const isTrial = sub.value.status === 'trial';
    const endIso  = isTrial ? sub.value.trial_ends_at : sub.value.ends_at;
    const start   = sub.value.starts_at ? new Date(sub.value.starts_at).getTime() : null;
    const end     = endIso ? new Date(endIso).getTime() : null;
    if (!start || !end || end <= start) return 0;
    const now = Date.now();
    return Math.min(100, Math.max(0, Math.round(((now - start) / (end - start)) * 100)));
});

const statItems = computed(() => [
    { key: 'students',          label: 'Students',       icon: GraduationCap, bg: 'bg-blue-500/10',    fg: 'text-blue-600 dark:text-blue-400' },
    { key: 'staff',             label: 'Staff',          icon: Briefcase,     bg: 'bg-violet-500/10',  fg: 'text-violet-600 dark:text-violet-400' },
    { key: 'guardians',         label: 'Guardians',      icon: UserRound,     bg: 'bg-indigo-500/10',  fg: 'text-indigo-600 dark:text-indigo-400' },
    { key: 'academic_sessions', label: 'Sessions',       icon: CalendarCheck, bg: 'bg-emerald-500/10', fg: 'text-emerald-600 dark:text-emerald-400' },
    { key: 'terms',             label: 'Terms',          icon: Clock,         bg: 'bg-amber-500/10',   fg: 'text-amber-600 dark:text-amber-400' },
    { key: 'academic_classes',  label: 'Classes',        icon: Layers,        bg: 'bg-sky-500/10',     fg: 'text-sky-600 dark:text-sky-400' },
    { key: 'school_classes',    label: 'School Classes', icon: LibraryBig,    bg: 'bg-cyan-500/10',    fg: 'text-cyan-600 dark:text-cyan-400' },
    { key: 'class_arms',        label: 'Class Arms',     icon: LayoutGrid,    bg: 'bg-orange-500/10',  fg: 'text-orange-600 dark:text-orange-400' },
    { key: 'class_rooms',       label: 'Classrooms',     icon: DoorOpen,      bg: 'bg-teal-500/10',    fg: 'text-teal-600 dark:text-teal-400' },
    { key: 'departments',       label: 'Departments',    icon: Users,         bg: 'bg-fuchsia-500/10', fg: 'text-fuchsia-600 dark:text-fuchsia-400' },
    { key: 'subjects',          label: 'Subjects',       icon: BookOpen,      bg: 'bg-rose-500/10',    fg: 'text-rose-600 dark:text-rose-400' },
    { key: 'fee_structures',    label: 'Fee Structures', icon: Banknote,      bg: 'bg-lime-500/10',    fg: 'text-lime-600 dark:text-lime-400' },
] as const);

const initials = computed(() =>
    props.school.admin?.name
        .split(' ')
        .slice(0, 2)
        .map(w => w[0])
        .join('')
        .toUpperCase() ?? '?',
);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Schools', href: schoolsRoute.index.url() },
    { title: props.school.name, href: '#' },
];
</script>

<template>
    <StaffLayout :title="school.name" :breadcrumbs="breadcrumbs">
        <Head :title="school.name" />

        <div class="space-y-5">

            <!-- ── Hero ─────────────────────────────────────────────────── -->
            <div class="relative overflow-hidden rounded-xl border bg-linear-to-br from-card via-card to-muted/40 shadow-sm">
                <!-- decorative blobs -->
                <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                    <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                    <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
                </div>

                <div class="relative px-6 py-6">
                    <div class="flex flex-wrap items-start gap-5">

                        <!-- Logo / Avatar -->
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border-2 border-border bg-background shadow-md">
                            <img v-if="school.logo" :src="school.logo" :alt="school.name"
                                class="h-[72px] w-[72px] rounded-lg object-cover" />
                            <Building2 v-else class="h-9 w-9 text-muted-foreground" />
                        </div>

                        <!-- Identity -->
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-2xl font-bold tracking-tight truncate">{{ school.name }}</h1>
                                <Badge v-if="school.deleted_at" variant="destructive" class="gap-1 shrink-0">
                                    <AlertTriangle class="h-3 w-3" /> Deleted
                                </Badge>
                                <Badge v-else-if="school.status === 'active'" variant="success" class="gap-1 shrink-0">
                                    <CheckCircle2 class="h-3 w-3" /> Active
                                </Badge>
                                <Badge v-else variant="secondary" class="shrink-0">{{ school.status }}</Badge>
                            </div>

                            <p v-if="school.motto" class="text-sm italic text-muted-foreground">"{{ school.motto }}"</p>

                            <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-muted-foreground">
                                <span v-if="school.email" class="flex items-center gap-1.5">
                                    <Mail class="h-3.5 w-3.5 shrink-0" /> {{ school.email }}
                                </span>
                                <span v-if="school.phone" class="flex items-center gap-1.5">
                                    <Phone class="h-3.5 w-3.5 shrink-0" /> {{ school.phone }}
                                </span>
                                <span v-if="school.address" class="flex items-center gap-1.5 max-w-sm truncate">
                                    <MapPin class="h-3.5 w-3.5 shrink-0" /> {{ school.address }}
                                </span>
                            </div>

                            <div v-if="school.domains.length" class="flex flex-wrap gap-2">
                                <a v-for="d in school.domains" :key="d.domain" :href="d.url"
                                    target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-md border bg-background/70 px-2 py-0.5 text-xs text-primary hover:bg-background transition-colors">
                                    <Globe class="h-3 w-3" /> {{ d.domain }}
                                    <ExternalLink class="h-2.5 w-2.5 opacity-60" />
                                </a>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <div class="flex gap-2">
                                <Button v-if="school.domains[0]" as-child size="sm" variant="outline">
                                    <a :href="school.domains[0].url" target="_blank" rel="noopener">
                                        <ExternalLink class="mr-1.5 h-3.5 w-3.5" /> Open School
                                    </a>
                                </Button>
                                <Button as-child size="sm">
                                    <Link :href="subscriptionsRoute.store.url()">
                                        <Plus class="mr-1.5 h-3.5 w-3.5" />
                                        {{ school.subscription ? 'Manage Subscription' : 'Add Subscription' }}
                                    </Link>
                                </Button>
                            </div>
                            <div class="text-xs text-muted-foreground space-y-0.5 text-right">
                                <p class="flex items-center gap-1 justify-end">
                                    <CalendarCheck class="h-3 w-3" /> Joined {{ formatDate(school.created_at) }}
                                </p>
                                <p class="flex items-center gap-1 justify-end">
                                    <Clock class="h-3 w-3" /> Updated {{ formatDate(school.updated_at) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- KPI row -->
                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-500/10">
                                <Users class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ school.users_count }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Users</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-500/10">
                                <Building2 class="h-4 w-4 text-violet-600 dark:text-violet-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ school.divisions.length || '—' }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Divisions</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10">
                                <CreditCard class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold leading-none">{{ school.subscription?.plan?.name ?? 'No Plan' }}</p>
                                <div class="mt-1">
                                    <Badge v-if="school.subscription" :variant="school.subscription.status_variant" class="px-1.5 py-0 text-[10px]">
                                        {{ school.subscription.status_label }}
                                    </Badge>
                                    <span v-else class="text-xs text-muted-foreground">Unsubscribed</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/10">
                                <CalendarClock class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                            </div>
                            <div>
                                <Badge :variant="daysRemainingVariant" class="text-xs font-semibold">{{ daysRemainingLabel }}</Badge>
                                <p class="mt-1 text-xs text-muted-foreground">Subscription</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Two-column card layout ────────────────────────────────── -->
            <div class="grid items-start gap-5 lg:grid-cols-5">

                <!-- ── School Information ───────────────────────────────── -->
                <Card class="overflow-hidden lg:col-span-2">
                    <div class="px-5 pt-4 pb-3">
                        <h2 class="text-base font-semibold">School Information</h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">Profile, admin, connections and database stats</p>
                    </div>

                    <Tabs v-model="schoolTab" class="space-y-0">
                        <div class="border-b px-1">
                            <TabsList class="h-11 gap-0 bg-transparent p-0">
                                <TabsTrigger value="profile" class="h-11 flex flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none">
                                    <Building2 class="inline mr-1.5 h-3.5 w-3.5" /> Profile
                                </TabsTrigger>
                                <TabsTrigger value="admin" class="h-11 flex flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none">
                                    <User class="inline mr-1.5 h-3.5 w-3.5" /> Admin
                                </TabsTrigger>
                                <TabsTrigger value="connections" class="h-11 flex flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none">
                                    <Globe class="inline mr-1.5 h-3.5 w-3.5" /> Connections
                                </TabsTrigger>
                                <TabsTrigger value="stats" class="h-11 flex flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none">
                                    <LayoutGrid class="inline mr-1.5 h-3.5 w-3.5" /> Stats
                                </TabsTrigger>
                            </TabsList>
                        </div>

                        <!-- Profile -->
                        <TabsContent value="profile" class="m-0">
                            <div class="divide-y">
                                <div class="flex items-start justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Name</span>
                                    <span class="text-right text-sm font-medium">{{ school.name }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Status</span>
                                    <Badge v-if="school.deleted_at" variant="destructive">Deleted</Badge>
                                    <Badge v-else-if="school.status === 'active'" variant="success">Active</Badge>
                                    <Badge v-else variant="secondary">{{ school.status }}</Badge>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Email</span>
                                    <a v-if="school.email" :href="`mailto:${school.email}`"
                                        class="text-sm font-medium text-primary hover:underline">{{ school.email }}</a>
                                    <span v-else class="text-sm text-muted-foreground">—</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Phone</span>
                                    <span class="text-sm font-medium">{{ school.phone ?? '—' }}</span>
                                </div>
                                <div class="flex items-start justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Address</span>
                                    <span class="text-right text-sm font-medium">{{ school.address ?? '—' }}</span>
                                </div>
                                <div v-if="school.motto" class="flex items-start justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Motto</span>
                                    <span class="text-right text-sm italic font-medium">{{ school.motto }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Joined</span>
                                    <span class="text-sm font-medium">{{ formatDate(school.created_at) }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-5 py-2.5">
                                    <span class="shrink-0 text-sm text-muted-foreground">Last Updated</span>
                                    <span class="text-sm font-medium">{{ formatDate(school.updated_at) }}</span>
                                </div>
                            </div>
                        </TabsContent>

                        <!-- Admin -->
                        <TabsContent value="admin" class="m-0 p-5">
                            <div v-if="school.admin" class="space-y-4">
                                <div class="flex items-center gap-4">
                                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary/10 text-lg font-bold text-primary">
                                        {{ initials }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold">{{ school.admin.name }}</p>
                                        <p class="truncate text-sm text-muted-foreground">{{ school.admin.email }}</p>
                                    </div>
                                </div>
                                <div class="divide-y rounded-lg border text-sm">
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Name</span>
                                        <span class="font-medium">{{ school.admin.name }}</span>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Email</span>
                                        <a :href="`mailto:${school.admin.email}`" class="font-medium text-primary hover:underline">
                                            {{ school.admin.email }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="flex flex-col items-center justify-center gap-3 py-10 text-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                                    <XCircle class="h-5 w-5 text-muted-foreground" />
                                </div>
                                <p class="text-sm text-muted-foreground">No administrator assigned</p>
                            </div>
                        </TabsContent>

                        <!-- Connections: Divisions + Domains -->
                        <TabsContent value="connections" class="m-0 p-5 space-y-5">
                            <div>
                                <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    <Building2 class="h-3.5 w-3.5" /> Divisions
                                </p>
                                <div v-if="school.divisions.length" class="flex flex-wrap gap-2">
                                    <Badge v-for="div in school.divisions" :key="div" variant="secondary">
                                        {{ formatDivision(div) }}
                                    </Badge>
                                </div>
                                <p v-else class="text-sm text-muted-foreground">No divisions configured</p>
                            </div>
                            <Separator />
                            <div>
                                <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    <Globe class="h-3.5 w-3.5" /> Platform Domains
                                </p>
                                <div v-if="school.domains.length" class="space-y-2">
                                    <a v-for="d in school.domains" :key="d.domain" :href="d.url"
                                        target="_blank" rel="noopener"
                                        class="group flex items-center justify-between rounded-md border px-3 py-2 text-sm transition-colors hover:bg-muted">
                                        <span class="font-mono text-xs">{{ d.domain }}</span>
                                        <ExternalLink class="h-3.5 w-3.5 text-muted-foreground group-hover:text-foreground" />
                                    </a>
                                </div>
                                <p v-else class="text-sm text-muted-foreground">No domains configured</p>
                            </div>
                        </TabsContent>

                        <!-- Stats -->
                        <TabsContent value="stats" class="m-0">
                            <div class="divide-y">
                                <div
                                    v-for="item in statItems"
                                    :key="item.key"
                                    class="flex items-center justify-between px-5 py-3"
                                >
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md" :class="item.bg">
                                            <component :is="item.icon" class="h-3.5 w-3.5" :class="item.fg" />
                                        </div>
                                        <span class="text-sm text-muted-foreground">{{ item.label }}</span>
                                    </div>
                                    <span class="text-sm font-semibold tabular-nums">{{ school.stats[item.key] }}</span>
                                </div>
                            </div>
                        </TabsContent>
                    </Tabs>
                </Card>

                <!-- ── Subscription & Billing ────────────────────────────── -->
                <Card class="overflow-hidden lg:col-span-3">
                    <div class="flex items-start justify-between gap-3 px-5 pt-4 pb-3">
                        <div>
                            <h2 class="text-base font-semibold">Subscription & Billing</h2>
                            <p v-if="sub" class="mt-0.5 text-sm text-muted-foreground">
                                {{ sub.plan?.name ?? 'Unknown Plan' }} ·
                                <span class="capitalize">{{ sub.billing_cycle }}</span> ·
                                {{ formatAmount(sub.amount, sub.currency) }}
                            </p>
                            <p v-else class="mt-0.5 text-sm text-muted-foreground">No active subscription</p>
                        </div>
                        <Button v-if="sub" as-child variant="outline" size="sm" class="shrink-0">
                            <Link :href="subscriptionsRoute.show.url({ subscription: sub.id })">
                                Full Details <ArrowUpRight class="ml-1.5 h-3.5 w-3.5" />
                            </Link>
                        </Button>
                    </div>

                    <Tabs v-model="subTab" class="space-y-0">
                        <div class="border-b px-1">
                            <TabsList class="h-11 gap-0 bg-transparent p-0">
                                <TabsTrigger value="overview" class="h-11 flex flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none">
                                    <CreditCard class="inline mr-1.5 h-3.5 w-3.5" /> Overview
                                </TabsTrigger>
                                <TabsTrigger v-if="sub?.plan?.limits" value="plan" class="h-11 flex flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none">
                                    <Shield class="inline mr-1.5 h-3.5 w-3.5" /> Plan Limits
                                </TabsTrigger>
                                <TabsTrigger value="invoices" class="h-11 flex flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none">
                                    <Receipt class="inline mr-1.5 h-3.5 w-3.5" /> Invoices
                                    <span v-if="sub?.invoice_count"
                                        class="ml-1.5 rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-semibold tabular-nums">
                                        {{ sub.invoice_count }}
                                    </span>
                                </TabsTrigger>
                            </TabsList>
                        </div>

                        <!-- Overview -->
                        <TabsContent value="overview" class="m-0 p-5 space-y-4">
                            <div v-if="sub">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-lg border bg-muted/30 p-4">
                                        <p class="text-xs text-muted-foreground">Status</p>
                                        <Badge :variant="sub.status_variant" class="mt-1.5 text-xs uppercase tracking-wide">
                                            {{ sub.status_label }}
                                        </Badge>
                                    </div>
                                    <div class="rounded-lg border bg-muted/30 p-4">
                                        <p class="text-xs text-muted-foreground">Time Remaining</p>
                                        <Badge :variant="daysRemainingVariant" class="mt-1.5 text-xs font-semibold">
                                            {{ daysRemainingLabel }}
                                        </Badge>
                                    </div>
                                    <div class="rounded-lg border bg-muted/30 p-4">
                                        <p class="text-xs text-muted-foreground">Invoices Paid</p>
                                        <p class="mt-1 text-xl font-bold">
                                            {{ sub.paid_count }}
                                            <span class="text-sm font-normal text-muted-foreground">/ {{ sub.invoice_count }}</span>
                                        </p>
                                    </div>
                                    <div class="rounded-lg border bg-muted/30 p-4">
                                        <p class="text-xs text-muted-foreground">Total Paid</p>
                                        <p class="mt-1 text-xl font-bold">{{ formatAmount(sub.total_paid, sub.currency) }}</p>
                                    </div>
                                </div>

                                <div class="mt-4 rounded-lg border p-4 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <p class="flex items-center gap-2 text-sm font-semibold">
                                            <CalendarClock class="inline h-4 w-4 text-muted-foreground" />
                                            Billing Period
                                            <Badge v-if="sub.status === 'trial'" variant="info" class="text-[10px] px-1.5">Trial</Badge>
                                        </p>
                                        <span class="text-xs text-muted-foreground">{{ billingProgress }}% elapsed</span>
                                    </div>
                                    <Progress :model-value="billingProgress" class="h-2" />
                                    <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                                        <div>
                                            <p class="text-xs text-muted-foreground">Start</p>
                                            <p class="mt-0.5 font-medium">{{ formatDate(sub.starts_at) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-muted-foreground">End</p>
                                            <p class="mt-0.5 font-medium">{{ formatDate(sub.ends_at) }}</p>
                                        </div>
                                        <div v-if="sub.trial_ends_at">
                                            <p class="text-xs text-muted-foreground">Trial Ends</p>
                                            <p class="mt-0.5 font-medium">{{ formatDate(sub.trial_ends_at) }}</p>
                                        </div>
                                        <div v-if="sub.grace_period_ends_at">
                                            <p class="text-xs text-amber-600 dark:text-amber-400">Grace Period Ends</p>
                                            <p class="mt-0.5 font-medium text-amber-700 dark:text-amber-300">{{ formatDate(sub.grace_period_ends_at) }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="flex flex-col items-center justify-center gap-4 py-16 text-center">
                                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                                    <CreditCard class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <div>
                                    <p class="font-semibold">No Subscription</p>
                                    <p class="mt-1 text-sm text-muted-foreground max-w-xs">
                                        This school hasn't been assigned a subscription plan yet.
                                    </p>
                                </div>
                                <Button as-child size="sm">
                                    <Link :href="subscriptionsRoute.store.url()">
                                        <Plus class="mr-1.5 h-3.5 w-3.5" /> Create Subscription
                                    </Link>
                                </Button>
                            </div>
                        </TabsContent>

                        <!-- Plan Limits -->
                        <TabsContent value="plan" class="m-0 p-5">
                            <div v-if="sub?.plan?.limits" class="grid gap-3 sm:grid-cols-2">
                                <div class="flex items-center gap-3 rounded-lg border bg-muted/30 px-4 py-3">
                                    <Users class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <div>
                                        <p class="text-xs text-muted-foreground">Staff</p>
                                        <p class="font-semibold">{{ sub.plan.limits.staff ?? 'Unlimited' }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 rounded-lg border bg-muted/30 px-4 py-3">
                                    <User class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <div>
                                        <p class="text-xs text-muted-foreground">Students</p>
                                        <p class="font-semibold">{{ sub.plan.limits.students ?? 'Unlimited' }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 rounded-lg border bg-muted/30 px-4 py-3">
                                    <Building2 class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <div>
                                        <p class="text-xs text-muted-foreground">Class Arms</p>
                                        <p class="font-semibold">{{ sub.plan.limits.class_arms ?? 'Unlimited' }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 rounded-lg border bg-muted/30 px-4 py-3">
                                    <HardDrive class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <div>
                                        <p class="text-xs text-muted-foreground">Storage</p>
                                        <p class="font-semibold">
                                            {{ sub.plan.limits.storage_gb ? `${sub.plan.limits.storage_gb} GB` : 'Unlimited' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </TabsContent>

                        <!-- Invoices -->
                        <TabsContent value="invoices" class="m-0">
                            <div class="flex items-center justify-between border-b px-5 py-3">
                                <p class="text-sm text-muted-foreground" v-if="sub">
                                    {{ sub.recent_invoices.length }} of {{ sub.invoice_count }} shown ·
                                    {{ sub.paid_count }} paid ·
                                    {{ formatAmount(sub.total_paid, sub.currency) }} total
                                </p>
                                <p v-else class="text-sm text-muted-foreground">No subscription</p>
                                <Button v-if="sub" as-child variant="ghost" size="sm">
                                    <Link :href="subscriptionsRoute.show.url({ subscription: sub.id })">
                                        View All <ArrowUpRight class="ml-1.5 h-3.5 w-3.5" />
                                    </Link>
                                </Button>
                            </div>
                            <Table v-if="sub?.recent_invoices?.length">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Invoice #</TableHead>
                                        <TableHead>Type</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead class="text-right">Amount</TableHead>
                                        <TableHead>Due</TableHead>
                                        <TableHead>Issued</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="inv in sub.recent_invoices" :key="inv.id">
                                        <TableCell class="font-mono text-xs font-medium">{{ inv.invoice_number }}</TableCell>
                                        <TableCell>
                                            <span class="text-xs capitalize text-muted-foreground">{{ inv.charge_type_label }}</span>
                                        </TableCell>
                                        <TableCell>
                                            <Badge :variant="inv.status_variant" class="text-xs">{{ inv.status_label }}</Badge>
                                        </TableCell>
                                        <TableCell class="text-right font-semibold tabular-nums">
                                            {{ formatAmount(inv.total, inv.currency) }}
                                        </TableCell>
                                        <TableCell class="text-sm text-muted-foreground">{{ formatDate(inv.due_date) }}</TableCell>
                                        <TableCell class="text-sm text-muted-foreground">{{ formatDate(inv.created_at) }}</TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                            <div v-else class="flex flex-col items-center justify-center gap-3 py-16 text-center">
                                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                                    <Receipt class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <p class="font-semibold">No Invoices</p>
                                <p class="text-sm text-muted-foreground">No invoices have been generated for this school.</p>
                            </div>
                        </TabsContent>
                    </Tabs>
                </Card>
            </div>
        </div>
    </StaffLayout>
</template>

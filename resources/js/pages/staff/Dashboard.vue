<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import * as schoolsRoute from '@/routes/staff/schools';
import * as usersRoute from '@/routes/staff/users';
import * as subscriptionsRoute from '@/routes/staff/subscriptions';
import * as invoicesRoute from '@/routes/staff/invoices';
import * as devAppsRoute from '@/routes/staff/developer-access-applications';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { type BreadcrumbItem, type User } from '@/types';
import { useInitials } from '@/composables/useInitials';
import {
    AlertTriangle,
    ArrowRight,
    Building2,
    CheckCircle2,
    CreditCard,
    Receipt,
    ShieldCheck,
    TrendingUp,
    Users,
} from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '#' }];

const page = usePage();
const user = computed(() => page.props.auth?.user as User | null);
const { getInitials } = useInitials();

// ── Typed props ──────────────────────────────────────────────────────────────
interface Stats {
    schools: { total: number; active: number; newThisMonth: number };
    users: { total: number };
    subscriptions: { active: number; expiring: number };
    invoices: { pending: number; overdue: number; revenueMonth: number; revenueTotal: number };
    developerApps: { pending: number };
}
interface RecentSchool {
    id: number; uuid: string; name: string; logo: string | null;
    email: string; created_at: string; plan: string | null;
}
interface RecentSubscription {
    id: number; uuid: string; school: string; plan: string;
    status: string; status_label: string; status_variant: string;
    amount: number; currency: string; ends_at: string | null; created_at: string;
}

const props = defineProps<{
    stats: Stats;
    recentSchools: RecentSchool[];
    recentSubscriptions: RecentSubscription[];
}>();

// ── Helpers ──────────────────────────────────────────────────────────────────
const formatCurrency = (amount: number, currency = 'NGN') =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency, maximumFractionDigits: 0 }).format(amount);

const formatDate = (iso: string | null) =>
    iso ? new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(iso)) : '—';

const getSchoolInitials = (name: string) =>
    name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2);

const statusVariantMap: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    active: 'default', trial: 'secondary', grace: 'outline',
    cancelled: 'destructive', expired: 'destructive', pending: 'outline',
};
const badgeVariant = (status: string) => statusVariantMap[status] ?? 'outline';

const hasAlerts = computed(() =>
    props.stats.invoices.overdue > 0 ||
    props.stats.developerApps.pending > 0 ||
    props.stats.subscriptions.expiring > 0
);
</script>

<template>
    <Head title="Staff Dashboard" />

    <StaffLayout title="Dashboard" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">

            <!-- ── Hero ─────────────────────────────────────────────────── -->
            <div class="relative overflow-hidden rounded-2xl border bg-card px-8 py-8">
                <div class="pointer-events-none absolute inset-0 bg-linear-to-br from-primary/5 via-transparent to-transparent" />
                <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-primary/5" />
                <div class="pointer-events-none absolute -bottom-10 -left-10 h-40 w-40 rounded-full bg-primary/3" />

                <div class="relative flex flex-wrap items-center justify-between gap-6">
                    <div class="flex items-center gap-5">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-lg font-bold text-primary ring-2 ring-primary/10">
                            {{ user?.name ? getInitials(user.name) : 'SA' }}
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Staff Portal</p>
                            <h1 class="mt-0.5 text-2xl font-bold tracking-tight">
                                Welcome back, {{ user?.name?.split(' ')[0] ?? 'Staff' }}
                            </h1>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Platform overview &mdash; {{ stats.schools.active }} active school{{ stats.schools.active !== 1 ? 's' : '' }},
                                {{ stats.subscriptions.active }} active subscription{{ stats.subscriptions.active !== 1 ? 's' : '' }}.
                            </p>
                        </div>
                    </div>

                    <!-- Revenue pill -->
                    <div class="hidden shrink-0 sm:block">
                        <div class="flex flex-col items-center rounded-2xl border bg-background/70 px-6 py-4 text-center shadow-sm backdrop-blur-sm">
                            <TrendingUp class="mb-1.5 h-5 w-5 text-primary/60" />
                            <p class="text-2xl font-bold tabular-nums leading-none">
                                {{ formatCurrency(stats.invoices.revenueMonth) }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">Revenue this month</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Alert banners ─────────────────────────────────────────── -->
            <div v-if="hasAlerts" class="flex flex-col gap-3">
                <Alert v-if="stats.invoices.overdue > 0" variant="destructive">
                    <AlertTriangle class="h-4 w-4" />
                    <AlertTitle>Overdue Invoices</AlertTitle>
                    <AlertDescription class="flex items-center justify-between">
                        {{ stats.invoices.overdue }} overdue invoice{{ stats.invoices.overdue !== 1 ? 's' : '' }} require attention.
                        <Link :href="invoicesRoute.index.url()" class="flex items-center gap-1 font-medium underline-offset-4 hover:underline">
                            View invoices <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </AlertDescription>
                </Alert>

                <Alert v-if="stats.developerApps.pending > 0">
                    <ShieldCheck class="h-4 w-4" />
                    <AlertTitle>Developer Access Requests</AlertTitle>
                    <AlertDescription class="flex items-center justify-between">
                        {{ stats.developerApps.pending }} developer access request{{ stats.developerApps.pending !== 1 ? 's' : '' }} pending review.
                        <Link :href="devAppsRoute.index.url()" class="flex items-center gap-1 font-medium underline-offset-4 hover:underline">
                            Review requests <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </AlertDescription>
                </Alert>

                <Alert v-if="stats.subscriptions.expiring > 0">
                    <AlertTriangle class="h-4 w-4" />
                    <AlertTitle>Expiring Subscriptions</AlertTitle>
                    <AlertDescription class="flex items-center justify-between">
                        {{ stats.subscriptions.expiring }} subscription{{ stats.subscriptions.expiring !== 1 ? 's' : '' }} expiring within 30 days.
                        <Link :href="subscriptionsRoute.index.url()" class="flex items-center gap-1 font-medium underline-offset-4 hover:underline">
                            View subscriptions <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </AlertDescription>
                </Alert>
            </div>

            <!-- ── Stat cards ─────────────────────────────────────────────── -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">

                <!-- Schools -->
                <Link :href="schoolsRoute.index.url()" class="group">
                    <Card class="h-full transition-all hover:border-primary/40 hover:shadow-md hover:shadow-primary/5">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Schools</CardTitle>
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400">
                                <Building2 class="h-4 w-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <p class="text-3xl font-bold tabular-nums">{{ stats.schools.active }}</p>
                            <div class="mt-2 flex items-center gap-2 text-xs text-muted-foreground">
                                <span>{{ stats.schools.total }} total</span>
                                <span v-if="stats.schools.newThisMonth > 0" class="flex items-center gap-1 font-medium text-green-600 dark:text-green-400">
                                    <CheckCircle2 class="h-3 w-3" />
                                    +{{ stats.schools.newThisMonth }} this month
                                </span>
                            </div>
                        </CardContent>
                    </Card>
                </Link>

                <!-- Users -->
                <Link :href="usersRoute.index.url()" class="group">
                    <Card class="h-full transition-all hover:border-primary/40 hover:shadow-md hover:shadow-primary/5">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Platform Users</CardTitle>
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-100 text-purple-600 dark:bg-purple-950/40 dark:text-purple-400">
                                <Users class="h-4 w-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <p class="text-3xl font-bold tabular-nums">{{ stats.users.total }}</p>
                            <p class="mt-2 text-xs text-muted-foreground">Registered accounts</p>
                        </CardContent>
                    </Card>
                </Link>

                <!-- Subscriptions -->
                <Link :href="subscriptionsRoute.index.url()" class="group">
                    <Card class="h-full transition-all hover:border-primary/40 hover:shadow-md hover:shadow-primary/5">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Active Subscriptions</CardTitle>
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-green-100 text-green-600 dark:bg-green-950/40 dark:text-green-400">
                                <CreditCard class="h-4 w-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <p class="text-3xl font-bold tabular-nums">{{ stats.subscriptions.active }}</p>
                            <p class="mt-2 text-xs text-muted-foreground">
                                <span v-if="stats.subscriptions.expiring > 0" class="font-medium text-orange-600 dark:text-orange-400">
                                    {{ stats.subscriptions.expiring }} expiring soon
                                </span>
                                <span v-else>All in good standing</span>
                            </p>
                        </CardContent>
                    </Card>
                </Link>

                <!-- Invoices / Revenue -->
                <Link :href="invoicesRoute.index.url()" class="group">
                    <Card class="h-full transition-all hover:border-primary/40 hover:shadow-md hover:shadow-primary/5">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Total Revenue</CardTitle>
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400">
                                <Receipt class="h-4 w-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <p class="text-3xl font-bold tabular-nums">{{ formatCurrency(stats.invoices.revenueTotal) }}</p>
                            <p class="mt-2 text-xs text-muted-foreground">
                                <span v-if="stats.invoices.pending > 0" class="font-medium text-amber-600 dark:text-amber-400">
                                    {{ stats.invoices.pending }} pending invoice{{ stats.invoices.pending !== 1 ? 's' : '' }}
                                </span>
                                <span v-else>No pending invoices</span>
                            </p>
                        </CardContent>
                    </Card>
                </Link>
            </div>

            <!-- ── Recent activity ───────────────────────────────────────── -->
            <div class="grid gap-4 lg:grid-cols-2">

                <!-- Recent Schools -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <CardTitle class="flex items-center gap-2 text-base">
                                <Building2 class="h-4 w-4 text-muted-foreground" />
                                Recent Schools
                            </CardTitle>
                            <Link :href="schoolsRoute.index.url()" class="flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground transition-colors">
                                View all <ArrowRight class="h-3 w-3" />
                            </Link>
                        </div>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-if="recentSchools.length === 0" class="px-6 py-8 text-center text-sm text-muted-foreground">
                            No schools yet.
                        </div>
                        <ul v-else class="divide-y">
                            <li v-for="school in recentSchools" :key="school.id">
                                <Link :href="schoolsRoute.show.url(school.id)" class="flex items-center gap-3 px-6 py-3 hover:bg-muted/40 transition-colors">
                                    <div class="shrink-0">
                                        <img v-if="school.logo" :src="school.logo" :alt="school.name" class="h-9 w-9 rounded-lg object-cover border" />
                                        <div v-else class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-xs font-bold text-primary">
                                            {{ getSchoolInitials(school.name) }}
                                        </div>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium">{{ school.name }}</p>
                                        <p class="truncate text-xs text-muted-foreground">{{ school.email }}</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p v-if="school.plan" class="text-xs font-medium text-foreground">{{ school.plan }}</p>
                                        <p class="text-xs text-muted-foreground">{{ formatDate(school.created_at) }}</p>
                                    </div>
                                </Link>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- Recent Subscriptions -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <CardTitle class="flex items-center gap-2 text-base">
                                <CreditCard class="h-4 w-4 text-muted-foreground" />
                                Recent Subscriptions
                            </CardTitle>
                            <Link :href="subscriptionsRoute.index.url()" class="flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground transition-colors">
                                View all <ArrowRight class="h-3 w-3" />
                            </Link>
                        </div>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-if="recentSubscriptions.length === 0" class="px-6 py-8 text-center text-sm text-muted-foreground">
                            No subscriptions yet.
                        </div>
                        <ul v-else class="divide-y">
                            <li v-for="sub in recentSubscriptions" :key="sub.id">
                                <Link :href="subscriptionsRoute.show.url(sub.id)" class="flex items-center gap-3 px-6 py-3 hover:bg-muted/40 transition-colors">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium">{{ sub.school }}</p>
                                        <p class="truncate text-xs text-muted-foreground">{{ sub.plan }}</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <Badge :variant="badgeVariant(sub.status)" class="mb-1 capitalize text-[10px]">
                                            {{ sub.status_label }}
                                        </Badge>
                                        <p class="text-xs text-muted-foreground">{{ formatCurrency(sub.amount, sub.currency) }}</p>
                                    </div>
                                </Link>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </div>
    </StaffLayout>
</template>

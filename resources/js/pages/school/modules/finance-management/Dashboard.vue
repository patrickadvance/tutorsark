<template>
    <SchoolLayout container title="Finance Dashboard" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">

            <!-- Header + Filters -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Finance Overview</h2>
                    <p class="text-sm text-muted-foreground">
                        <span v-if="activeTerm">Active term: <strong>{{ activeTerm.name }}</strong>. Monitor collections, refunds, and balances.</span>
                        <span v-else>No active term</span>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <Select
                        :model-value="filters.session"
                        @update:model-value="(v) => applyFilter({ session: String(v ?? 'all'), term: 'all' })"
                    >
                        <SelectTrigger class="w-full sm:w-36">
                            <SelectValue placeholder="All Sessions" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Sessions</SelectItem>
                            <SelectItem v-for="s in sessions" :key="s.id" :value="String(s.id)">{{ s.name }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <Select
                        :model-value="filters.term"
                        @update:model-value="(v) => applyFilter({ term: String(v ?? 'all') })"
                    >
                        <SelectTrigger class="w-full sm:w-36">
                            <SelectValue placeholder="All Terms" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Terms</SelectItem>
                            <SelectItem v-for="t in filteredTerms" :key="t.id" :value="String(t.id)">{{ t.name }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <Select
                        :model-value="filters.type"
                        @update:model-value="(v) => applyFilter({ type: String(v ?? 'all') })"
                    >
                        <SelectTrigger class="w-full sm:w-40">
                            <SelectValue placeholder="All Types" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Types</SelectItem>
                            <SelectItem v-for="t in invoiceTypes" :key="t.value" :value="t.value">{{ t.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <!-- Top KPI Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <Card>
                    <CardContent class="p-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Expected</p>
                            <Target class="h-4 w-4 text-muted-foreground" />
                        </div>
                        <p class="mt-2 font-mono text-xl sm:text-2xl font-bold tabular-nums">{{ formatAmount(collectionStats.total_expected) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Total fees charged</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Collected</p>
                            <TrendingUp class="h-4 w-4 text-green-600" />
                        </div>
                        <p class="mt-2 font-mono text-xl sm:text-2xl font-bold tabular-nums text-green-600">{{ formatAmount(collectionStats.total_collected) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ collectionStats.collection_rate }}% collection rate</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Outstanding</p>
                            <AlertCircle class="h-4 w-4 text-destructive" />
                        </div>
                        <p class="mt-2 font-mono text-xl sm:text-2xl font-bold tabular-nums text-destructive">{{ formatAmount(outstanding) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Balance remaining</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Overpaid</p>
                            <TrendingDown class="h-4 w-4 text-purple-600" />
                        </div>
                        <p class="mt-2 font-mono text-xl sm:text-2xl font-bold tabular-nums text-purple-600">{{ formatAmount(collectionStats.total_overpaid) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Gross excess payments</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Refunded</p>
                            <RotateCcw class="h-4 w-4 text-blue-600" />
                        </div>
                        <p class="mt-2 font-mono text-xl sm:text-2xl font-bold tabular-nums text-blue-600">{{ formatAmount(collectionStats.total_refunded) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Approved &amp; processed</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Left to Refund</p>
                            <Wallet class="h-4 w-4 text-amber-600" />
                        </div>
                        <p class="mt-2 font-mono text-xl sm:text-2xl font-bold tabular-nums text-amber-600">{{ formatAmount(collectionStats.total_refund_balance) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Still owed back</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Collection Progress Bar -->
            <Card>
                <CardContent class="p-4 space-y-2">
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-semibold">Collection Progress</span>
                        <span class="font-mono font-bold" :class="collectionStats.collection_rate >= 80 ? 'text-green-600' : collectionStats.collection_rate >= 50 ? 'text-amber-600' : 'text-destructive'">
                            {{ collectionStats.collection_rate }}%
                        </span>
                    </div>
                    <div class="h-3 w-full overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="collectionStats.collection_rate >= 80 ? 'bg-green-500' : collectionStats.collection_rate >= 50 ? 'bg-amber-500' : 'bg-destructive'"
                            :style="{ width: `${Math.min(collectionStats.collection_rate, 100)}%` }"
                        />
                    </div>
                    <div class="flex justify-between text-xs text-muted-foreground">
                        <span>{{ formatAmount(collectionStats.total_collected) }} collected</span>
                        <span>{{ formatAmount(collectionStats.total_expected) }} expected</span>
                    </div>
                </CardContent>
            </Card>

            <!-- Invoice Status + Refund Status -->
            <div class="grid gap-4 lg:grid-cols-2">

                <!-- Invoice Status Breakdown -->
                <Card>
                    <CardHeader class="border-b pb-3">
                        <CardTitle class="text-base">Invoice Status</CardTitle>
                        <CardDescription>{{ invoiceStats.total }} invoices total</CardDescription>
                    </CardHeader>
                    <CardContent class="p-4">
                        <div v-if="invoiceStats.total === 0" class="py-8 text-center text-sm text-muted-foreground">
                            No invoices in the selected period.
                        </div>
                        <div v-else class="relative h-52">
                            <canvas ref="invoiceChartRef" />
                        </div>
                    </CardContent>
                </Card>

                <!-- Refund Status Breakdown -->
                <Card>
                    <CardHeader class="border-b pb-3">
                        <CardTitle class="text-base">Refund Status</CardTitle>
                        <CardDescription>{{ totalRefundCount }} refund requests</CardDescription>
                    </CardHeader>
                    <CardContent class="p-4 space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div v-for="stat in refundStatusCards" :key="stat.label" class="rounded-lg border p-3 text-center">
                                <p class="text-2xl font-bold tabular-nums" :class="stat.color">{{ stat.count }}</p>
                                <p class="mt-0.5 text-xs font-medium" :class="stat.color">{{ stat.label }}</p>
                            </div>
                        </div>
                        <div v-if="refundStats.pending > 0" class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm dark:border-amber-800 dark:bg-amber-950">
                            <AlertCircle class="h-4 w-4 shrink-0 text-amber-600" />
                            <span class="text-amber-700 dark:text-amber-400">
                                <strong>{{ refundStats.pending }}</strong> refund{{ refundStats.pending === 1 ? '' : 's' }} awaiting review
                            </span>
                            <Link :href="invoicesRoute.url()" class="ml-auto text-xs underline text-amber-700 dark:text-amber-400">
                                View
                            </Link>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Payment Methods + Daily Collections -->
            <div class="grid gap-4 lg:grid-cols-5">

                <!-- Payment Methods -->
                <Card class="lg:col-span-2">
                    <CardHeader class="border-b pb-3">
                        <CardTitle class="text-base">Collections by Method</CardTitle>
                        <CardDescription>Distribution by channel</CardDescription>
                    </CardHeader>
                    <CardContent class="p-4">
                        <div v-if="paymentsByMethod.length === 0" class="py-8 text-center text-sm text-muted-foreground">No collections recorded.</div>
                        <div v-else class="relative h-44">
                            <canvas ref="methodChartRef" />
                        </div>
                    </CardContent>
                </Card>

                <!-- Daily Collections sparkline -->
                <Card class="lg:col-span-3">
                    <CardHeader class="border-b pb-3">
                        <CardTitle class="text-base">Daily Collections</CardTitle>
                        <CardDescription>Last 30 days</CardDescription>
                    </CardHeader>
                    <CardContent class="p-4">
                        <div v-if="dailyCollections.length === 0" class="py-8 text-center text-sm text-muted-foreground">No collection data.</div>
                        <div v-else>
                            <div class="relative h-36">
                                <canvas ref="dailyChartRef" />
                            </div>
                            <div class="mt-2 flex items-center justify-between border-t pt-2 text-sm">
                                <span class="text-muted-foreground">30-day total</span>
                                <span class="font-mono font-bold text-green-600">{{ formatAmount(dailyTotal) }}</span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Pending Refunds + Outstanding Students -->
            <div class="grid gap-4 lg:grid-cols-2">

                <!-- Pending Refunds -->
                <Card>
                    <CardHeader class="border-b pb-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <CardTitle class="text-base">Pending Refunds</CardTitle>
                                <CardDescription>Awaiting approval</CardDescription>
                            </div>
                            <Badge v-if="pendingRefunds.length > 0" variant="destructive" class="text-xs">
                                {{ pendingRefunds.length }}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-if="pendingRefunds.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                            No pending refunds.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Student</TableHead>
                                        <TableHead class="hidden sm:table-cell">Type</TableHead>
                                        <TableHead class="hidden sm:table-cell">Reason</TableHead>
                                        <TableHead class="text-right">Amount</TableHead>
                                        <TableHead class="hidden sm:table-cell">Date</TableHead>
                                        <TableHead></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="r in pendingRefunds" :key="r.uuid">
                                        <TableCell class="text-sm font-medium">{{ r.student }}</TableCell>
                                        <TableCell class="hidden sm:table-cell text-xs text-muted-foreground">{{ r.invoice_type }}</TableCell>
                                        <TableCell class="hidden sm:table-cell max-w-[140px] truncate text-xs text-muted-foreground" :title="r.reason">{{ r.reason }}</TableCell>
                                        <TableCell class="text-right font-mono text-sm font-semibold text-amber-600">{{ formatAmount(r.amount) }}</TableCell>
                                        <TableCell class="hidden sm:table-cell text-xs text-muted-foreground whitespace-nowrap">{{ r.created_at }}</TableCell>
                                        <TableCell>
                                            <Link v-if="r.invoice_uuid" :href="invoiceShowRoute.url({ invoice: r.invoice_uuid })">
                                                <Button size="sm" variant="outline" class="h-6 px-2 text-xs">Review</Button>
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>

                <!-- Outstanding Balances -->
                <Card>
                    <CardHeader class="border-b pb-3">
                        <CardTitle class="text-base">Top Outstanding Balances</CardTitle>
                        <CardDescription>Pending invoices with highest debt</CardDescription>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-if="outstandingStudents.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                            No outstanding balances.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Student</TableHead>
                                        <TableHead class="hidden sm:table-cell">Type</TableHead>
                                        <TableHead class="hidden sm:table-cell text-right">Charged</TableHead>
                                        <TableHead class="text-right">Balance</TableHead>
                                        <TableHead></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="s in outstandingStudents" :key="s.invoice_uuid">
                                        <TableCell class="text-sm font-medium">{{ s.student }}</TableCell>
                                        <TableCell class="hidden sm:table-cell text-xs text-muted-foreground">{{ s.invoice_type }}</TableCell>
                                        <TableCell class="hidden sm:table-cell text-right font-mono text-xs">{{ formatAmount(s.charged) }}</TableCell>
                                        <TableCell class="text-right font-mono text-sm font-bold text-destructive">{{ formatAmount(s.balance) }}</TableCell>
                                        <TableCell>
                                            <Link :href="invoiceShowRoute.url({ invoice: s.invoice_uuid })">
                                                <Button size="sm" variant="outline" class="h-6 px-2 text-xs">View</Button>
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Recent Payments -->
            <Card>
                <CardHeader class="border-b pb-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle class="text-base">Recent Transactions</CardTitle>
                            <CardDescription>Latest 10 finance transactions</CardDescription>
                        </div>
                        <Link :href="invoicesRoute.url()">
                            <Button size="sm" variant="outline" class="h-7 text-xs">All Invoices</Button>
                        </Link>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div v-if="recentPayments.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                        No payments recorded yet.
                    </div>
                    <div v-else class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Student</TableHead>
                                    <TableHead class="hidden sm:table-cell">Type</TableHead>
                                    <TableHead class="hidden sm:table-cell">Method</TableHead>
                                    <TableHead class="hidden md:table-cell">Receipt</TableHead>
                                    <TableHead class="hidden sm:table-cell">Date</TableHead>
                                    <TableHead class="text-right">Amount</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="p in recentPayments" :key="p.uuid">
                                    <TableCell class="text-sm font-medium">{{ p.student }}</TableCell>
                                    <TableCell class="hidden sm:table-cell text-xs text-muted-foreground">{{ p.invoice_type }}</TableCell>
                                    <TableCell class="hidden sm:table-cell">
                                        <Badge variant="secondary" class="text-xs capitalize">{{ p.method }}</Badge>
                                    </TableCell>
                                    <TableCell class="hidden md:table-cell font-mono text-xs text-muted-foreground">{{ p.receipt_number }}</TableCell>
                                    <TableCell class="hidden sm:table-cell text-xs text-muted-foreground whitespace-nowrap">{{ p.date }}</TableCell>
                                    <TableCell class="text-right font-mono text-sm font-semibold text-green-600">{{ formatAmount(p.amount) }}</TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as invoicesRoute, show as invoiceShowRoute } from '@/routes/school/finance-management/invoices';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { AlertCircle, Wallet, RotateCcw, Target, TrendingDown, TrendingUp } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, Tooltip);

// ── Types ─────────────────────────────────────────────────────────────────────

interface Props {
    filters: { term: string; session: string; type: string };
    sessions: { id: number; name: string }[];
    terms: { id: number; name: string; academic_session_id: number }[];
    activeTerm: { id: number; name: string } | null;
    invoiceTypes: { value: string; label: string }[];

    invoiceStats: {
        total: number;
        paid: number;
        partial: number;
        pending: number;
        cancelled: number;
        by_type: { label: string; count: number }[];
    };
    collectionStats: {
        total_expected: number;
        total_collected: number;
        collection_rate: number;
        total_refunded: number;       // approved + processed
        total_overpaid: number;       // gross excess payments
        total_refund_balance: number; // overpaid − refunded = still left to refund
    };
    paymentsByMethod: { method: string; total: number; count: number }[];
    dailyCollections: { date: string; total: number }[];
    recentPayments: {
        uuid: string;
        student: string | null;
        amount: number;
        method: string;
        date: string;
        receipt_number: string;
        invoice_type: string;
        status: string;
        status_label: string;
    }[];
    refundStats: { pending: number; approved: number; processed: number; rejected: number };
    pendingRefunds: {
        uuid: string;
        student: string | null;
        amount: number;
        reason: string;
        requested_by: string | null;
        created_at: string;
        invoice_uuid: string | null;
        invoice_type: string;
    }[];
    outstandingStudents: {
        invoice_uuid: string;
        invoice_type: string;
        student: string;
        charged: number;
        balance: number;
    }[];
}

const props = defineProps<Props>();

// ── Filters ───────────────────────────────────────────────────────────────────

const filteredTerms = computed(() => {
    if (props.filters.session === 'all') return props.terms;
    return props.terms.filter(t => String(t.academic_session_id) === props.filters.session);
});

const applyFilter = (patch: Record<string, string>) => {
    const current = { term: props.filters.term, session: props.filters.session, type: props.filters.type };
    router.get(
        '/finance-management/dashboard',
        { ...current, ...patch },
        { preserveState: false, replace: true },
    );
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatAmount = (v: number | string) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(v));

const outstanding = computed(() =>
    Math.max(0, props.collectionStats.total_expected - props.collectionStats.total_collected)
);

// ── Refund status cards ───────────────────────────────────────────────────────

const totalRefundCount = computed(() =>
    props.refundStats.pending + props.refundStats.approved + props.refundStats.processed + props.refundStats.rejected
);

const refundStatusCards = computed(() => [
    { label: 'Pending',   count: props.refundStats.pending,   color: 'text-amber-600'  },
    { label: 'Approved',  count: props.refundStats.approved,  color: 'text-primary'    },
    { label: 'Processed', count: props.refundStats.processed, color: 'text-green-600'  },
    { label: 'Rejected',  count: props.refundStats.rejected,  color: 'text-destructive'},
]);

// ── Daily collections chart ───────────────────────────────────────────────────

const dailyTotal = computed(() =>
    props.dailyCollections.reduce((s, d) => s + d.total, 0)
);

const maxDay = computed(() =>
    Math.max(...props.dailyCollections.map(d => d.total), 1)
);

const chartBars = computed(() => {
    // Fill in missing days for a full 30-day range
    const map = new Map(props.dailyCollections.map(d => [d.date, d.total]));
    const bars: { date: string; total: number; height: number }[] = [];
    for (let i = 29; i >= 0; i--) {
        const d = new Date();
        d.setDate(d.getDate() - i);
        const dateStr = d.toISOString().split('T')[0];
        const total = map.get(dateStr) ?? 0;
        bars.push({ date: dateStr, total, height: Math.round((total / maxDay.value) * 100) });
    }
    return bars;
});

// ── Chart.js setup ───────────────────────────────────────────────────────────

const invoiceChartRef = ref<HTMLCanvasElement | null>(null);
const dailyChartRef   = ref<HTMLCanvasElement | null>(null);
const methodChartRef  = ref<HTMLCanvasElement | null>(null);

let invoiceChart: Chart | null = null;
let dailyChart:   Chart | null = null;
let methodChart:  Chart | null = null;

const CHART_COLORS = ['#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#ec4899'];

onMounted(() => {
    // Invoice status doughnut
    if (invoiceChartRef.value && props.invoiceStats.total > 0) {
        invoiceChart = new Chart(invoiceChartRef.value, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Partial', 'Pending', 'Cancelled'],
                datasets: [{
                    data: [
                        props.invoiceStats.paid,
                        props.invoiceStats.partial,
                        props.invoiceStats.pending,
                        props.invoiceStats.cancelled,
                    ],
                    backgroundColor: ['#22c55e', '#f59e0b', '#9ca3af', '#ef4444'],
                    borderWidth: 0,
                }],
            },
            options: {
                cutout: '68%',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 12, font: { size: 11 } } },
                    tooltip: { callbacks: { label: (ctx) => ` ${ctx.label}: ${ctx.parsed}` } },
                },
            },
        });
    }

    // Daily collections bar chart
    if (dailyChartRef.value && props.dailyCollections.length > 0) {
        dailyChart = new Chart(dailyChartRef.value, {
            type: 'bar',
            data: {
                labels: chartBars.value.map(d => d.date.slice(5)),
                datasets: [{
                    data: chartBars.value.map(d => d.total),
                    backgroundColor: 'rgba(34, 197, 94, 0.7)',
                    hoverBackgroundColor: 'rgba(34, 197, 94, 1)',
                    borderRadius: 3,
                    borderSkipped: false,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 7, font: { size: 10 }, color: '#9ca3af' },
                        grid: { display: false },
                    },
                    y: {
                        ticks: {
                            font: { size: 10 },
                            color: '#9ca3af',
                            callback: (v) => {
                                const n = Number(v);
                                return n >= 1_000_000 ? `${(n / 1_000_000).toFixed(1)}M` : n >= 1000 ? `${(n / 1000).toFixed(0)}k` : String(n);
                            },
                        },
                        grid: { color: 'rgba(156, 163, 175, 0.15)' },
                    },
                },
            },
        });
    }

    // Payment methods doughnut
    if (methodChartRef.value && props.paymentsByMethod.length > 0) {
        const ngn = (v: number) => new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(v);
        methodChart = new Chart(methodChartRef.value, {
            type: 'doughnut',
            data: {
                labels: props.paymentsByMethod.map(m => `${m.method} (${m.count}×)`),
                datasets: [{
                    data: props.paymentsByMethod.map(m => m.total),
                    backgroundColor: CHART_COLORS.slice(0, props.paymentsByMethod.length),
                    borderWidth: 0,
                }],
            },
            options: {
                cutout: '60%',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 10, font: { size: 11 } } },
                    tooltip: { callbacks: { label: (ctx) => ` ${ctx.label}: ${ngn(ctx.parsed as number)}` } },
                },
            },
        });
    }
});

onUnmounted(() => {
    invoiceChart?.destroy();
    dailyChart?.destroy();
    methodChart?.destroy();
});

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Finance Management', href: '/finance-management/dashboard' },
    { title: 'Finance Overview', href: '#' },
];
</script>

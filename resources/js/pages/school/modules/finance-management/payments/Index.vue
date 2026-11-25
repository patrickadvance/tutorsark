<template>
    <SchoolLayout container title="Payments" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div>
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Payments</h2>
            <p class="text-muted-foreground">Review and manage all recorded payments</p>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search by student name..."
                class="w-full sm:max-w-xs"
                @input="onSearch"
            />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Input v-model="filters.from" type="date" class="w-auto" @change="applyFilters" />
            <Input v-model="filters.to" type="date" class="w-auto" @change="applyFilters" />
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Date</TableHead>
                            <TableHead>Student / Payer</TableHead>
                            <TableHead class="hidden md:table-cell">For</TableHead>
                            <TableHead class="hidden lg:table-cell">Channel</TableHead>
                            <TableHead class="hidden xl:table-cell">Reference</TableHead>
                            <TableHead class="text-right">Amount</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="payments.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">
                                No payments found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="p in payments.data" :key="p.uuid">
                            <TableCell class="text-sm whitespace-nowrap">{{ p.paid_at }}</TableCell>
                            <TableCell class="font-medium">{{ p.student?.name ?? '—' }}</TableCell>
                            <TableCell class="hidden md:table-cell">
                                <div class="flex flex-col gap-0.5">
                                    <Badge v-if="p.payable_type_label" :variant="(p.payable_type_badge as any)" class="w-fit text-xs">
                                        {{ p.payable_type_label }}
                                    </Badge>
                                    <span v-if="p.payable_reference" class="font-mono text-xs text-muted-foreground">{{ p.payable_reference }}</span>
                                    <span v-if="!p.payable_type_label" class="text-xs text-muted-foreground">—</span>
                                </div>
                            </TableCell>
                            <TableCell class="hidden lg:table-cell text-sm text-muted-foreground capitalize">
                                {{ p.channel_label }}
                            </TableCell>
                            <TableCell class="hidden xl:table-cell font-mono text-xs text-muted-foreground">
                                {{ p.reference_number ?? '—' }}
                            </TableCell>
                            <TableCell class="text-right font-mono text-sm font-semibold"
                                :class="p.status === 'confirmed' ? 'text-green-600' : 'text-muted-foreground'">
                                {{ formatAmount(p.amount) }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(p.badge_variant as any)" class="text-xs capitalize">
                                    {{ p.status_label }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Link :href="showRoute.url({ payment: p.uuid })">
                                    <Button variant="ghost" size="icon" class="h-8 w-8">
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
        <div v-if="payments.last_page > 1" class="flex justify-end gap-2">
            <button
                v-for="link in payments.links"
                :key="link.label"
                type="button"
                :disabled="!link.url"
                :class="[
                    'inline-flex h-9 items-center justify-center rounded-md border border-input bg-background px-3 text-sm shadow-sm transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50',
                    link.active ? 'font-bold' : 'font-normal',
                ]"
                @click="link.url && router.visit(link.url, { preserveScroll: true })"
                v-html="link.label"
            />
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as paymentsIndex, show as showRoute } from '@/routes/school/finance-management/payments';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface PaymentRow {
    uuid: string;
    amount: string;
    channel: string;
    channel_label: string;
    paid_at: string;
    receipt_number: string | null;
    reference_number: string | null;
    notes: string | null;
    status: string;
    status_label: string;
    badge_variant: string;
    student: { name: string } | null;
    payable_type: string | null;
    payable_type_label: string | null;
    payable_type_badge: string | null;
    payable_reference: string | null;
    recorded_by: string | null;
}

interface PaginatedPayments {
    data: PaymentRow[];
    links: { url: string | null; label: string; active: boolean }[];
    last_page: number;
}

interface Props {
    payments: PaginatedPayments;
    filters: { search?: string; status?: string; from?: string; to?: string };
    statuses: { value: string; label: string }[];
}

const props = defineProps<Props>();

const filters = ref({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    from:   props.filters.from ?? '',
    to:     props.filters.to ?? '',
});

let searchTimer: ReturnType<typeof setTimeout> | null = null;

const onSearch = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 350);
};

const applyFilters = () => {
    const query: Record<string, string> = {};
    if (filters.value.search) query.search = filters.value.search;
    if (filters.value.status && filters.value.status !== 'all') query.status = filters.value.status;
    if (filters.value.from) query.from = filters.value.from;
    if (filters.value.to) query.to = filters.value.to;
    router.get(paymentsIndex.url(), query, { preserveState: true, replace: true });
};

const formatAmount = (v: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(v));

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Finance Management', href: '/finance-management/fee-types' },
    { title: 'Payments', href: '#' },
]);
</script>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { CreditCard, History } from 'lucide-vue-next';

interface InvoiceRow {
    id: number;
    invoice_number: string;
    status: string;
    status_label: string;
    status_color: 'green' | 'blue' | 'orange' | 'gray' | 'red' | 'yellow';
    charge_type: string;
    total: number;
    currency: string;
    due_date: string | null;
    paid_at: string | null;
    created_at: string | null;
    subscription: {
        id: number;
        plan: {
            name: string;
            slug: string;
        } | null;
    } | null;
}

defineProps<{
    school: { id: number; name: string };
    invoices: {
        data: InvoiceRow[];
        current_page: number;
        last_page: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    statusOptions: Array<{ value: string; label: string }>;
    permissions: { canView: boolean; canManage: boolean };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Subscription', href: '/subscription-management/subscriptions' },
    { title: 'Invoices', href: '/subscription-management/invoices' },
];

function statusVariant(color: InvoiceRow['status_color']): 'default' | 'secondary' | 'destructive' | 'outline' {
    const variants: Record<InvoiceRow['status_color'], 'default' | 'secondary' | 'destructive' | 'outline'> = {
        yellow: 'secondary',
        green: 'default',
        blue: 'secondary',
        orange: 'outline',
        gray: 'outline',
        red: 'destructive',
    };

    return variants[color] ?? 'outline';
}

function money(amount: number, currency = 'NGN'): string {
    return new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(amount);
}

function date(iso: string | null): string {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}
</script>

<template>
    <Head title="Subscription Invoices" />

    <SchoolLayout :breadcrumbs="breadcrumbs" title="Subscription Invoices">
        <div class="space-y-6">
            <section class="overflow-hidden rounded-3xl border bg-linear-to-br from-amber-50 via-background to-background p-6 shadow-sm dark:from-amber-950/20 lg:p-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-2">
                        <Badge variant="secondary" class="w-fit">Invoices</Badge>
                        <h1 class="text-3xl font-bold tracking-tight">Subscription Billing History</h1>
                        <p class="max-w-2xl text-sm text-muted-foreground sm:text-base">
                            Review all subscription invoices, payment states, and due dates for {{ school.name }}.
                        </p>
                    </div>
                    <Link href="/subscription-management/subscriptions" class="w-full sm:w-auto">
                        <Button variant="outline" class="w-full sm:w-auto">
                            <History class="mr-2 h-4 w-4" />
                            Back to Subscriptions
                        </Button>
                    </Link>
                </div>
            </section>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <CreditCard class="h-5 w-5 text-amber-600" />
                        Invoice Records
                    </CardTitle>
                    <CardDescription>
                        A complete history of generated subscription invoices.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto rounded-xl border">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Invoice #</th>
                                    <th class="px-4 py-3 font-semibold">Plan</th>
                                    <th class="px-4 py-3 font-semibold">Type</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Total</th>
                                    <th class="px-4 py-3 font-semibold">Due Date</th>
                                    <th class="px-4 py-3 font-semibold">Paid At</th>
                                    <th class="px-4 py-3 font-semibold">Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="invoice in invoices.data" :key="invoice.id" class="border-t">
                                    <td class="px-4 py-3 font-medium">{{ invoice.invoice_number }}</td>
                                    <td class="px-4 py-3">{{ invoice.subscription?.plan?.name ?? '—' }}</td>
                                    <td class="px-4 py-3 capitalize">{{ invoice.charge_type.replace('_', ' ') }}</td>
                                    <td class="px-4 py-3">
                                        <Badge :variant="statusVariant(invoice.status_color)">
                                            {{ invoice.status_label }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3">{{ money(invoice.total, invoice.currency) }}</td>
                                    <td class="px-4 py-3">{{ date(invoice.due_date) }}</td>
                                    <td class="px-4 py-3">{{ date(invoice.paid_at) }}</td>
                                    <td class="px-4 py-3">{{ date(invoice.created_at) }}</td>
                                </tr>
                                <tr v-if="invoices.data.length === 0">
                                    <td colspan="8" class="px-4 py-10 text-center text-muted-foreground">
                                        No invoices found for this school yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div v-if="invoices.last_page > 1" class="mt-4 flex justify-center gap-1">
                        <template v-for="link in invoices.links" :key="link.label">
                            <Button v-if="link.url" :variant="link.active ? 'default' : 'outline'" size="sm" as-child>
                                <Link :href="link.url"><span v-html="link.label" /></Link>
                            </Button>
                            <Button v-else size="sm" variant="outline" disabled><span v-html="link.label" /></Button>
                        </template>
                    </div>
                </CardContent>
            </Card>
        </div>
    </SchoolLayout>
</template>

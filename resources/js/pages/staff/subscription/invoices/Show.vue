<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import * as invoicesRoute from '@/routes/staff/staff/invoices';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Separator } from '@/components/ui/separator';
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import { ArrowLeft } from 'lucide-vue-next';

interface Invoice {
    id: number;
    uuid: string;
    invoice_number: string;
    school: { id: number; name: string };
    subscription: { id: number; uuid: string; plan: string };
    status: string;
    status_label: string;
    status_color: string;
    charge_type: string;
    charge_type_label: string;
    academic_session_uuid: string | null;
    class_arms: number | null;
    subtotal: number;
    discount: number;
    total: number;
    currency: string;
    due_date: string | null;
    paid_at: string | null;
    payment_method: string | null;
    payment_reference: string | null;
    notes: string | null;
    recorded_by: string | null;
    created_at: string;
}

const props = defineProps<{ invoice: Invoice }>();

const form = useForm({
    status:             props.invoice.status,
    subtotal:           props.invoice.subtotal,
    discount:           props.invoice.discount,
    due_date:           props.invoice.due_date ? new Date(props.invoice.due_date).toISOString().split('T')[0] : '',
    paid_at:            props.invoice.paid_at  ? new Date(props.invoice.paid_at).toISOString().split('T')[0]  : '',
    payment_method:     props.invoice.payment_method    ?? '',
    payment_reference:  props.invoice.payment_reference ?? '',
    notes:              props.invoice.notes              ?? '',
});

function submit() {
    form.patch(invoicesRoute.update.url({ invoice: props.invoice.id }));
}

const statuses = [
    { value: 'pending',   label: 'Pending' },
    { value: 'paid',      label: 'Paid' },
    { value: 'overdue',   label: 'Overdue' },
    { value: 'cancelled', label: 'Cancelled' },
];

function statusVariant(color: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    const map: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        green: 'default', yellow: 'secondary', red: 'destructive', gray: 'outline',
    };
    return map[color] ?? 'secondary';
}

function formatDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function formatAmount(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}
</script>

<template>
    <StaffLayout :title="`Invoice ${invoice.invoice_number}`">
        <Head :title="`Invoice ${invoice.invoice_number}`" />

        <div class="space-y-6">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" as-child>
                    <Link :href="invoicesRoute.index.url()"><ArrowLeft class="h-4 w-4" /></Link>
                </Button>
                <div class="flex-1">
                    <div class="flex items-center gap-3">
                        <h1 class="font-mono text-2xl font-bold tracking-tight">{{ invoice.invoice_number }}</h1>
                        <Badge :variant="statusVariant(invoice.status_color)">{{ invoice.status_label }}</Badge>
                    </div>
                    <p class="text-sm text-muted-foreground">{{ invoice.school.name }} · {{ invoice.subscription.plan }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Summary -->
                <Card class="lg:col-span-1">
                    <CardHeader><CardTitle class="text-base">Summary</CardTitle></CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">School</span>
                            <span class="font-medium">{{ invoice.school.name }}</span>
                        </div>
                        <Separator />
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Plan</span>
                            <span>{{ invoice.subscription.plan }}</span>
                        </div>
                        <Separator />
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Charge Type</span>
                            <span class="font-medium">{{ invoice.charge_type_label }}</span>
                        </div>
                        <template v-if="invoice.class_arms">
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Class Arms</span>
                                <span>{{ invoice.class_arms }}</span>
                            </div>
                        </template>
                        <Separator />
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Subtotal</span>
                            <span class="font-mono">{{ formatAmount(invoice.subtotal, invoice.currency) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Discount</span>
                            <span class="font-mono text-muted-foreground">
                                {{ invoice.discount > 0 ? `- ${formatAmount(invoice.discount, invoice.currency)}` : '—' }}
                            </span>
                        </div>
                        <Separator />
                        <div class="flex justify-between font-semibold">
                            <span>Total</span>
                            <span class="font-mono">{{ formatAmount(invoice.total, invoice.currency) }}</span>
                        </div>
                        <Separator />
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Due</span>
                            <span>{{ formatDate(invoice.due_date) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Paid</span>
                            <span>{{ formatDate(invoice.paid_at) }}</span>
                        </div>
                        <template v-if="invoice.recorded_by">
                            <Separator />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Recorded by</span>
                                <span>{{ invoice.recorded_by }}</span>
                            </div>
                        </template>
                    </CardContent>
                </Card>

                <!-- Edit form -->
                <Card class="lg:col-span-2">
                    <CardHeader><CardTitle class="text-base">Update Invoice</CardTitle></CardHeader>
                    <CardContent>
                        <form @submit.prevent="submit" class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>Status</Label>
                                    <Select v-model="form.status">
                                        <SelectTrigger><SelectValue /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                                                {{ s.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div class="space-y-2">
                                    <Label>Payment Method</Label>
                                    <Input v-model="form.payment_method" placeholder="Bank Transfer, Card…" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>Subtotal</Label>
                                    <Input v-model.number="form.subtotal" type="number" min="0" step="0.01" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Discount</Label>
                                    <Input v-model.number="form.discount" type="number" min="0" step="0.01" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>Due Date</Label>
                                    <Input v-model="form.due_date" type="date" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Paid At</Label>
                                    <Input v-model="form.paid_at" type="date" />
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label>Payment Reference</Label>
                                <Input v-model="form.payment_reference" placeholder="Transaction reference…" />
                            </div>

                            <div class="space-y-2">
                                <Label>Notes</Label>
                                <Textarea v-model="form.notes" rows="3" />
                            </div>

                            <div class="flex justify-end">
                                <Button type="submit" :disabled="form.processing">
                                    {{ form.processing ? 'Saving…' : 'Save Changes' }}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </StaffLayout>
</template>

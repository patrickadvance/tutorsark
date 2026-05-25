<template>
    <PublicLayout title="Submit Payment">
        <div class="mx-auto max-w-xl">
        <!-- Header -->
        <div class="mb-6 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10">
                <Banknote class="h-7 w-7 text-primary" />
            </div>
            <h1 class="text-2xl font-bold tracking-tight">Complete Your Payment</h1>
            <p class="mt-2 text-sm text-muted-foreground">
                Submit your payment reference so the admissions team can verify and process your application.
            </p>
        </div>

        <!-- Application summary -->
        <div class="mb-6 rounded-xl border bg-card p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Applicant</p>
            <p class="mt-1 text-base font-bold">{{ application.first_name }} {{ application.last_name }}</p>
            <p class="mt-0.5 font-mono text-sm text-muted-foreground">Ref: {{ application.reference_code }}</p>

            <template v-if="schedule">
                <div class="my-4 border-t" />
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Schedule</p>
                <p class="mt-1 text-sm font-medium">{{ schedule.name }}</p>
                <p v-if="schedule.application_fee" class="mt-1 text-sm">
                    Amount due:
                    <strong class="text-foreground">{{ formatAmount(schedule.application_fee) }}</strong>
                </p>
            </template>
        </div>

        <!-- Bank account details -->
        <div v-if="schedule?.bank_account" class="mb-6 rounded-xl border border-blue-200 bg-blue-50/60 p-5 dark:border-blue-800 dark:bg-blue-950/20">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700 dark:text-blue-300">Pay into this account</p>
            <div class="mt-3 space-y-1.5">
                <div class="flex justify-between text-sm">
                    <span class="text-muted-foreground">Bank</span>
                    <span class="font-semibold">{{ schedule.bank_account.bank_name }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-muted-foreground">Account Name</span>
                    <span class="font-semibold">{{ schedule.bank_account.account_name }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-muted-foreground">Account Number</span>
                    <span class="font-mono font-bold tracking-wider">{{ schedule.bank_account.account_number }}</span>
                </div>
            </div>
        </div>

        <!-- Payment instructions -->
        <div v-if="schedule?.fee_payment_instructions" class="mb-6 rounded-xl border border-amber-200 bg-amber-50/60 p-5 dark:border-amber-800 dark:bg-amber-950/20">
            <div class="flex items-start gap-2">
                <Info class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <div>
                    <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">Payment Instructions</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-amber-700 dark:text-amber-300">{{ schedule.fee_payment_instructions }}</p>
                </div>
            </div>
        </div>

        <!-- Flash messages -->
        <div v-if="flash.error" class="mb-4 rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive">
            {{ flash.error }}
        </div>

        <!-- Form -->
        <form @submit.prevent="submit" class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
            <div class="space-y-1.5">
                <Label for="channel">Payment Method <span class="text-destructive">*</span></Label>
                <Select v-model="form.channel">
                    <SelectTrigger id="channel" :class="{ 'border-destructive': form.errors.channel }">
                        <SelectValue placeholder="Select method" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="m in paymentMethods" :key="m.value" :value="m.value">{{ m.label }}</SelectItem>
                    </SelectContent>
                </Select>
                <p v-if="form.errors.channel" class="text-xs text-destructive">{{ form.errors.channel }}</p>
            </div>

            <div class="space-y-1.5">
                <Label for="reference_number">Payment Reference / Receipt Number <span class="text-destructive">*</span></Label>
                <Input
                    id="reference_number"
                    v-model="form.reference_number"
                    placeholder="e.g. TXN123456789"
                    :class="{ 'border-destructive': form.errors.reference_number }"
                />
                <p v-if="form.errors.reference_number" class="text-xs text-destructive">{{ form.errors.reference_number }}</p>
            </div>

            <div class="space-y-1.5">
                <Label for="notes">Additional Notes <span class="text-xs font-normal text-muted-foreground">(optional)</span></Label>
                <Textarea
                    id="notes"
                    v-model="form.notes"
                    placeholder="Any additional information about your payment…"
                    :rows="3"
                />
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                {{ form.processing ? 'Submitting…' : 'Submit Payment Reference' }}
            </Button>
        </form>

        <p class="mt-4 text-center text-xs text-muted-foreground">
            After submission, the admissions team will verify your payment and update your application status.
        </p>
        </div>
    </PublicLayout>
</template>

<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useForm, usePage } from '@inertiajs/vue3';
import { Banknote, Info, Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface SelectOption {
    value: string;
    label: string;
}

interface Props {
    application: {
        reference_code: string;
        first_name: string;
        last_name: string;
        status: string;
    };
    schedule: {
        name: string;
        application_fee: number | null;
        fee_payment_instructions: string | null;
        bank_account: {
            bank_name: string;
            account_name: string;
            account_number: string;
        } | null;
    } | null;
    submitUrl: string;
    paymentMethods: SelectOption[];
}

const props = defineProps<Props>();

const page = usePage();
const flash = computed(() => (page.props.flash as Record<string, string>) ?? {});

const form = useForm({
    channel: '',
    reference_number: '',
    notes: '',
});

function submit() {
    form.post(props.submitUrl);
}

function formatAmount(amount: number): string {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);
}
</script>

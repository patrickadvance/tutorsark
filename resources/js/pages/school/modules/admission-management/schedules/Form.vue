<template>
    <Head :title="schedule ? 'Edit Schedule' : 'New Admission Schedule'" />

    <SchoolLayout container :title="schedule ? 'Edit Schedule' : 'New Admission Schedule'" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Page header -->
        <div>
            <h2 class="text-xl font-bold tracking-tight sm:text-2xl">
                {{ schedule ? 'Edit Schedule' : 'New Admission Schedule' }}
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ schedule ? 'Update the details for this admission schedule.' : 'Create a new admission schedule for applicants.' }}
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">

            <div class="grid gap-6 lg:grid-cols-3">

                <!-- Left column: Basic Info + Status -->
                <div class="space-y-6 lg:col-span-2">

                    <!-- Section 1: Basic Info -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Basic Information</CardTitle>
                            <CardDescription>The name and public URL slug for this schedule.</CardDescription>
                        </CardHeader>
                        <CardContent class="grid gap-5 sm:grid-cols-2">
                            <div class="space-y-1.5 sm:col-span-2">
                                <Label for="name">Schedule Name <span class="text-destructive">*</span></Label>
                                <Input id="name" v-model="form.name" placeholder="e.g. 2025/2026 First Term Admissions" @input="onNameInput" />
                                <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                            </div>
                            <div class="space-y-1.5 sm:col-span-2">
                                <Label for="slug">Slug (URL path) <span class="text-destructive">*</span></Label>
                                <Input id="slug" v-model="form.slug" placeholder="e.g. 2025-2026-first-term" class="font-mono" />
                                <p class="text-xs text-muted-foreground">Public URL: <code class="rounded bg-muted px-1">/admissions/{{ form.slug || 'slug' }}/apply</code></p>
                                <p v-if="form.errors.slug" class="text-xs text-destructive">{{ form.errors.slug }}</p>
                            </div>
                            <div class="space-y-1.5 sm:col-span-2">
                                <Label for="description">Description</Label>
                                <Textarea id="description" v-model="form.description" placeholder="Brief description of this admission schedule…" :rows="3" />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Section 3: Payment -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Application Fee & Payment</CardTitle>
                            <CardDescription>Indicate whether applicants must pay a fee to apply.</CardDescription>
                        </CardHeader>
                        <CardContent class="grid gap-5 sm:grid-cols-2">
                            <!-- Payable toggle -->
                            <div class="flex items-center justify-between rounded-lg border p-4 sm:col-span-2">
                                <div>
                                    <p class="font-medium text-sm">Requires Payment</p>
                                    <p class="text-xs text-muted-foreground">Applicants must pay a fee before submitting.</p>
                                </div>
                                <Switch
                                    id="requires_payment"
                                    v-model:modelValue="form.requires_payment"
                                    @update:modelValue="onRequiresPaymentChange"
                                />
                            </div>

                            <template v-if="form.requires_payment">
                                <div class="space-y-1.5">
                                    <Label for="application_fee">Application Fee (₦) <span class="text-destructive">*</span></Label>
                                    <Input id="application_fee" v-model="form.application_fee" type="number" min="0.01" step="0.01" placeholder="e.g. 5000" />
                                    <p v-if="form.errors.application_fee" class="text-xs text-destructive">{{ form.errors.application_fee }}</p>
                                </div>
                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label for="bank_account_id">Receiving Bank Account <span class="text-destructive">*</span></Label>
                                    <Select
                                        :model-value="form.bank_account_id || '_none_'"
                                        @update:model-value="v => form.bank_account_id = (v ?? '') === '_none_' ? '' : String(v ?? '')"
                                    >
                                        <SelectTrigger id="bank_account_id"><SelectValue placeholder="Select bank account" /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="acc in bankAccounts" :key="acc.id" :value="String(acc.id)">
                                                {{ acc.bank_name }} — {{ acc.account_number }} ({{ acc.account_name }})
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p v-if="form.errors.bank_account_id" class="text-xs text-destructive">{{ form.errors.bank_account_id }}</p>
                                </div>
                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label for="fee_payment_instructions">Payment Instructions</Label>
                                    <Textarea id="fee_payment_instructions" v-model="form.fee_payment_instructions" placeholder="Payment reference format, steps applicants should follow, etc." :rows="3" />
                                    <p class="text-xs text-muted-foreground">Shown to applicants on the payment submission page.</p>
                                </div>
                            </template>
                        </CardContent>
                    </Card>

                </div>

                <!-- Right column: Schedule Window + Status -->
                <div class="space-y-6">

                    <!-- Section 2: Schedule Window -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Schedule Window</CardTitle>
                            <CardDescription>When applications open and close, and how many slots are available.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-5">
                            <div class="space-y-1.5">
                                <Label for="academic_session_id">Academic Session <span class="text-destructive">*</span></Label>
                                <Select
                                    :model-value="form.academic_session_id || '_none_'"
                                    @update:model-value="v => form.academic_session_id = (v ?? '') === '_none_' ? '' : String(v ?? '')"
                                >
                                    <SelectTrigger id="academic_session_id"><SelectValue placeholder="Select session" /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="s in sessions" :key="s.id" :value="String(s.id)">{{ s.name }}</SelectItem>
                                    </SelectContent>
                                </Select>
                                <p v-if="form.errors.academic_session_id" class="text-xs text-destructive">{{ form.errors.academic_session_id }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="opens_at">Opens At <span class="text-destructive">*</span></Label>
                                <Input id="opens_at" v-model="form.opens_at" type="datetime-local" />
                                <p v-if="form.errors.opens_at" class="text-xs text-destructive">{{ form.errors.opens_at }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="closes_at">Closes At</Label>
                                <Input id="closes_at" v-model="form.closes_at" type="datetime-local" />
                                <p v-if="form.errors.closes_at" class="text-xs text-destructive">{{ form.errors.closes_at }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="capacity">Capacity</Label>
                                <Input id="capacity" v-model="form.capacity" type="number" min="1" placeholder="Unlimited" />
                                <p class="text-xs text-muted-foreground">Leave blank for unlimited.</p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Section 4: Status -->
                    <Card>
                        <CardContent class="flex items-center justify-between pt-6">
                            <div>
                                <p class="font-medium text-sm">Active</p>
                                <p class="text-xs text-muted-foreground">Accept new applications.</p>
                            </div>
                            <Switch id="is_active" v-model:modelValue="form.is_active" />
                        </CardContent>
                    </Card>

                    <!-- Submit -->
                    <Button type="submit" :disabled="form.processing" size="lg" class="w-full">
                        <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ schedule ? 'Save Changes' : 'Create Schedule' }}
                    </Button>

                </div>

            </div>

        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { Head, useForm } from '@inertiajs/vue3';
import { index, store, update } from '@/routes/school/admission-management/schedules';
import { Loader2 } from 'lucide-vue-next';
import { ref } from 'vue';
import type { BreadcrumbItem } from '@/types';

interface AcademicSession {
    id: number;
    name: string;
    year: number;
}

interface BankAccount {
    id: number;
    bank_name: string;
    account_name: string;
    account_number: string;
}

interface Schedule {
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    academic_session: { id: number } | null;
    opens_at: string;
    closes_at: string | null;
    capacity: number | null;
    requires_payment: boolean;
    application_fee: string | null;
    bank_account_id: number | null;
    fee_payment_instructions: string | null;
    is_active: boolean;
}

interface Props {
    schedule?: Schedule;
    sessions: AcademicSession[];
    bankAccounts: BankAccount[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Admission Schedules', href: index.url() },
    { title: props.schedule ? props.schedule.name : 'New Schedule', href: '#' },
];

const form = useForm({
    name:                     props.schedule?.name ?? '',
    slug:                     props.schedule?.slug ?? '',
    description:              props.schedule?.description ?? '',
    academic_session_id:      props.schedule?.academic_session?.id ? String(props.schedule.academic_session.id) : '',
    opens_at:                 props.schedule?.opens_at ? props.schedule.opens_at.slice(0, 16) : '',
    closes_at:                props.schedule?.closes_at ? props.schedule.closes_at.slice(0, 16) : '',
    capacity:                 props.schedule?.capacity ? String(props.schedule.capacity) : '',
    requires_payment:         props.schedule?.requires_payment ?? false,
    application_fee:          props.schedule?.application_fee ?? '',
    bank_account_id:          props.schedule?.bank_account_id ? String(props.schedule.bank_account_id) : '',
    fee_payment_instructions: props.schedule?.fee_payment_instructions ?? '',
    is_active:                props.schedule?.is_active ?? true,
});

function onRequiresPaymentChange(val: boolean) {
    form.requires_payment = val;
    if (!val) {
        form.application_fee = '';
        form.bank_account_id = '';
        form.fee_payment_instructions = '';
    }
}

const slugAutoFilled = ref(false);

function slugify(name: string): string {
    return name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
}

function onNameInput() {
    if (!form.slug || slugAutoFilled.value) {
        form.slug = slugify(form.name);
        slugAutoFilled.value = true;
    }
}

function submit() {
    if (props.schedule) {
        form.patch(update.url({ schedule: props.schedule.uuid }));
    } else {
        form.post(store.url());
    }
}
</script>


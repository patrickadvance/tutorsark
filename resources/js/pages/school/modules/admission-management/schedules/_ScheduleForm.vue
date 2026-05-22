<template>
    <form @submit.prevent="$emit('submit')" class="space-y-4">
        <div class="space-y-1.5">
            <Label for="name">Schedule Name <span class="text-destructive">*</span></Label>
            <Input id="name" v-model="form.name" placeholder="e.g. 2025/2026 First Term Admissions" @input="onNameInput" />
            <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
        </div>

        <div class="space-y-1.5">
            <Label for="slug">Slug (URL path) <span class="text-destructive">*</span></Label>
            <Input id="slug" v-model="form.slug" placeholder="e.g. 2025-2026-first-term" class="font-mono" />
            <p class="text-xs text-muted-foreground">Used in the public URL: <code>/admissions/{{ form.slug || 'slug' }}/apply</code></p>
            <p v-if="form.errors.slug" class="text-xs text-destructive">{{ form.errors.slug }}</p>
        </div>

        <div class="space-y-1.5">
            <Label for="academic_session_id">Academic Session</Label>
            <Select
                :model-value="form.academic_session_id || '_none_'"
                @update:model-value="(v: any) => form.academic_session_id = (v ?? '') === '_none_' ? '' : String(v ?? '')"
            >
                <SelectTrigger id="academic_session_id"><SelectValue placeholder="Select session (optional)" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="_none_">None</SelectItem>
                    <SelectItem v-for="s in sessions" :key="s.id" :value="String(s.id)">{{ s.name }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div class="grid grid-cols-2 gap-3">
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
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5">
                <Label for="capacity">Capacity</Label>
                <Input id="capacity" v-model="form.capacity" type="number" min="1" placeholder="Unlimited" />
            </div>
            <div class="space-y-1.5">
                <Label for="application_fee">Application Fee (₦)</Label>
                <Input id="application_fee" v-model="form.application_fee" type="number" min="0" step="0.01" placeholder="Free" />
            </div>
        </div>

        <div class="space-y-1.5">
            <Label for="bank_account_id">
                Receiving Bank Account <span class="text-destructive">*</span>
            </Label>
            <Select
                :model-value="form.bank_account_id || '_none_'"
                @update:model-value="(v: any) => form.bank_account_id = (v ?? '') === '_none_' ? '' : String(v ?? '')"
            >
                <SelectTrigger id="bank_account_id"><SelectValue placeholder="Select bank account" /></SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="acc in bankAccounts" :key="acc.id" :value="String(acc.id)">
                        {{ acc.bank_name }} — {{ acc.account_number }} ({{ acc.account_name }})
                    </SelectItem>
                </SelectContent>
            </Select>
            <p v-if="form.application_fee && !form.bank_account_id" class="text-xs text-destructive">
                A receiving bank account is required when an application fee is set.
            </p>
            <p v-else class="text-xs text-muted-foreground">Required — the bank account applicants should pay the fee into.</p>
            <p v-if="form.errors.bank_account_id" class="text-xs text-destructive">{{ form.errors.bank_account_id }}</p>
        </div>

        <div class="space-y-1.5">
            <Label for="description">Description</Label>
            <Textarea id="description" v-model="form.description" placeholder="Brief description of this admission schedule…" :rows="2" />
        </div>

        <div class="space-y-1.5">
            <Label for="fee_payment_instructions">Fee Payment Instructions</Label>
            <Textarea id="fee_payment_instructions" v-model="form.fee_payment_instructions" placeholder="Bank details, payment reference format, etc." :rows="3" />
            <p class="text-xs text-muted-foreground">Shown to applicants on the payment submission page.</p>
        </div>

        <div class="flex items-center gap-2">
            <Switch id="is_active" :checked="form.is_active" @update:checked="form.is_active = $event" />
            <Label for="is_active" class="cursor-pointer">Active (accepting applications)</Label>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" @click="$emit('cancel')">Cancel</Button>
            <Button type="submit" :disabled="form.processing">
                <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                {{ submitLabel }}
            </Button>
        </div>
    </form>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { Loader2 } from 'lucide-vue-next';
import { ref } from 'vue';

const form = defineModel<FormShape>('form', { required: true });

interface BankAccount {
    id: number;
    bank_name: string;
    account_name: string;
    account_number: string;
}

interface AcademicSession {
    id: number;
    name: string;
    year: number;
}

interface FormShape {
    name: string;
    slug: string;
    description: string;
    academic_session_id: string;
    opens_at: string;
    closes_at: string;
    capacity: string;
    application_fee: string;
    bank_account_id: string;
    fee_payment_instructions: string;
    is_active: boolean;
    processing: boolean;
    errors: Record<string, string>;
}

defineProps<{
    sessions: AcademicSession[];
    bankAccounts: BankAccount[];
    submitLabel: string;
}>();

defineEmits<{ submit: []; cancel: [] }>();

const slugAutoFilled = ref(false);

function slugify(name: string): string {
    return name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
}

function onNameInput() {
    if (!form.value.slug || slugAutoFilled.value) {
        form.value.slug = slugify(form.value.name);
        slugAutoFilled.value = true;
    }
}
</script>

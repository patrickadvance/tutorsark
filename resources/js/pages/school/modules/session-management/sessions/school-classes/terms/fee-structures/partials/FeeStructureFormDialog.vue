<template>
    <!-- ── Add Fee Dialog ────────────────────────────────────────────────── -->
    <Dialog :open="addOpen" @update:open="$emit('update:addOpen', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Add Fee Structure</DialogTitle>
                <DialogDescription>
                    Add a fee for <strong>{{ schoolClass.name }}</strong> — <strong>{{ term.name }}</strong>.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitAdd" class="space-y-4">
                <div class="flex gap-2.5 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-300">
                    <TriangleAlert class="mt-0.5 size-4 shrink-0" />
                    <p><strong>Cannot be edited or deleted</strong> once saved. Double-check the fee type, amount, and type before submitting.</p>
                </div>
                <div class="space-y-2">
                    <Label for="add-fee-type">Fee Type</Label>
                    <Select v-model="addForm.fee_type_id">
                        <SelectTrigger id="add-fee-type">
                            <SelectValue placeholder="Select a fee type" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="ft in feeTypes" :key="ft.id" :value="ft.id">
                                {{ ft.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="addForm.errors.fee_type_id" class="text-xs text-destructive">{{ addForm.errors.fee_type_id }}</p>
                </div>
                <div class="space-y-2">
                    <Label for="add-amount">Amount</Label>
                    <Input id="add-amount" type="number" step="0.01" min="0" v-model="addForm.amount" placeholder="0.00" />
                    <p v-if="addForm.errors.amount" class="text-xs text-destructive">{{ addForm.errors.amount }}</p>
                </div>
                <div class="space-y-2">
                    <Label for="add-description">Description <span class="text-muted-foreground">(optional)</span></Label>
                    <Textarea id="add-description" v-model="addForm.description" :rows="2" />
                    <p v-if="addForm.errors.description" class="text-xs text-destructive">{{ addForm.errors.description }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <Switch id="add-optional" :checked="addForm.is_optional" @update:checked="addForm.is_optional = $event" />
                    <Label for="add-optional">Optional fee</Label>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="$emit('update:addOpen', false)" :disabled="addForm.processing">Cancel</Button>
                    <Button type="submit" :disabled="addForm.processing">
                        {{ addForm.processing ? 'Saving…' : 'Add Fee' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store as feeStructuresStore } from '@/routes/school/session-management/sessions/school-classes/terms/fee-structures';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { TriangleAlert } from 'lucide-vue-next';

// ── Types ─────────────────────────────────────────────────────────────────────

interface FeeType {
    id: number;
    name: string;
}

// ── Props & emits ─────────────────────────────────────────────────────────────

const props = defineProps<{
    session:     { uuid: string; name: string };
    schoolClass: { uuid: string; name: string };
    term:        { uuid: string; name: string };
    feeTypes:    FeeType[];
    addOpen:     boolean;
}>();

const emit = defineEmits<{
    'update:addOpen': [value: boolean];
}>();

// ── Add ───────────────────────────────────────────────────────────────────────

const addForm = useForm({
    fee_type_id: null as number | null,
    amount:      '',
    is_optional: false,
    description: '',
});

const submitAdd = () => {
    addForm.post(feeStructuresStore.url({
        session:      props.session.uuid,
        school_class: props.schoolClass.uuid,
        term:         props.term.uuid,
    }), {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:addOpen', false);
            addForm.reset();
        },
    });
};
</script>

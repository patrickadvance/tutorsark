<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ guardian ? 'Edit Guardian' : 'Add Guardian' }}</DialogTitle>
                <DialogDescription>
                    {{ guardian ? 'Update guardian details.' : 'Add a guardian for this student.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="guardian-dialog-form" @submit.prevent="submit" class="space-y-4">
                <!-- Guardian User -->
                <SchoolUserSelect
                    v-model="form.guardian_id"
                    label="Guardian"
                    id="g-guardian"
                    placeholder="Search for a user..."
                    :error="form.errors.guardian_id"
                    :disabled="!!guardian"
                    :exclude-ids="excludeGuardianIds"
                    required
                />

                <!-- Relationship -->
                <div class="space-y-2">
                    <Label for="g-relationship">Relationship <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="form.relationship"
                        @update:model-value="(v) => (form.relationship = String(v ?? ''))"
                    >
                        <SelectTrigger id="g-relationship" :class="{ 'border-destructive': form.errors.relationship }">
                            <SelectValue placeholder="Select relationship" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="r in relationships" :key="r.value" :value="r.value">
                                {{ r.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.relationship" class="text-sm text-destructive">{{ form.errors.relationship }}</p>
                </div>

                <!-- Notes -->
                <div class="space-y-2">
                    <Label for="g-notes">Notes</Label>
                    <Textarea
                        id="g-notes"
                        v-model="form.notes"
                        placeholder="Optional notes..."
                        rows="2"
                        :class="{ 'border-destructive': form.errors.notes }"
                    />
                    <p v-if="form.errors.notes" class="text-sm text-destructive">{{ form.errors.notes }}</p>
                </div>

                <!-- Is Primary -->
                <div class="flex items-center gap-2">
                    <Checkbox id="g-primary" v-model:model-value="form.is_primary" />
                    <Label for="g-primary" class="cursor-pointer font-normal">Set as primary guardian</Label>
                </div>
                <p v-if="form.errors.is_primary" class="text-sm text-destructive">{{ form.errors.is_primary }}</p>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="guardian-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ guardian ? 'Update' : 'Add Guardian' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store as storeGuardian, update as updateGuardian } from '@/routes/school/student-management/guardians';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Guardian {
    uuid: string;
    guardian_id: number;
    relationship?: string;
    is_primary?: boolean;
    notes?: string;
}
interface SelectOption { value: string; label: string; }

const props = defineProps<{
    open: boolean;
    studentUuid: string;
    relationships: SelectOption[];
    guardian?: Guardian;
    excludeGuardianIds?: number[];
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm<{
    guardian_id: number | undefined;
    relationship: string;
    is_primary: boolean;
    notes: string;
}>({
    guardian_id: props.guardian?.guardian_id ?? undefined,
    relationship: props.guardian?.relationship ?? '',
    is_primary: props.guardian?.is_primary ?? false,
    notes: props.guardian?.notes ?? '',
});

watch(
    () => [props.open, props.guardian],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.guardian_id = props.guardian?.guardian_id ?? undefined;
            form.relationship = props.guardian?.relationship ?? '';
            form.is_primary = props.guardian?.is_primary ?? false;
            form.notes = props.guardian?.notes ?? '';
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.guardian) {
        form.patch(updateGuardian.url({ student: props.studentUuid, guardian: props.guardian.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(storeGuardian.url({ student: props.studentUuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ enrollment ? 'Edit Enrollment' : 'Enroll Student' }}</DialogTitle>
                <DialogDescription>
                    {{ enrollment ? 'Update enrollment details.' : 'Enroll a student into an academic class.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="enrol-dialog-form" @submit.prevent="submit" class="space-y-4">
                <!-- Student (only on create) -->
                <SchoolUserSelect
                    v-if="!enrollment"
                    v-model="form.user_id"
                    :error="form.errors.user_id"
                    id="enrol-user"
                    label="Student"
                    :exclude-enrolled-in-session="excludeEnrolledInSession"
                    required
                />

                <!-- Academic Class -->
                <div v-if="!academicClassId && !enrollment" class="space-y-2">
                    <Label for="enrol-class">Academic Class <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="form.academic_class_id"
                        @update:model-value="(v) => (form.academic_class_id = String(v ?? ''))"
                        :disabled="!!enrollment"
                    >
                        <SelectTrigger id="enrol-class" :class="{ 'border-destructive': form.errors.academic_class_id }">
                            <SelectValue placeholder="Select class" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="c in (academicClasses ?? [])" :key="c.value" :value="c.value">
                                {{ c.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.academic_class_id" class="text-sm text-destructive">{{ form.errors.academic_class_id }}</p>
                </div>

                <!-- Enrolled At -->
                <div class="space-y-2">
                    <Label for="enrol-date">Enrolled At</Label>
                    <Input
                        id="enrol-date"
                        type="date"
                        v-model="form.enrolled_at"
                        :class="{ 'border-destructive': form.errors.enrolled_at }"
                    />
                    <p v-if="form.errors.enrolled_at" class="text-sm text-destructive">{{ form.errors.enrolled_at }}</p>
                </div>

                <!-- Notes -->
                <div class="space-y-2">
                    <Label for="enrol-notes">Notes</Label>
                    <Textarea
                        id="enrol-notes"
                        v-model="form.notes"
                        placeholder="Optional notes..."
                        rows="2"
                        :class="{ 'border-destructive': form.errors.notes }"
                    />
                    <p v-if="form.errors.notes" class="text-sm text-destructive">{{ form.errors.notes }}</p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="enrol-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ enrollment ? 'Update' : 'Enroll' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/student-management/academic-students';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface AcademicStudent {
    uuid: string;
    academic_class_id?: string;
    enrolled_at?: string;
    notes?: string;
}
interface SelectOption { value: string; label: string; }

const props = defineProps<{
    open: boolean;
    academicClasses?: SelectOption[];
    enrollment?: AcademicStudent;
    academicClassId?: number | string;
    excludeEnrolledInSession?: number;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    user_id: 0,
    academic_class_id: props.enrollment?.academic_class_id ?? (props.academicClassId ? String(props.academicClassId) : ''),
    enrolled_at: props.enrollment?.enrolled_at ?? '',
    notes: props.enrollment?.notes ?? '',
});

watch(
    () => [props.open, props.enrollment],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.user_id = 0;
            form.academic_class_id = props.enrollment?.academic_class_id ?? (props.academicClassId ? String(props.academicClassId) : '');
            form.enrolled_at = props.enrollment?.enrolled_at ?? '';
            form.notes = props.enrollment?.notes ?? '';
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.enrollment) {
        form.patch(update.url({ academic_student: props.enrollment.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

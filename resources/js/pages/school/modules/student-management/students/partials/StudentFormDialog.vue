<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ studentProfile ? 'Edit Student Profile' : 'Add Student' }}</DialogTitle>
                <DialogDescription>
                    {{ studentProfile ? 'Update student profile details.' : 'Add a user as a student of this school.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="student-dialog-form" @submit.prevent="submit" class="space-y-4">
                <!-- User (only on create) -->
                <SchoolUserSelect
                    v-if="!studentProfile"
                    v-model="form.user_id"
                    :error="form.errors.user_id"
                    id="dialog-student-user"
                    :exclude-students="true"
                    required
                />

                <!-- Admission Number -->
                <div class="space-y-2">
                    <Label for="dialog-student-no">Admission Number</Label>
                    <Input
                        id="dialog-student-no"
                        v-model="form.admission_number"
                        placeholder="e.g. ADM/2026/0001"
                        :class="{ 'border-destructive': form.errors.admission_number }"
                    />
                    <p v-if="form.errors.admission_number" class="text-sm text-destructive">{{ form.errors.admission_number }}</p>
                </div>

                <!-- Gender -->
                <div class="space-y-2">
                    <Label for="dialog-gender">Gender</Label>
                    <Select
                        :model-value="form.gender"
                        @update:model-value="(v) => (form.gender = String(v ?? ''))"
                    >
                        <SelectTrigger id="dialog-gender" :class="{ 'border-destructive': form.errors.gender }">
                            <SelectValue placeholder="Select gender" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="g in genders" :key="g.value" :value="g.value">
                                {{ g.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.gender" class="text-sm text-destructive">{{ form.errors.gender }}</p>
                </div>

                <!-- Date of Birth -->
                <div class="space-y-2">
                    <Label for="dialog-dob">Date of Birth</Label>
                    <Input
                        id="dialog-dob"
                        type="date"
                        v-model="form.date_of_birth"
                        :class="{ 'border-destructive': form.errors.date_of_birth }"
                    />
                    <p v-if="form.errors.date_of_birth" class="text-sm text-destructive">{{ form.errors.date_of_birth }}</p>
                </div>

                <!-- Admission Date -->
                <div class="space-y-2">
                    <Label for="dialog-enrolled">Admission Date</Label>
                    <Input
                        id="dialog-enrolled"
                        type="date"
                        v-model="form.admission_date"
                        :class="{ 'border-destructive': form.errors.admission_date }"
                    />
                    <p v-if="form.errors.admission_date" class="text-sm text-destructive">{{ form.errors.admission_date }}</p>
                </div>

                <!-- Notes -->
                <div class="space-y-2">
                    <Label for="dialog-notes">Notes</Label>
                    <Textarea
                        id="dialog-notes"
                        v-model="form.notes"
                        placeholder="Optional notes..."
                        rows="3"
                        :class="{ 'border-destructive': form.errors.notes }"
                    />
                    <p v-if="form.errors.notes" class="text-sm text-destructive">{{ form.errors.notes }}</p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="student-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ studentProfile ? 'Update' : 'Create' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/student-management/students';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface User { id: number; name: string; email: string; }
interface StudentProfile {
    uuid: string;
    user_id: number;
    admission_number?: string;
    gender?: string;
    date_of_birth?: string;
    admission_date?: string;
    notes?: string;
    user?: User;
}
interface SelectOption { value: string; label: string; }

const props = defineProps<{
    open: boolean;
    genders: SelectOption[];
    studentProfile?: StudentProfile;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    user_id: props.studentProfile?.user_id ?? 0,
    admission_number: props.studentProfile?.admission_number ?? '',
    gender: props.studentProfile?.gender ?? '',
    date_of_birth: props.studentProfile?.date_of_birth ?? '',
    admission_date: props.studentProfile?.admission_date ?? '',
    notes: props.studentProfile?.notes ?? '',
});

watch(
    () => [props.open, props.studentProfile],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.user_id = props.studentProfile?.user_id ?? 0;
            form.admission_number = props.studentProfile?.admission_number ?? '';
            form.gender = props.studentProfile?.gender ?? '';
            form.date_of_birth = props.studentProfile?.date_of_birth ?? '';
            form.admission_date = props.studentProfile?.admission_date ?? '';
            form.notes = props.studentProfile?.notes ?? '';
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.studentProfile) {
        form.patch(update.url({ student: props.studentProfile.uuid }), {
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

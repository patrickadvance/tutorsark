<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ staffProfile ? 'Edit Staff Profile' : 'Add Staff Profile' }}</DialogTitle>
                <DialogDescription>
                    {{ staffProfile ? 'Update staff profile details.' : 'Add a user as a staff member of this school.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="staff-dialog-form" @submit.prevent="submit" class="space-y-4">
                <!-- User (only on create) -->
                <SchoolUserSelect
                    v-if="!staffProfile"
                    v-model="form.user_id"
                    :error="form.errors.user_id"
                    id="dialog-user"
                    exclude-staff
                    required
                />

                <!-- Staff Number -->
                <div class="space-y-2">
                    <Label for="dialog-staff-no">Staff Number <span class="text-destructive">*</span></Label>
                    <Input
                        id="dialog-staff-no"
                        v-model="form.staff_number"
                        placeholder="e.g. STF/2026/0001"
                        :class="{ 'border-destructive': form.errors.staff_number }"
                    />
                    <p v-if="form.errors.staff_number" class="text-sm text-destructive">{{ form.errors.staff_number }}</p>
                </div>

                <!-- Employment Type -->
                <div class="space-y-2">
                    <Label for="dialog-employment-type">Employment Type <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="form.employment_type"
                        @update:model-value="(v) => form.employment_type = String(v ?? 'full-time')"
                    >
                        <SelectTrigger id="dialog-employment-type" :class="{ 'border-destructive': form.errors.employment_type }">
                            <SelectValue placeholder="Select type" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="t in employmentTypes" :key="t.value" :value="t.value">
                                {{ t.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.employment_type" class="text-sm text-destructive">{{ form.errors.employment_type }}</p>
                </div>

                <!-- Primary Department -->
                <div class="space-y-2">
                    <Label for="dialog-department">Primary Department <span v-if="!staffProfile" class="text-destructive">*</span></Label>
                    <Select
                        :model-value="form.primary_department_id ? String(form.primary_department_id) : undefined"
                        @update:model-value="(v) => form.primary_department_id = Number(v)"
                    >
                        <SelectTrigger id="dialog-department" :class="{ 'border-destructive': form.errors.primary_department_id }">
                            <SelectValue placeholder="Select a department" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="dept in departments" :key="dept.id" :value="String(dept.id)">
                                {{ dept.name }}
                                <span v-if="dept.code" class="ml-1 text-xs text-muted-foreground font-mono">({{ dept.code }})</span>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.primary_department_id" class="text-sm text-destructive">{{ form.errors.primary_department_id }}</p>
                </div>

                <!-- Date Employed (create only) -->
                <div v-if="!staffProfile" class="space-y-2">
                    <Label for="dialog-date-employed">Date Employed <span class="text-destructive">*</span></Label>
                    <Input
                        id="dialog-date-employed"
                        type="date"
                        v-model="form.date_employed"
                        :class="{ 'border-destructive': form.errors.date_employed }"
                    />
                    <p v-if="form.errors.date_employed" class="text-sm text-destructive">{{ form.errors.date_employed }}</p>
                </div>

                <!-- Probation Ends -->
                <div class="space-y-2">
                    <Label for="dialog-probation-ends">Probation Ends</Label>
                    <Input
                        id="dialog-probation-ends"
                        type="date"
                        v-model="form.probation_ends_at"
                        :class="{ 'border-destructive': form.errors.probation_ends_at }"
                    />
                    <p v-if="form.errors.probation_ends_at" class="text-sm text-destructive">{{ form.errors.probation_ends_at }}</p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="staff-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ staffProfile ? 'Update' : 'Create' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/staff-management/staff';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface User {
    id: number;
    name: string;
    email: string;
    departments?: Department[];
}

interface Department {
    id: number;
    uuid: string;
    name: string;
    code?: string;
}

interface StaffProfile {
    uuid: string;
    user_id: number;
    staff_number?: string;
    employment_type: string;
    primary_department_id?: number;
    date_employed?: string;
    probation_ends_at?: string;
    user?: User;
}

interface SelectOption {
    value: string;
    label: string;
}

const props = defineProps<{
    open: boolean;
    employmentTypes: SelectOption[];
    departments: Department[];
    staffProfile?: StaffProfile;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    user_id: props.staffProfile?.user_id ?? 0,
    staff_number: props.staffProfile?.staff_number ?? '',
    employment_type: props.staffProfile?.employment_type ?? 'full-time',
    primary_department_id: props.staffProfile?.primary_department_id ?? 0,
    date_employed: props.staffProfile?.date_employed ?? '',
    probation_ends_at: props.staffProfile?.probation_ends_at ?? '',
});

// Reset / repopulate when dialog opens or staffProfile changes
watch(
    () => [props.open, props.staffProfile],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.user_id = props.staffProfile?.user_id ?? 0;
            form.staff_number = props.staffProfile?.staff_number ?? '';
            form.employment_type = props.staffProfile?.employment_type ?? 'full-time';
            form.primary_department_id = props.staffProfile?.primary_department_id ?? 0;
            form.date_employed = props.staffProfile?.date_employed ?? '';
            form.probation_ends_at = props.staffProfile?.probation_ends_at ?? '';
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.staffProfile) {
        form.put(update.url({ staff: props.staffProfile.uuid }), {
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

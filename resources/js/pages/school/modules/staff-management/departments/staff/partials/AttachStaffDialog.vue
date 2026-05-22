<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>Add Staff to Department</DialogTitle>
                <DialogDescription>
                    Search and select a staff member to add to <strong>{{ department.name }}</strong>.
                </DialogDescription>
            </DialogHeader>

            <form id="attach-staff-form" @submit.prevent="submit" class="space-y-4">
                <SchoolUserSelect
                    v-model="form.user_id"
                    :fetch-url="departmentStaffApi.url({ department: department.uuid })"
                    :error="form.errors.user_id"
                    label="Staff Member"
                    placeholder="Select a staff member..."
                    id="attach-staff-select"
                    required
                />
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="attach-staff-form" :disabled="form.processing || !form.user_id">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Add to Department
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store } from '@/routes/school/staff-management/departments/staff';
import { staff as departmentStaffApi } from '@/routes/school/api/staff-management/departments';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Department {
    uuid: string;
    name: string;
}

const props = defineProps<{
    open: boolean;
    department: Department;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    user_id: 0 as number,
});

// Reset form when dialog opens
watch(() => props.open, (isOpen) => {
    if (isOpen) {
        form.reset();
        form.clearErrors();
    }
});

const submit = () => {
    form.post(store.url({ department: props.department.uuid }), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};
</script>

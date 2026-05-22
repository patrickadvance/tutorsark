<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">{{ description }}</DialogDescription>
            </DialogHeader>

            <form id="assign-role-form" class="space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="role-select">Role</Label>
                    <Select v-model="selectedRoleId">
                        <SelectTrigger id="role-select">
                            <SelectValue placeholder="Select a role..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="role in availableRoles"
                                :key="role.id"
                                :value="String(role.id)"
                            >
                                {{ role.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.roles" class="text-sm text-destructive">{{ form.errors.roles }}</p>
                    <p v-if="!availableRoles.length && roles.length" class="text-sm text-muted-foreground">
                        All available roles have been assigned.
                    </p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="assign-role-form" :disabled="!selectedRoleId || form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Assign Role
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

export interface RoleOption {
    id: number;
    name: string;
}

interface Props {
    open: boolean;
    /** URL to PUT the role to assign */
    submitUrl: string;
    /** All roles available for assignment in this context */
    roles: RoleOption[];
    /** Role IDs already assigned to the user */
    assignedRoleIds?: number[];
    /** Dialog title */
    title?: string;
    /** Dialog description */
    description?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Assign Role',
    assignedRoleIds: () => [],
});

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const selectedRoleId = ref<string>('');

const form = useForm({
    roles: [] as number[],
});

// Only roles not yet assigned
const availableRoles = computed(() => {
    const assigned = new Set(props.assignedRoleIds);
    return props.roles.filter((r) => !assigned.has(r.id));
});

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            selectedRoleId.value = '';
            form.reset();
            form.clearErrors();
        }
    },
);

const submit = () => {
    if (!selectedRoleId.value) return;
    form.roles = [Number(selectedRoleId.value)];
    form.put(props.submitUrl, {
        preserveScroll: true,
        onSuccess: () => {
            selectedRoleId.value = '';
            emit('update:open', false);
        },
    });
};
</script>

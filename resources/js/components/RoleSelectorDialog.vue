<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">{{ description }}</DialogDescription>
            </DialogHeader>

            <form id="role-selector-form" @submit.prevent="submit">
                <RoleSelector
                    v-model="form.roles"
                    :title="undefined"
                    :error="form.errors.roles"
                />
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="role-selector-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Save Roles
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import RoleSelector from '@/components/RoleSelector.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Props {
    open: boolean;
    /** The URL to PUT selected role IDs to */
    submitUrl: string;
    /** Currently active role IDs on the model */
    activeRoleIds?: number[];
    /** Dialog title */
    title?: string;
    /** Dialog description */
    description?: string;
}

const props = withDefaults(defineProps<Props>(), {
    activeRoleIds: () => [],
    title: 'Manage Roles',
});

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    roles: [] as number[],
});

// Sync form with active roles when dialog opens
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.roles = [...(props.activeRoleIds ?? [])];
            form.clearErrors();
        }
    },
);

const submit = () => {
    form.put(props.submitUrl, {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};
</script>

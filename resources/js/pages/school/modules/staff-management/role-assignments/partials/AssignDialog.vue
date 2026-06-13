<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent>
            <DialogHeader>
                <DialogTitle>{{ holder ? 'Change' : 'Assign' }} {{ roleLabel }}</DialogTitle>
                <DialogDescription>
                    {{ holder
                        ? `This will reassign ${roleLabel} from ${holder.user.name} for ${itemName}.`
                        : `Assign a staff member as ${roleLabel} for ${itemName}.` }}
                </DialogDescription>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="$emit('submit')">
                <SchoolUserSelect
                    :model-value="userId"
                    label="Staff Member"
                    hasRelation="staffProfile"
                    :error="error"
                    @update:model-value="$emit('update:userId', $event)"
                />

                <DialogFooter>
                    <Button type="button" variant="ghost" @click="$emit('update:open', false)">Cancel</Button>
                    <Button type="submit" :disabled="!userId || processing">
                        <Loader2 v-if="processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ holder ? 'Reassign' : 'Assign' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Loader2 } from 'lucide-vue-next';
import { type Holder } from '../types';

defineProps<{
    open: boolean;
    roleLabel: string;
    itemName: string;
    holder: Holder | null;
    userId: number | undefined;
    error?: string;
    processing: boolean;
}>();

defineEmits<{
    'update:open': [value: boolean];
    'update:userId': [value: number | undefined];
    submit: [];
}>();
</script>

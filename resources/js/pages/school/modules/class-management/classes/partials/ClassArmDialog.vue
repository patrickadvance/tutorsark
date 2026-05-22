<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ arm ? 'Edit Arm' : 'Add Arm' }}</DialogTitle>
                <DialogDescription>
                    {{ arm ? 'Update arm details for' : 'Add a new arm to' }}
                    <span class="font-medium text-foreground">{{ schoolClass.name }}</span>
                </DialogDescription>
            </DialogHeader>

            <form id="arm-dialog-form" @submit.prevent="submit" class="space-y-4">
                <!-- Arm Name -->
                <div class="space-y-2">
                    <Label for="arm-name">Arm Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="arm-name"
                        v-model="form.name"
                        type="text"
                        placeholder="e.g. A, B, Gold, Blue..."
                        :class="{ 'border-destructive': form.errors.name }"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="arm-desc">Description</Label>
                    <Textarea
                        id="arm-desc"
                        v-model="form.description"
                        placeholder="Optional notes..."
                        rows="2"
                    />
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="arm-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ arm ? 'Update Arm' : 'Create Arm' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/class-management/class-arms';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface SchoolClass {
    id: number;
    uuid: string;
    name: string;
}

interface ClassArm {
    uuid: string;
    name: string;
    description?: string;
}

const props = defineProps<{
    open: boolean;
    schoolClass: SchoolClass;
    arm?: ClassArm;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    school_class_id: props.schoolClass.id,
    name:            props.arm?.name ?? '',
    description:     props.arm?.description ?? '',
});

watch(
    () => [props.open, props.arm],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.school_class_id = props.schoolClass.id;
            form.name          = props.arm?.name ?? '';
            form.description   = props.arm?.description ?? '';
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.arm) {
        form.put(update.url({ class_arm: props.arm.uuid }), {
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url(), {
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

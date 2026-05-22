<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ schoolClass ? 'Edit Class' : 'Add Class' }}</DialogTitle>
                <DialogDescription>
                    {{ schoolClass
                        ? 'Update class details.'
                        : `Add a new class to ${division?.name ?? 'this division'}.` }}
                </DialogDescription>
            </DialogHeader>

            <form id="school-class-dialog-form" class="space-y-4" @submit.prevent="submit">

                <!-- Name -->
                <div class="space-y-2">
                    <Label for="cls-name">Class Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="cls-name"
                        v-model="form.name"
                        placeholder="e.g. JSS 1"
                        :class="{ 'border-destructive': form.errors.name }"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Level -->
                <div class="space-y-2">
                    <Label for="cls-level">Level <span class="text-destructive">*</span></Label>
                    <Input
                        id="cls-level"
                        v-model.number="form.level"
                        type="number"
                        min="1"
                        :class="{ 'border-destructive': form.errors.level }"
                        required
                    />
                    <p class="text-xs text-muted-foreground">Used for ordering within the division. Must be unique per division.</p>
                    <p v-if="form.errors.level" class="text-sm text-destructive">{{ form.errors.level }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="cls-description">Description</Label>
                    <Textarea
                        id="cls-description"
                        v-model="form.description"
                        placeholder="Optional notes about this class..."
                        rows="2"
                        :class="{ 'border-destructive': form.errors.description }"
                    />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>

            </form>

            <DialogFooter>
                <Button type="button" variant="outline" :disabled="form.processing" @click="$emit('update:open', false)">
                    Cancel
                </Button>
                <Button type="submit" form="school-class-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ schoolClass ? 'Update Class' : 'Add Class' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/class-management/school-classes';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Division {
    id: number;
    name: string;
}

interface SchoolClass {
    uuid: string;
    name: string;
    description?: string;
    level: number;
    division_id: number;
}

const props = defineProps<{
    open: boolean;
    division?: Division | null;
    schoolClass?: SchoolClass | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    division_id:  props.schoolClass?.division_id ?? props.division?.id ?? 0,
    name:         props.schoolClass?.name        ?? '',
    description:  props.schoolClass?.description ?? '',
    level:        props.schoolClass?.level       ?? 1,
});

watch(
    () => [props.open, props.schoolClass, props.division],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.division_id  = props.schoolClass?.division_id ?? props.division?.id ?? 0;
            form.name         = props.schoolClass?.name        ?? '';
            form.description  = props.schoolClass?.description ?? '';
            form.level        = props.schoolClass?.level       ?? 1;
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.schoolClass) {
        form.put(update.url({ school_class: props.schoolClass.uuid }), {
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

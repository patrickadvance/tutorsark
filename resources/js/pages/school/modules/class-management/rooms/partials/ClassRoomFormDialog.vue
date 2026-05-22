<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ room ? 'Edit Classroom' : 'New Classroom' }}</DialogTitle>
                <DialogDescription>
                    {{ room ? 'Update classroom details.' : 'Add a new classroom to the school.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="classroom-dialog-form" class="space-y-4" @submit.prevent="submit">

                <!-- Name -->
                <div class="space-y-2">
                    <Label for="room-name">Classroom Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="room-name"
                        v-model="form.name"
                        placeholder="e.g. Room 101, Science Lab A"
                        :class="{ 'border-destructive': form.errors.name }"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Code -->
                <div class="space-y-2">
                    <Label for="room-code">Code <span class="text-destructive">*</span></Label>
                    <Input
                        id="room-code"
                        v-model="form.code"
                        placeholder="e.g. R101, LAB-A"
                        maxlength="20"
                        :class="{ 'border-destructive': form.errors.code }"
                        required
                    />
                    <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                </div>

                <!-- Location -->
                <div class="space-y-2">
                    <Label for="room-location">Location</Label>
                    <Input
                        id="room-location"
                        v-model="form.location"
                        placeholder="e.g. Block A, Ground Floor"
                        :class="{ 'border-destructive': form.errors.location }"
                    />
                    <p v-if="form.errors.location" class="text-sm text-destructive">{{ form.errors.location }}</p>
                </div>

                <!-- Capacity -->
                <div class="space-y-2">
                    <Label for="room-capacity">Capacity</Label>
                    <Input
                        id="room-capacity"
                        v-model.number="form.capacity"
                        type="number"
                        min="0"
                        :max="maxCapacity"
                        placeholder="Number of students"
                        :class="{ 'border-destructive': form.errors.capacity }"
                    />
                    <p class="text-xs text-muted-foreground">Maximum {{ maxCapacity }} students (0 = not specified).</p>
                    <p v-if="form.errors.capacity" class="text-sm text-destructive">{{ form.errors.capacity }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="room-description">Description</Label>
                    <Textarea
                        id="room-description"
                        v-model="form.description"
                        placeholder="Optional notes about this classroom..."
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
                <Button type="submit" form="classroom-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ room ? 'Update Classroom' : 'Create Classroom' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/class-management/class-rooms';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface ClassRoom {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    location?: string;
    capacity: number;
}

const props = defineProps<{
    open: boolean;
    room?: ClassRoom | null;
    maxCapacity?: number;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    name:        props.room?.name        ?? '',
    code:        props.room?.code        ?? '',
    description: props.room?.description ?? '',
    location:    props.room?.location    ?? '',
    capacity:    props.room?.capacity    ?? 0,
});

watch(
    () => [props.open, props.room],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.name        = props.room?.name        ?? '';
            form.code        = props.room?.code        ?? '';
            form.description = props.room?.description ?? '';
            form.location    = props.room?.location    ?? '';
            form.capacity    = props.room?.capacity    ?? 0;
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.room) {
        form.put(update.url({ class_room: props.room.uuid }), {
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

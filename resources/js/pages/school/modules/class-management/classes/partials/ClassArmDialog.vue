<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-lg">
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

                <!-- Classroom -->
                <div class="space-y-2">
                    <Label>Classroom</Label>
                    <Select v-model="form.class_room_id">
                        <SelectTrigger>
                            <SelectValue placeholder="Assign a classroom (optional)" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="null">— None —</SelectItem>
                            <SelectItem v-for="room in availableRooms" :key="room.id" :value="room.id">
                                {{ room.name }} ({{ room.code }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.class_room_id" class="text-sm text-destructive">{{ form.errors.class_room_id }}</p>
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
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/class-management/class-arms';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface SchoolClass {
    id: number;
    uuid: string;
    name: string;
}

interface Room {
    id: number;
    name: string;
    code: string;
}

interface ClassArm {
    uuid: string;
    name: string;
    description?: string;
    class_room_id?: number | null;
    class_room?: Room | null;
}

const props = defineProps<{
    open: boolean;
    schoolClass: SchoolClass;
    arm?: ClassArm;
    rooms: Room[];
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    school_class_id: props.schoolClass.id,
    name:            props.arm?.name ?? '',
    class_room_id:   props.arm?.class_room_id ?? null,
    description:     props.arm?.description ?? '',
});

// Unassigned rooms from server + the arm's own current room when editing
const availableRooms = computed((): Room[] => {
    const list = [...props.rooms];
    const current = props.arm?.class_room;
    if (current && !list.some(r => r.id === current.id)) {
        list.unshift(current);
    }
    return list;
});

watch(
    () => [props.open, props.arm],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.school_class_id = props.schoolClass.id;
            form.name          = props.arm?.name ?? '';
            form.class_room_id = props.arm?.class_room_id ?? null;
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

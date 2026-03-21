<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ academicClass ? 'Edit Class' : 'Add Class' }}</DialogTitle>
                <DialogDescription>
                    {{ academicClass ? 'Update the class details.' : 'Create a new academic class.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="class-dialog-form" class="space-y-4" @submit.prevent="submit">

                <!-- Class Arm -->
                <div class="space-y-2">
                    <Label>Class <span class="text-destructive">*</span></Label>
                    <Select v-model="form.class_arm_id" required>
                        <SelectTrigger :class="{ 'border-destructive': form.errors.class_arm_id }">
                            <SelectValue placeholder="Select a class…" />
                        </SelectTrigger>
                        <SelectContent>
                            <template v-if="availableArms.length">
                                <SelectItem v-for="arm in availableArms" :key="arm.id" :value="String(arm.id)">
                                    {{ arm.label }}
                                </SelectItem>
                            </template>
                            <div v-else class="px-3 py-4 text-center text-sm text-muted-foreground">
                                All class arms have already been added to this session.
                            </div>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.class_arm_id" class="text-sm text-destructive">
                        {{ form.errors.class_arm_id }}
                    </p>
                </div>

                <!-- Classroom -->
                <div class="space-y-2">
                    <Label>Classroom <span class="text-destructive">*</span></Label>
                    <Select v-model="form.class_room_id" required>
                        <SelectTrigger :class="{ 'border-destructive': form.errors.class_room_id }">
                            <SelectValue placeholder="Select a classroom…" />
                        </SelectTrigger>
                        <SelectContent>
                            <template v-if="availableRooms.length">
                                <SelectItem v-for="room in availableRooms" :key="room.id" :value="String(room.id)">
                                    {{ room.name }}
                                </SelectItem>
                            </template>
                            <div v-else class="px-3 py-4 text-center text-sm text-muted-foreground">
                                All classrooms have already been assigned in this session.
                            </div>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.class_room_id" class="text-sm text-destructive">
                        {{ form.errors.class_room_id }}
                    </p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="class-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ academicClass ? 'Save Changes' : 'Add Class' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store } from '@/routes/school/class-management/sessions/academic-classes';
import { update } from '@/routes/school/class-management/academic-classes';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface Arm {
    id: number;
    label: string;
}

interface ClassRoom {
    id: number;
    name: string;
}

interface AcademicClass {
    uuid: string;
    name: string;
    arm: Arm;
    classRoom: ClassRoom | null;
}

interface Props {
    open: boolean;
    academicClass?: AcademicClass;
    sessionUuid: string;
    arms: Arm[];
    rooms: ClassRoom[];
    usedArmIds: number[];
    usedRoomIds: number[];
}

const props = defineProps<Props>();
const emit  = defineEmits<{ 'update:open': [value: boolean] }>();

const form = useForm({ class_arm_id: '', class_room_id: '' });

// Exclude arms/rooms already used in this session.
// When editing, keep the current class's own arm/room in the list.
const availableArms = computed(() => {
    const editingArmId = props.academicClass?.arm.id;
    return props.arms.filter(a => !props.usedArmIds.includes(a.id) || a.id === editingArmId);
});

const availableRooms = computed(() => {
    const editingRoomId = props.academicClass?.classRoom?.id;
    return props.rooms.filter(r => !props.usedRoomIds.includes(r.id) || r.id === editingRoomId);
});

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        form.clearErrors();
        form.class_arm_id  = props.academicClass ? String(props.academicClass.arm.id) : '';
        form.class_room_id = props.academicClass?.classRoom ? String(props.academicClass.classRoom.id) : '';
    },
);

const submit = () => {
    if (props.academicClass) {
        form.put(update.url({ academic_class: props.academicClass.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url({ session: props.sessionUuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

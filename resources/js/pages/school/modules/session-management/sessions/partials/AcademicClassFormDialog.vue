<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ academicClass ? 'Edit Class' : 'Add Class' }}</DialogTitle>
                <DialogDescription>
                    {{ academicClass ? 'Change the class for this entry in' : 'Assign a class to' }}
                    <span class="font-medium text-foreground">{{ session.name }}</span>
                </DialogDescription>
            </DialogHeader>

            <form id="class-dialog-form" @submit.prevent="submit" class="space-y-4">
                <div class="space-y-2">
                    <Label>Class <span class="text-destructive">*</span></Label>
                    <Select v-model="form.class_arm_id" required>
                        <SelectTrigger :class="{ 'border-destructive': form.errors.class_arm_id }">
                            <SelectValue placeholder="Select a class…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="arm in dialogArms"
                                :key="arm.id"
                                :value="String(arm.id)"
                            >
                                {{ arm.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.class_arm_id" class="text-sm text-destructive">
                        {{ form.errors.class_arm_id }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label>Classroom <span class="text-destructive">*</span></Label>
                    <Select v-model="form.class_room_id" required>
                        <SelectTrigger :class="{ 'border-destructive': form.errors.class_room_id }">
                            <SelectValue placeholder="Select a classroom…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="room in dialogRooms"
                                :key="room.id"
                                :value="String(room.id)"
                            >
                                {{ room.name }}
                            </SelectItem>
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
import { store, update } from '@/routes/school/session-management/sessions/academic-classes';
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
    status: string;
    arm: Arm;
    classRoom: ClassRoom | null;
}

interface Session {
    id: number;
    uuid: string;
    name: string;
}

interface Props {
    open: boolean;
    session: Session;
    academicClass?: AcademicClass;
    availableArms: Arm[];
    availableRooms: ClassRoom[];
}

const props = defineProps<Props>();
const emit  = defineEmits<{ 'update:open': [value: boolean] }>();

const form = useForm({ class_arm_id: '', class_room_id: '' });

/** When editing, include the current arm in the options since it is excluded from availableArms */
const dialogArms = computed<Arm[]>(() => {
    if (!props.academicClass) return props.availableArms;
    const current   = props.academicClass.arm;
    const alreadyIn = props.availableArms.some((a) => a.id === current.id);
    return alreadyIn ? props.availableArms : [current, ...props.availableArms];
});

/** When editing, include the current room since it is excluded from availableRooms */
const dialogRooms = computed<ClassRoom[]>(() => {
    if (!props.academicClass?.classRoom) return props.availableRooms;
    const current   = props.academicClass.classRoom;
    const alreadyIn = props.availableRooms.some((r) => r.id === current.id);
    return alreadyIn ? props.availableRooms : [current, ...props.availableRooms];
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
        form.put(update.url({ session: props.session.uuid, academic_class: props.academicClass.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url({ session: props.session.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

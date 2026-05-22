<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-md">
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

                <!-- Grading System -->
                <div class="space-y-2">
                    <Label>Grading System <span v-if="!academicClass" class="text-destructive">*</span></Label>
                    <Select v-model="form.grading_system_uuid">
                        <SelectTrigger :class="{ 'border-destructive': form.errors.grading_system_uuid }">
                            <SelectValue placeholder="Select a grading system…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-if="academicClass" value="__none__">None</SelectItem>
                            <SelectItem v-for="gs in gradingSystems" :key="gs.uuid" :value="gs.uuid">
                                {{ gs.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.grading_system_uuid" class="text-sm text-destructive">
                        {{ form.errors.grading_system_uuid }}
                    </p>
                </div>

                <!-- Class Teacher -->
                <div class="space-y-2">
                    <Label>Class Teacher <span class="text-destructive">*</span></Label>
                    <Select v-model="form.teacher_id">
                        <SelectTrigger :class="{ 'border-destructive': form.errors.teacher_id }">
                            <SelectValue placeholder="Select a class teacher…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="teacher in teachers" :key="teacher.id" :value="String(teacher.id)">
                                {{ teacher.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.teacher_id" class="text-sm text-destructive">
                        {{ form.errors.teacher_id }}
                    </p>
                </div>

                <!-- Assistant Class Teacher -->
                <div class="space-y-2">
                    <Label>Assistant Class Teacher</Label>
                    <Select v-model="form.assistant_teacher_id">
                        <SelectTrigger :class="{ 'border-destructive': form.errors.assistant_teacher_id }">
                            <SelectValue placeholder="Select an assistant teacher… (optional)" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__none__">None</SelectItem>
                            <SelectItem
                                v-for="teacher in availableAssistants"
                                :key="teacher.id"
                                :value="String(teacher.id)"
                            >
                                {{ teacher.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.assistant_teacher_id" class="text-sm text-destructive">
                        {{ form.errors.assistant_teacher_id }}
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
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store } from '@/routes/school/class-management/sessions/academic-classes';
import { update } from '@/routes/school/class-management/academic-classes';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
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

interface GradingSystem {
    uuid: string;
    name: string;
}

interface Teacher {
    id: number;
    name: string;
}

interface AcademicClass {
    uuid: string;
    name: string;
    arm: Arm;
    classRoom: ClassRoom | null;
    gradingSystem: GradingSystem | null;
    teacher: Teacher | null;
    assistantTeacher: Teacher | null;
}

interface Props {
    open: boolean;
    academicClass?: AcademicClass;
    sessionUuid: string;
    arms: Arm[];
    rooms: ClassRoom[];
    gradingSystems: GradingSystem[];
    teachers: Teacher[];
    usedArmIds: number[];
    usedRoomIds: number[];
}

const props = defineProps<Props>();
const emit  = defineEmits<{ 'update:open': [value: boolean] }>();

const NONE = '__none__';
const form = useForm({ class_arm_id: '', class_room_id: '', grading_system_uuid: NONE, teacher_id: '', assistant_teacher_id: NONE });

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

// Exclude the currently selected class teacher from the assistant options
const availableAssistants = computed(() =>
    props.teachers.filter(t => String(t.id) !== form.teacher_id),
);

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        form.clearErrors();
        form.class_arm_id           = props.academicClass ? String(props.academicClass.arm.id) : '';
        form.class_room_id          = props.academicClass?.classRoom ? String(props.academicClass.classRoom.id) : '';
        form.grading_system_uuid    = props.academicClass?.gradingSystem?.uuid ?? NONE;
        form.teacher_id             = props.academicClass?.teacher ? String(props.academicClass.teacher.id) : '';
        form.assistant_teacher_id   = props.academicClass?.assistantTeacher ? String(props.academicClass.assistantTeacher.id) : NONE;
    },
);

const submit = () => {
    const payload = {
        ...form.data(),
        grading_system_uuid:  form.grading_system_uuid === NONE ? '' : form.grading_system_uuid,
        assistant_teacher_id: form.assistant_teacher_id === NONE ? '' : form.assistant_teacher_id,
    };
    if (props.academicClass) {
        form.transform(() => payload).put(update.url({ academic_class: props.academicClass!.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.transform(() => payload).post(store.url({ session: props.sessionUuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

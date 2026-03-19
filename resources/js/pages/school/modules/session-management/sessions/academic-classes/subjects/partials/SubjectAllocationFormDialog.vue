<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ allocation ? 'Change Teacher' : 'Add Subject' }}</DialogTitle>
                <DialogDescription>
                    {{ allocation ? 'Update the assigned teacher for' : 'Add a subject to' }}
                    <span class="font-medium text-foreground">{{ academicClass.name }}</span>
                </DialogDescription>
            </DialogHeader>

            <form id="allocation-dialog-form" class="space-y-4" @submit.prevent="submit">
                <!-- Subject select (add mode only) -->
                <div v-if="!allocation" class="space-y-2">
                    <Label>Subject <span class="text-destructive">*</span></Label>
                    <Select v-model="form.subject_id" required>
                        <SelectTrigger :class="{ 'border-destructive': form.errors.subject_id }">
                            <SelectValue placeholder="Select a subject…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="subject in availableSubjects"
                                :key="subject.id"
                                :value="String(subject.id)"
                            >
                                {{ subject.name }}
                                <span class="ml-1 text-xs text-muted-foreground">({{ subject.code }})</span>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.subject_id" class="text-sm text-destructive">
                        {{ form.errors.subject_id }}
                    </p>
                </div>

                <!-- Subject display (edit mode) -->
                <div v-else class="space-y-1">
                    <Label class="text-muted-foreground">Subject</Label>
                    <p class="font-medium">
                        {{ allocation.subject.name }}
                        <span class="ml-1 text-sm text-muted-foreground">({{ allocation.subject.code }})</span>
                    </p>
                </div>

                <!-- Teacher select -->
                <div class="space-y-2">
                    <Label>Assigned Teacher <span class="text-sm font-normal text-muted-foreground">(optional)</span></Label>
                    <Select v-model="form.teacher_id">
                        <SelectTrigger :class="{ 'border-destructive': form.errors.teacher_id }">
                            <SelectValue placeholder="No teacher assigned" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">No teacher assigned</SelectItem>
                            <SelectItem
                                v-for="teacher in teachers"
                                :key="teacher.id"
                                :value="String(teacher.id)"
                            >
                                {{ teacher.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.teacher_id" class="text-sm text-destructive">
                        {{ form.errors.teacher_id }}
                    </p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="allocation-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ allocation ? 'Save Changes' : 'Add Subject' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/session-management/academic-classes/subjects';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Subject {
    id: number;
    name: string;
    code: string;
    type: string;
}

interface TeacherOption {
    id: number;
    name: string;
}

interface AllocationItem {
    uuid: string;
    subject: Subject;
    teacher: TeacherOption | null;
}

interface AcademicClass {
    uuid: string;
    name: string;
}

interface Props {
    open: boolean;
    academicClass: AcademicClass;
    allocation?: AllocationItem;
    availableSubjects: Subject[];
    teachers: TeacherOption[];
}

const props = defineProps<Props>();
const emit  = defineEmits<{ 'update:open': [value: boolean] }>();

const form = useForm({ subject_id: '', teacher_id: 'none' });

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        form.clearErrors();
        form.subject_id = '';
        form.teacher_id = props.allocation?.teacher
            ? String(props.allocation.teacher.id)
            : 'none';
    },
);

const submit = () => {
    const teacherId = form.teacher_id === 'none' ? null : form.teacher_id;

    if (props.allocation) {
        form.transform(() => ({ teacher_id: teacherId }))
            .put(update.url({ academic_class: props.academicClass.uuid, subject: props.allocation.uuid }), {
                preserveScroll: true,
                onSuccess: () => emit('update:open', false),
            });
    } else {
        form.transform(() => ({ subject_id: form.subject_id, teacher_id: teacherId }))
            .post(store.url({ academic_class: props.academicClass.uuid }), {
                preserveScroll: true,
                onSuccess: () => emit('update:open', false),
            });
    }
};
</script>

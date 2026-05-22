<template>
    <!-- Grid cell: shows assignment or empty placeholder -->
    <div
        class="group relative flex h-full min-h-[72px] cursor-default items-start rounded-md p-1.5"
        :class="entry ? 'bg-primary/8 border border-primary/20' : 'border border-dashed border-border/40'"
    >
        <!-- Content when assigned -->
        <template v-if="entry && entry.subjectAllocation">
            <div class="flex-1 space-y-0.5 text-xs">
                <p class="font-semibold leading-tight">{{ entry.subjectAllocation.subject.code }}</p>
                <p class="truncate text-muted-foreground leading-tight">{{ entry.subjectAllocation.subject.name }}</p>
                <p v-if="entry.subjectAllocation.teacher" class="truncate text-muted-foreground leading-tight">
                    {{ entry.subjectAllocation.teacher.name }}
                </p>
                <p v-if="entry.classRoom" class="truncate text-xs text-muted-foreground/70">
                    {{ entry.classRoom.name }}
                </p>
            </div>
        </template>
        <!-- Empty placeholder -->
        <template v-else>
            <span class="mt-1 text-xs text-muted-foreground/40">—</span>
        </template>

        <!-- Edit / assign button (only when canEdit) -->
        <Button
            v-if="canEdit"
            variant="ghost"
            size="icon"
            class="absolute right-0.5 top-0.5 h-5 w-5 opacity-0 transition-opacity group-hover:opacity-100"
            @click.stop="openDialog"
        >
            <Pencil class="h-3 w-3" />
        </Button>
    </div>

    <!-- Assignment dialog -->
    <Dialog v-model:open="dialogOpen">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ entry ? 'Edit Slot' : 'Assign Slot' }}</DialogTitle>
                <DialogDescription>
                    {{ dayLabel }} · {{ periodName }}
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Subject/Teacher -->
                <div class="space-y-1.5">
                    <Label for="cell-subject">Subject / Teacher</Label>
                    <Select v-model="form.subject_allocation_uuid">
                        <SelectTrigger id="cell-subject">
                            <SelectValue placeholder="Select subject…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__none__">— None —</SelectItem>
                            <SelectItem
                                v-for="a in allocations"
                                :key="a.uuid"
                                :value="a.uuid"
                            >
                                {{ a.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.subject_allocation_uuid" class="text-xs text-destructive">
                        {{ form.errors.subject_allocation_uuid }}
                    </p>
                </div>

                <!-- Classroom -->
                <div class="space-y-1.5">
                    <Label for="cell-room">Classroom <span class="text-muted-foreground text-xs">(optional)</span></Label>
                    <Select v-model="form.class_room_uuid">
                        <SelectTrigger id="cell-room">
                            <SelectValue placeholder="Select classroom…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__none__">— None —</SelectItem>
                            <SelectItem
                                v-for="r in classrooms"
                                :key="r.uuid"
                                :value="r.uuid"
                            >
                                {{ r.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.class_room_uuid" class="text-xs text-destructive">
                        {{ form.errors.class_room_uuid }}
                    </p>
                </div>

                <!-- Notes -->
                <div class="space-y-1.5">
                    <Label for="cell-notes">Notes <span class="text-muted-foreground text-xs">(optional)</span></Label>
                    <Textarea id="cell-notes" v-model="form.notes" rows="2" placeholder="Any extra notes…" />
                </div>

                <DialogFooter class="gap-2">
                    <!-- Clear button if there's an existing entry -->
                    <Button
                        v-if="entry"
                        type="button"
                        variant="destructive"
                        size="sm"
                        :disabled="form.processing"
                        @click="clearSlot"
                    >
                        <Trash2 class="mr-1.5 h-3.5 w-3.5" />
                        Clear
                    </Button>
                    <div class="flex-1" />
                    <Button type="button" variant="outline" @click="dialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : 'Save' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, destroy } from '@/routes/school/timetable-management/timetables/entries';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

// ── Types ──────────────────────────────────────────────────────────────────────

interface AllocationOption {
    uuid: string;
    label: string;
}

interface ClassroomOption {
    uuid: string;
    name: string;
}

interface EntryData {
    uuid: string;
    notes: string | null;
    subjectAllocation: {
        uuid: string;
        subject: { name: string; code: string };
        teacher: { name: string } | null;
    } | null;
    classRoom: { uuid: string; name: string } | null;
}

interface Props {
    entry: EntryData | null;
    periodUuid: string;
    periodName: string;
    dayOfWeek: number;
    dayLabel: string;
    timetableUuid: string;
    allocations: AllocationOption[];
    classrooms: ClassroomOption[];
    canEdit: boolean;
}

const props = defineProps<Props>();

// ── State ──────────────────────────────────────────────────────────────────────

const dialogOpen = ref(false);

const form = useForm({
    period_uuid: props.periodUuid,
    day_of_week: props.dayOfWeek,
    subject_allocation_uuid: props.entry?.subjectAllocation?.uuid ?? '__none__',
    class_room_uuid: props.entry?.classRoom?.uuid ?? '__none__',
    notes: props.entry?.notes ?? '',
});

// Reset form values when the entry prop changes (after Inertia reload)
watch(
    () => props.entry,
    (newEntry) => {
        form.subject_allocation_uuid = newEntry?.subjectAllocation?.uuid ?? '__none__';
        form.class_room_uuid = newEntry?.classRoom?.uuid ?? '__none__';
        form.notes = newEntry?.notes ?? '';
    },
);

function openDialog() {
    // Sync before opening in case props changed
    form.subject_allocation_uuid = props.entry?.subjectAllocation?.uuid ?? '__none__';
    form.class_room_uuid = props.entry?.classRoom?.uuid ?? '__none__';
    form.notes = props.entry?.notes ?? '';
    form.clearErrors();
    dialogOpen.value = true;
}

// ── Actions ────────────────────────────────────────────────────────────────────

function submit() {
    form
        .transform((data) => ({
            ...data,
            subject_allocation_uuid:
                data.subject_allocation_uuid === '__none__' ? null : data.subject_allocation_uuid,
            class_room_uuid: data.class_room_uuid === '__none__' ? null : data.class_room_uuid,
            notes: data.notes || null,
        }))
        .post(store.url({ timetable: props.timetableUuid }), {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        });
}

function clearSlot() {
    if (!props.entry) return;
    router.delete(
        destroy.url({ timetable: props.timetableUuid, timetable_entry: props.entry.uuid }),
        { preserveScroll: true, onSuccess: () => { dialogOpen.value = false; } },
    );
}
</script>

<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/50">
                    <CheckCheck class="h-6 w-6 text-emerald-600 dark:text-emerald-400" />
                </div>
                <DialogTitle class="text-center">Acknowledge Entry</DialogTitle>
                <DialogDescription class="text-center">
                    You're confirming that you've read and taken note of this communication.
                </DialogDescription>
            </DialogHeader>

            <!-- Entry preview -->
            <div v-if="entry" class="rounded-xl border bg-muted/40 p-3.5 text-sm">
                <p class="line-clamp-4 leading-relaxed text-muted-foreground">{{ entry.body }}</p>
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label>
                        Response
                        <span class="font-normal text-muted-foreground">(optional)</span>
                    </Label>
                    <Textarea
                        v-model="ackForm.acknowledgment_note"
                        placeholder="e.g. Noted, we've spoken with them at home…"
                        class="min-h-[90px] resize-none"
                    />
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="outline" @click="$emit('update:open', false)">
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        :disabled="ackForm.processing"
                    >
                        <Loader2 v-if="ackForm.processing" class="mr-1.5 h-4 w-4 animate-spin" />
                        <CheckCheck v-else class="mr-1.5 h-4 w-4" />
                        Confirm Acknowledgment
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { acknowledge as commAcknowledge } from '@/routes/school/student-management/academic-students/communications';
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
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { CheckCheck, Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Entry {
    uuid: string;
    body: string;
}

const props = defineProps<{
    open: boolean;
    entry: Entry | null;
    enrollmentUuid: string;
}>();

const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const ackForm = useForm({ acknowledgment_note: '' });

watch(
    () => props.open,
    (v) => {
        if (!v) {
            ackForm.reset();
            ackForm.clearErrors();
        }
    },
);

function submit() {
    if (!props.entry) return;
    ackForm.patch(
        commAcknowledge.url({
            academic_student: props.enrollmentUuid,
            communication: props.entry.uuid,
        }),
        {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        },
    );
}
</script>

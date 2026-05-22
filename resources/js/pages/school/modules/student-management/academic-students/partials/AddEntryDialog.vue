<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>New Communication Entry</DialogTitle>
                <DialogDescription>
                    Writing to
                    <strong>{{ studentName }}</strong>'s communication book.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- Type picker -->
                <div class="space-y-2">
                    <Label>Type <span class="text-destructive">*</span></Label>
                    <div class="grid grid-cols-5 gap-2">
                        <button
                            v-for="t in typeOptions"
                            :key="t.value"
                            type="button"
                            :class="[
                                'flex flex-col items-center gap-1.5 rounded-xl border py-2.5 px-1 text-[11px] font-medium transition-all',
                                form.type === t.value
                                    ? typeActiveClass(t.value)
                                    : 'border-border bg-card text-muted-foreground hover:bg-accent hover:text-foreground',
                            ]"
                            @click="form.type = t.value"
                        >
                            <component :is="typeIconMap[t.value] ?? MessageSquare" class="h-4 w-4" />
                            {{ t.label }}
                        </button>
                    </div>
                    <p v-if="form.errors.type" class="text-xs text-destructive">{{ form.errors.type }}</p>
                </div>

                <!-- Body -->
                <div class="space-y-2">
                    <Label>Message <span class="text-destructive">*</span></Label>
                    <Textarea
                        v-model="form.body"
                        placeholder="Write your entry here…"
                        class="min-h-[110px] resize-none"
                    />
                    <div class="flex items-start justify-between gap-2">
                        <p v-if="form.errors.body" class="text-xs text-destructive">{{ form.errors.body }}</p>
                        <p class="ml-auto shrink-0 text-xs text-muted-foreground">
                            {{ form.body.length }}/2000
                        </p>
                    </div>
                </div>

                <!-- Requires acknowledgment -->
                <div
                    :class="[
                        'flex items-center justify-between gap-3 rounded-xl border p-3.5 transition-colors',
                        form.requires_acknowledgment
                            ? 'border-primary/30 bg-primary/5'
                            : 'bg-muted/30',
                    ]"
                >
                    <div class="flex items-start gap-2.5">
                        <div
                            :class="[
                                'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg',
                                form.requires_acknowledgment
                                    ? 'bg-primary/10 text-primary'
                                    : 'bg-muted text-muted-foreground',
                            ]"
                        >
                            <CheckCheck class="h-3.5 w-3.5" />
                        </div>
                        <div>
                            <p class="text-sm font-medium leading-none">Requires acknowledgment</p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                The other party must confirm they've read this entry.
                            </p>
                        </div>
                    </div>
                    <Switch v-model:model-value="form.requires_acknowledgment" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="$emit('update:open', false)">
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing || !form.body.trim()">
                        <Loader2 v-if="form.processing" class="mr-1.5 h-4 w-4 animate-spin" />
                        <Plus v-else class="mr-1.5 h-4 w-4" />
                        Add Entry
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store as commStore } from '@/routes/school/student-management/academic-students/communications';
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
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { AlertCircle, CheckCheck, Flag, Lightbulb, Loader2, MessageSquare, Plus, Star } from 'lucide-vue-next';
import { watch } from 'vue';

interface TypeOption {
    value: string;
    label: string;
}

const props = defineProps<{
    open: boolean;
    enrollmentUuid: string;
    studentName: string;
    typeOptions: TypeOption[];
}>();

const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const form = useForm({
    type: 'note',
    body: '',
    requires_acknowledgment: false,
});

watch(
    () => props.open,
    (v) => {
        if (!v) {
            form.reset();
            form.clearErrors();
        }
    },
);

function submit() {
    form.post(commStore.url({ academic_student: props.enrollmentUuid }), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
}

const typeIconMap: Record<string, any> = {
    note: MessageSquare,
    achievement: Star,
    concern: AlertCircle,
    incident: Flag,
    reminder: Lightbulb,
};

const typeActiveClassMap: Record<string, string> = {
    note: 'border-slate-400 bg-slate-100 text-slate-700 dark:bg-slate-800 dark:border-slate-500 dark:text-slate-200',
    achievement: 'border-amber-400 bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:border-amber-500 dark:text-amber-200',
    concern: 'border-orange-400 bg-orange-100 text-orange-700 dark:bg-orange-900/60 dark:border-orange-500 dark:text-orange-200',
    incident: 'border-red-400 bg-red-100 text-red-700 dark:bg-red-900/60 dark:border-red-500 dark:text-red-200',
    reminder: 'border-blue-400 bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:border-blue-500 dark:text-blue-200',
};

function typeActiveClass(type: string): string {
    return typeActiveClassMap[type] ?? typeActiveClassMap.note;
}
</script>

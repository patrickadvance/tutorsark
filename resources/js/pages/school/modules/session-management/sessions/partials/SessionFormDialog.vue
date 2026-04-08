<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{ session ? 'Edit Academic Session' : 'New Academic Session' }}</DialogTitle>
                <DialogDescription>
                    {{ session ? 'Update session details.' : 'Create a new academic year session.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="session-dialog-form" @submit.prevent="submit" class="space-y-4">

                <!-- Name -->
                <div class="space-y-2">
                    <Label for="dialog-name">Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="dialog-name"
                        v-model="form.name"
                        type="text"
                        placeholder="e.g. 2026 Full-Time Cohort A"
                        :class="{ 'border-destructive': form.errors.name }"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="dialog-description">Description</Label>
                    <Textarea
                        id="dialog-description"
                        v-model="form.description"
                        placeholder="Optional notes about this session…"
                        rows="2"
                        :class="{ 'border-destructive': form.errors.description }"
                    />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>

                <!-- Year + Batch -->
                <div :class="multipleAcademicSessions ? 'grid grid-cols-2 gap-4' : ''">
                    <!-- Year -->
                    <div class="space-y-2">
                        <Label for="dialog-year">Academic Year <span class="text-destructive">*</span></Label>
                        <template v-if="session">
                            <div class="border-input bg-muted/50 flex h-9 items-center rounded-md border px-3 text-sm">
                                {{ session.year }}
                            </div>
                            <p class="text-muted-foreground text-xs">Cannot be changed.</p>
                        </template>
                        <template v-else>
                            <Input
                                id="dialog-year"
                                v-model.number="form.year"
                                type="number"
                                min="2000"
                                max="2100"
                                :class="{ 'border-destructive': form.errors.year }"
                                required
                            />
                            <p v-if="form.errors.year" class="text-sm text-destructive">{{ form.errors.year }}</p>
                        </template>
                    </div>

                    <!-- Batch (only when multiple sessions are allowed) -->
                    <div v-if="multipleAcademicSessions" class="space-y-2">
                        <Label for="dialog-batch">Batch <span class="text-destructive">*</span></Label>
                        <Input
                            id="dialog-batch"
                            v-model="form.batch"
                            type="text"
                            maxlength="1"
                            placeholder="A"
                            class="uppercase"
                            :class="{ 'border-destructive': form.errors.batch }"
                            @input="form.batch = (form.batch as string).toUpperCase().replace(/[^A-Z]/g, '')"
                            required
                        />
                        <p v-if="form.errors.batch" class="text-sm text-destructive">{{ form.errors.batch }}</p>
                    </div>
                </div>

                <!-- Code preview -->
                <div class="bg-muted/50 rounded-lg border px-4 py-3">
                    <p class="text-muted-foreground mb-1 text-xs font-medium uppercase tracking-wide">Session code preview</p>
                    <span class="font-mono text-lg font-semibold tracking-widest">{{ codePreview }}</span>
                </div>

                <!-- Max Terms -->
                <div class="space-y-2">
                    <Label for="dialog-max-terms">Maximum Terms <span class="text-destructive">*</span></Label>
                    <Input
                        id="dialog-max-terms"
                        v-model.number="form.max_terms"
                        type="number"
                        min="1"
                        max="10"
                        :class="{ 'border-destructive': form.errors.max_terms }"
                        required
                    />
                    <p class="text-xs text-muted-foreground">How many terms are allowed in this session (1–10).</p>
                    <p v-if="form.errors.max_terms" class="text-sm text-destructive">{{ form.errors.max_terms }}</p>
                </div>

                <!-- Admission Window -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="dialog-admission-opens">Admission Opens At</Label>
                        <Input
                            id="dialog-admission-opens"
                            v-model="form.admission_opens_at"
                            type="datetime-local"
                            :class="{ 'border-destructive': form.errors.admission_opens_at }"
                        />
                        <p v-if="form.errors.admission_opens_at" class="text-sm text-destructive">{{ form.errors.admission_opens_at }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="dialog-admission-closes">Admission Closes At</Label>
                        <Input
                            id="dialog-admission-closes"
                            v-model="form.admission_closes_at"
                            type="datetime-local"
                            :class="{ 'border-destructive': form.errors.admission_closes_at }"
                        />
                        <p v-if="form.errors.admission_closes_at" class="text-sm text-destructive">{{ form.errors.admission_closes_at }}</p>
                    </div>
                </div>

            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)" :disabled="form.processing">
                    Cancel
                </Button>
                <Button type="submit" form="session-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ session ? 'Update Session' : 'Create Session' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/session-management/sessions';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface AcademicSession {
    uuid: string;
    name: string;
    description?: string;
    year: number;
    batch?: string;
    code?: string;
    status: string;
    max_terms: number;
    admission_opens_at?: string | null;
    admission_closes_at?: string | null;
}

const props = defineProps<{
    open: boolean;
    session?: AcademicSession | null;
    multipleAcademicSessions: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    name:                props.session?.name ?? '',
    description:         props.session?.description ?? '',
    year:                props.session?.year ?? new Date().getFullYear(),
    batch:               props.session?.batch ?? 'A',
    max_terms:           props.session?.max_terms ?? 3,
    admission_opens_at:  props.session?.admission_opens_at ?? '',
    admission_closes_at: props.session?.admission_closes_at ?? '',
});

watch(
    () => [props.open, props.session],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.name                = props.session?.name ?? '';
            form.description         = props.session?.description ?? '';
            form.year                = props.session?.year ?? new Date().getFullYear();
            form.batch               = props.session?.batch ?? 'A';
            form.max_terms           = props.session?.max_terms ?? 3;
            form.admission_opens_at  = props.session?.admission_opens_at ?? '';
            form.admission_closes_at = props.session?.admission_closes_at ?? '';
        }
    },
    { deep: true },
);

const codePreview = computed(() => {
    if (props.multipleAcademicSessions) {
        return `${form.year} / ${form.batch || '?'}`;
    }
    return `${form.year} / ${Number(form.year) + 1}`;
});

const submit = () => {
    if (props.session) {
        form.put(update.url({ session: props.session.uuid }), {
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

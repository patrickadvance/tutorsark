<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ term ? 'Edit Term' : 'Add Term' }}</DialogTitle>
                <DialogDescription>
                    {{ term ? 'Update term details for' : 'Add a new term to' }}
                    <span class="font-medium text-foreground">{{ session.name }}</span>
                </DialogDescription>
            </DialogHeader>

            <form id="term-dialog-form" @submit.prevent="submit" class="space-y-4">
                <!-- Term Name combobox -->
                <div class="space-y-2">
                    <Label for="dialog-name">Term Name <span class="text-destructive">*</span></Label>
                    <Combobox
                        :model-value="form.name"
                        allow-custom-value
                        @update:model-value="(v) => { if (v !== null) form.name = String(v) }"
                    >
                        <ComboboxAnchor class="relative w-full">
                            <ComboboxInput
                                id="dialog-name"
                                :model-value="form.name"
                                placeholder="e.g. First Term, Semester 1…"
                                :class="['w-full', { 'border-destructive': form.errors.name }]"
                                @input="form.name = ($event.target as HTMLInputElement).value"
                            />
                            <ComboboxTrigger class="absolute right-2 top-1/2 -translate-y-1/2">
                                <ChevronsUpDown class="h-4 w-4 opacity-50" />
                            </ComboboxTrigger>
                        </ComboboxAnchor>
                        <ComboboxList>
                            <ComboboxEmpty>Type a custom term name</ComboboxEmpty>
                            <ComboboxGroup>
                                <ComboboxItem
                                    v-for="suggestion in termNames"
                                    :key="suggestion"
                                    :value="suggestion"
                                >
                                    {{ suggestion }}
                                </ComboboxItem>
                            </ComboboxGroup>
                        </ComboboxList>
                    </Combobox>
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Date range -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="dialog-start">Start Date <span class="text-destructive">*</span></Label>
                        <Input
                            id="dialog-start"
                            v-model="form.start_date"
                            type="date"
                            :class="{ 'border-destructive': form.errors.start_date }"
                            required
                        />
                        <p v-if="form.errors.start_date" class="text-sm text-destructive">{{ form.errors.start_date }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="dialog-end">End Date <span class="text-destructive">*</span></Label>
                        <Input
                            id="dialog-end"
                            v-model="form.end_date"
                            type="date"
                            :min="form.start_date"
                            :class="{ 'border-destructive': form.errors.end_date }"
                            required
                        />
                        <p v-if="form.errors.end_date" class="text-sm text-destructive">{{ form.errors.end_date }}</p>
                    </div>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="dialog-desc">Description</Label>
                    <Textarea
                        id="dialog-desc"
                        v-model="form.description"
                        placeholder="Optional notes…"
                        rows="2"
                    />
                </div>

                <!-- Is Current -->
                <div class="flex items-center justify-between rounded-lg border p-3">
                    <div>
                        <Label class="text-sm font-medium">Set as Current Term</Label>
                        <p class="text-xs text-muted-foreground">Also promotes this session to current.</p>
                    </div>
                    <Switch :checked="isCurrent" @update:checked="(v: boolean) => (isCurrent = v)" />
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="term-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ term ? 'Update Term' : 'Create Term' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/session-management/terms';
import { Combobox, ComboboxAnchor, ComboboxEmpty, ComboboxGroup, ComboboxInput, ComboboxItem, ComboboxList, ComboboxTrigger } from '@/components/ui/combobox';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { ChevronsUpDown, Loader2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface Session {
    id: number;
    uuid: string;
    name: string;
    max_terms: number;
}

interface Term {
    uuid: string;
    name: string;
    academic_session_id: number;
    start_date: string;
    end_date: string;
    description?: string;
    is_current: boolean;
}

const props = defineProps<{
    open: boolean;
    session: Session;
    termNames: string[];
    term?: Term;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    academic_session_id: props.session.id,
    name: props.term?.name ?? '',
    start_date: props.term?.start_date ?? '',
    end_date: props.term?.end_date ?? '',
    description: props.term?.description ?? '',
    is_current: props.term?.is_current ?? false,
});

// Reset / repopulate form whenever the dialog opens or the term changes
watch(
    () => [props.open, props.term],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.academic_session_id = props.session.id;
            form.name        = props.term?.name ?? '';
            form.start_date  = props.term?.start_date ?? '';
            form.end_date    = props.term?.end_date ?? '';
            form.description = props.term?.description ?? '';
            form.is_current  = props.term?.is_current ?? false;
        }
    },
    { deep: true },
);

const isCurrent = computed({
    get: () => form.is_current,
    set: (v: boolean) => { form.is_current = v; },
});

const submit = () => {
    if (props.term) {
        form.put(update.url({ term: props.term.uuid }), {
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url(), {
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

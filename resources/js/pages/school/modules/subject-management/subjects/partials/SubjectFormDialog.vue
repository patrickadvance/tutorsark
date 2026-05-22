<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ subject ? 'Edit Subject' : 'New Subject' }}</DialogTitle>
                <DialogDescription>
                    {{ subject ? 'Update subject details.' : 'Add a new subject to the curriculum.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="subject-dialog-form" class="space-y-4" @submit.prevent="submit">

                <!-- Name -->
                <div class="space-y-2">
                    <Label for="subj-name">Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="subj-name"
                        v-model="form.name"
                        type="text"
                        placeholder="e.g. Mathematics"
                        :class="{ 'border-destructive': form.errors.name }"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Code -->
                <div class="space-y-2">
                    <Label for="subj-code">Code <span class="text-destructive">*</span></Label>
                    <Input
                        id="subj-code"
                        v-model="form.code"
                        type="text"
                        placeholder="e.g. MTH"
                        maxlength="10"
                        :class="{ 'border-destructive': form.errors.code }"
                        required
                    />
                    <p class="text-xs text-muted-foreground">Short unique identifier, max 10 characters.</p>
                    <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                </div>

                <!-- Type -->
                <div class="space-y-2">
                    <Label for="subj-type">Type <span class="text-destructive">*</span></Label>
                    <Select v-model="form.type">
                        <SelectTrigger id="subj-type" :class="{ 'border-destructive': form.errors.type }">
                            <SelectValue placeholder="Select a type" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="t in types" :key="t" :value="t">
                                {{ capitalize(t) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.type" class="text-sm text-destructive">{{ form.errors.type }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="subj-description">Description</Label>
                    <Textarea
                        id="subj-description"
                        v-model="form.description"
                        placeholder="Optional notes about this subject..."
                        :rows="3"
                        :class="{ 'border-destructive': form.errors.description }"
                    />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>

                <!-- Active -->
                <div class="flex items-center space-x-3">
                    <Switch id="subj-is_active" v-model:model-value="form.is_active" />
                    <Label for="subj-is_active">Active</Label>
                </div>

            </form>

            <DialogFooter>
                <Button type="button" variant="outline" :disabled="form.processing" @click="$emit('update:open', false)">
                    Cancel
                </Button>
                <Button type="submit" form="subject-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ subject ? 'Update Subject' : 'Create Subject' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/subject-management/subjects';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Subject {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    type: string;
    is_active: boolean;
}

const props = defineProps<{
    open: boolean;
    subject?: Subject | null;
    types: string[];
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const form = useForm({
    name:        props.subject?.name        ?? '',
    code:        props.subject?.code        ?? '',
    type:        props.subject?.type        ?? 'core',
    description: props.subject?.description ?? '',
    is_active:   props.subject?.is_active   ?? true,
});

watch(
    () => [props.open, props.subject],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.name        = props.subject?.name        ?? '';
            form.code        = props.subject?.code        ?? '';
            form.type        = props.subject?.type        ?? 'core';
            form.description = props.subject?.description ?? '';
            form.is_active   = props.subject?.is_active   ?? true;
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.subject) {
        form.put(update.url({ subject: props.subject.uuid }), {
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

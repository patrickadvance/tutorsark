<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ department ? 'Edit Department' : 'Add Department' }}</DialogTitle>
                <DialogDescription>
                    {{ department ? 'Update department details.' : 'Create a new department.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="department-dialog-form" @submit.prevent="submit" class="space-y-4">
                <!-- Name -->
                <div class="space-y-2">
                    <Label for="dialog-name">Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="dialog-name"
                        v-model="form.name"
                        placeholder="e.g. Mathematics"
                        :class="{ 'border-destructive': form.errors.name }"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Code -->
                <div class="space-y-2">
                    <Label for="dialog-code">Code (3 letters)</Label>
                    <div class="flex items-center gap-2">
                        <Input
                            id="dialog-code"
                            v-model="form.code"
                            placeholder="e.g. MAT"
                            maxlength="3"
                            class="uppercase"
                            :class="{ 'border-destructive': form.errors.code }"
                            :disabled="!!department"
                            @input="sanitizeCode"
                        />
                        <Button
                            v-if="!department"
                            type="button"
                            variant="outline"
                            size="icon"
                            title="Generate code from name"
                            :disabled="!form.name.trim()"
                            @click="generateCode"
                        >
                            <Wand2 class="h-4 w-4" />
                        </Button>
                    </div>
                    <p v-if="department" class="text-xs text-muted-foreground">Code cannot be changed after creation.</p>
                    <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                </div>

                <!-- Status -->
                <div class="space-y-2">
                    <Label for="dialog-status">Status <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="form.status"
                        @update:model-value="(v) => form.status = String(v ?? 'active')"
                    >
                        <SelectTrigger id="dialog-status" :class="{ 'border-destructive': form.errors.status }">
                            <SelectValue placeholder="Select status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                                {{ s.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.status" class="text-sm text-destructive">{{ form.errors.status }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="dialog-desc">Description</Label>
                    <Textarea
                        id="dialog-desc"
                        v-model="form.description"
                        placeholder="Optional description…"
                        rows="3"
                    />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="department-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ department ? 'Update' : 'Create' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/staff-management/departments';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2, Wand2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Department {
    uuid: string;
    name: string;
    code?: string;
    description?: string;
    status: string;
}

interface StatusOption {
    value: string;
    label: string;
}

const props = defineProps<{
    open: boolean;
    statuses: StatusOption[];
    department?: Department;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    name: props.department?.name ?? '',
    code: props.department?.code ?? '',
    description: props.department?.description ?? '',
    status: props.department?.status ?? 'active',
});

// Reset / repopulate when dialog opens or department changes
watch(
    () => [props.open, props.department],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.name = props.department?.name ?? '';
            form.code = props.department?.code ?? '';
            form.description = props.department?.description ?? '';
            form.status = props.department?.status ?? 'active';
        }
    },
    { deep: true },
);

/**
 * Strip non-alpha chars, uppercase, and limit to 3 characters.
 */
const sanitizeCode = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.code = input.value.toUpperCase().replace(/[^A-Z]/g, '').slice(0, 3);
};

/**
 * Generate a 3-letter code from the department name.
 * - 3+ words → first letter of first 3 words
 * - 2 words  → first letter of word1 + first 2 of word2
 * - 1 word   → first 3 letters
 */
const generateCode = () => {
    const words = form.name.trim().split(/\s+/).filter(Boolean);
    let code = '';

    if (words.length >= 3) {
        code = words.slice(0, 3).map(w => w[0]).join('');
    } else if (words.length === 2) {
        code = words[0][0] + words[1].slice(0, 2);
    } else if (words.length === 1) {
        code = words[0].slice(0, 3);
    }

    form.code = code.toUpperCase().replace(/[^A-Z]/g, '').slice(0, 3);
};

const submit = () => {
    if (props.department) {
        form.put(update.url({ department: props.department.uuid }), {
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

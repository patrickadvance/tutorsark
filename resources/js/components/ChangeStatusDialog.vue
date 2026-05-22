<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">
                    <span v-html="description" />
                </DialogDescription>
            </DialogHeader>

            <form id="change-status-form" class="space-y-4" @submit.prevent="submit">
                <!-- Current Status -->
                <div class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm">
                    <span class="text-muted-foreground">Current status:</span>
                    <Badge :variant="resolveVariant(currentStatus)">
                        {{ currentStatusLabel }}
                    </Badge>
                </div>

                <!-- New Status -->
                <div class="space-y-2">
                    <Label for="change-status-select">New Status <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="form.status"
                        @update:model-value="(v) => form.status = String(v)"
                    >
                        <SelectTrigger id="change-status-select" :class="{ 'border-destructive': form.errors.status }">
                            <SelectValue placeholder="Select a status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="s in availableStatuses"
                                :key="s.value"
                                :value="s.value"
                            >
                                {{ s.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.status" class="text-sm text-destructive">{{ form.errors.status }}</p>
                </div>

                <!-- Reason -->
                <div class="space-y-2">
                    <Label for="change-status-reason">Reason</Label>
                    <Textarea
                        id="change-status-reason"
                        v-model="form.reason"
                        placeholder="Optional reason for the status change…"
                        rows="3"
                        :class="{ 'border-destructive': form.errors.reason }"
                    />
                    <p v-if="form.errors.reason" class="text-sm text-destructive">{{ form.errors.reason }}</p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button
                    type="submit"
                    form="change-status-form"
                    :disabled="form.processing || !form.status || form.status === currentStatus"
                    :variant="isDestructiveStatus ? 'destructive' : 'default'"
                >
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Update Status
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

export interface StatusOption {
    value: string;
    label: string;
    /** Badge variant for this status. Falls back to 'outline' if not provided. */
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    /** Whether selecting this status should show a destructive submit button. */
    destructive?: boolean;
}

const props = withDefaults(defineProps<{
    open: boolean;
    /** The PATCH endpoint URL to submit the status change to. */
    submitUrl: string;
    /** Current status value of the entity. */
    currentStatus: string;
    /** Available status options. */
    statuses: StatusOption[];
    /** Dialog title. */
    title?: string;
    /** Dialog description (supports HTML). */
    description?: string;
    /** HTTP method to use for the submission. */
    method?: 'patch' | 'put' | 'post';
    /** Optionally pre-select a status when opening. */
    initialStatus?: string;
}>(), {
    title: 'Change Status',
    method: 'patch',
});

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    status: '',
    reason: '',
});

/** Statuses excluding the current one. */
const availableStatuses = computed(() =>
    props.statuses.filter(s => s.value !== props.currentStatus),
);

/** Human-readable label for the current status. */
const currentStatusLabel = computed(() => {
    const s = props.statuses.find(opt => opt.value === props.currentStatus);
    return s?.label ?? props.currentStatus ?? '—';
});

/** Whether the submit button should be destructive. */
const isDestructiveStatus = computed(() => {
    const selected = props.statuses.find(s => s.value === form.status);
    return selected?.destructive ?? false;
});

/** Resolve badge variant for a given status value. */
const resolveVariant = (status: string) => {
    const s = props.statuses.find(opt => opt.value === status);
    return s?.variant ?? 'outline';
};

/** Reset form when dialog opens. */
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.reset();
            form.clearErrors();
            form.status = props.initialStatus ?? '';
            form.reason = '';
        }
    },
);

const submit = () => {
    if (!props.submitUrl) return;

    form[props.method](props.submitUrl, {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};
</script>

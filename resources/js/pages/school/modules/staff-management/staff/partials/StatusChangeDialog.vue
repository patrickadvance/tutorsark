<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>Change Staff Status</DialogTitle>
                <DialogDescription>
                    Update the status for <strong>{{ staffProfile?.user?.name ?? 'this staff member' }}</strong>.
                </DialogDescription>
            </DialogHeader>

            <form id="status-change-form" @submit.prevent="submit" class="space-y-4">
                <!-- Current Status -->
                <div class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm">
                    <span class="text-muted-foreground">Current status:</span>
                    <Badge :variant="statusVariant(staffProfile?.status ?? '')">
                        {{ currentStatusLabel }}
                    </Badge>
                </div>

                <!-- New Status -->
                <div class="space-y-2">
                    <Label for="dialog-new-status">New Status <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="form.status"
                        @update:model-value="(v) => form.status = String(v)"
                    >
                        <SelectTrigger id="dialog-new-status" :class="{ 'border-destructive': form.errors.status }">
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
                    <Label for="dialog-reason">Reason</Label>
                    <Textarea
                        id="dialog-reason"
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
                    form="status-change-form"
                    :disabled="form.processing || !form.status || form.status === staffProfile?.status"
                    :variant="isDestructiveStatus ? 'destructive' : 'default'"
                >
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Update Status
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { changeStatus } from '@/routes/school/staff-management/staff-management/staff';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface User {
    id: number;
    name: string;
    email: string;
}

interface StaffProfile {
    uuid: string;
    status: string;
    user?: User;
}

interface SelectOption {
    value: string;
    label: string;
}

const props = defineProps<{
    open: boolean;
    statuses: SelectOption[];
    staffProfile?: StaffProfile;
    /** Optionally pre-select a status when opening */
    initialStatus?: string;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const form = useForm({
    status: '',
    reason: '',
});

// Filter out the current status from selectable options
const availableStatuses = computed(() =>
    props.statuses.filter(s => s.value !== props.staffProfile?.status),
);

const currentStatusLabel = computed(() => {
    const s = props.statuses.find(opt => opt.value === props.staffProfile?.status);
    return s?.label ?? props.staffProfile?.status ?? '—';
});

const isDestructiveStatus = computed(() =>
    ['terminated', 'resigned', 'suspended'].includes(form.status),
);

const statusVariant = (status: string) => {
    const map: Record<string, string> = {
        active: 'default',
        'on-leave': 'secondary',
        suspended: 'destructive',
        terminated: 'outline',
        resigned: 'outline',
    };
    return (map[status] ?? 'outline') as 'default' | 'secondary' | 'destructive' | 'outline';
};

// Reset form when dialog opens or staffProfile changes
watch(
    () => [props.open, props.staffProfile],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.status = props.initialStatus ?? '';
            form.reason = '';
        }
    },
    { deep: true },
);

const submit = () => {
    if (!props.staffProfile) return;

    form.patch(changeStatus.url({ staff: props.staffProfile.uuid }), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};
</script>

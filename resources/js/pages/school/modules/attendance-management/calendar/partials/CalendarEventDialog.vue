<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import { store, update } from '@/routes/school/attendance-management/calendar-events';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';

interface SelectOption {
    value: string;
    label: string;
}

interface CalendarEventItem {
    uuid: string;
    title: string;
    description: string | null;
    date: string;
    end_date: string | null;
    type: string;
    applies_to: string;
    is_half_day: boolean;
    half_day_period: string | null;
    is_recurring: boolean;
    location: string | null;
}

interface Props {
    open: boolean;
    event?: CalendarEventItem | null;
    eventTypes: SelectOption[];
    appliesToOpts: SelectOption[];
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const isEditing = () => !!props.event;

const form = useForm({
    title:           '',
    description:     '',
    date:            '',
    end_date:        '',
    type:            'holiday',
    applies_to:      'all',
    is_half_day:     false,
    half_day_period: '',
    is_recurring:    false,
    location:        '',
});

watch(
    () => [props.open, props.event],
    () => {
        if (!props.open) return;
        form.clearErrors();
        if (props.event) {
            form.title           = props.event.title;
            form.description     = props.event.description ?? '';
            form.date            = props.event.date;
            form.end_date        = props.event.end_date ?? '';
            form.type            = props.event.type;
            form.applies_to      = props.event.applies_to;
            form.is_half_day     = props.event.is_half_day;
            form.half_day_period = props.event.half_day_period ?? '';
            form.is_recurring    = props.event.is_recurring;
            form.location        = props.event.location ?? '';
        } else {
            form.reset();
            form.type       = 'holiday';
            form.applies_to = 'all';
        }
    },
    { immediate: true },
);

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (isEditing()) {
        form.put(update.url({ calendar_event: props.event!.uuid }), options);
    } else {
        form.post(store.url(), options);
    }
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ isEditing() ? 'Edit Event' : 'New Calendar Event' }}</DialogTitle>
                <DialogDescription>
                    {{ isEditing() ? 'Update the event details.' : 'Add a holiday, break or school event to the calendar.' }}
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Title -->
                <div class="space-y-1.5">
                    <Label for="ev-title">Title <span class="text-destructive">*</span></Label>
                    <Input
                        id="ev-title"
                        v-model="form.title"
                        placeholder="e.g. Christmas Break"
                        :class="{ 'border-destructive': form.errors.title }"
                    />
                    <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                </div>

                <!-- Date range -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label for="ev-date">Start Date <span class="text-destructive">*</span></Label>
                        <Input
                            id="ev-date"
                            type="date"
                            v-model="form.date"
                            :class="{ 'border-destructive': form.errors.date }"
                        />
                        <p v-if="form.errors.date" class="text-xs text-destructive">{{ form.errors.date }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="ev-end-date">End Date</Label>
                        <Input
                            id="ev-end-date"
                            type="date"
                            v-model="form.end_date"
                            :min="form.date"
                            :class="{ 'border-destructive': form.errors.end_date }"
                        />
                        <p v-if="form.errors.end_date" class="text-xs text-destructive">{{ form.errors.end_date }}</p>
                    </div>
                </div>

                <!-- Type & Applies To -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label>Type <span class="text-destructive">*</span></Label>
                        <Select v-model="form.type">
                            <SelectTrigger :class="{ 'border-destructive': form.errors.type }">
                                <SelectValue placeholder="Select type" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="t in eventTypes" :key="t.value" :value="t.value">
                                    {{ t.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.type" class="text-xs text-destructive">{{ form.errors.type }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Applies To <span class="text-destructive">*</span></Label>
                        <Select v-model="form.applies_to">
                            <SelectTrigger :class="{ 'border-destructive': form.errors.applies_to }">
                                <SelectValue placeholder="Select audience" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="a in appliesToOpts" :key="a.value" :value="a.value">
                                    {{ a.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.applies_to" class="text-xs text-destructive">{{ form.errors.applies_to }}</p>
                    </div>
                </div>

                <!-- Location -->
                <div class="space-y-1.5">
                    <Label for="ev-location">Location</Label>
                    <Input id="ev-location" v-model="form.location" placeholder="e.g. Main Hall" />
                </div>

                <!-- Flags -->
                <div class="flex flex-col gap-3 sm:flex-row sm:gap-6">
                    <div class="flex items-center gap-2">
                        <Switch
                            id="ev-recurring"
                            v-model="form.is_recurring"
                        />
                        <Label for="ev-recurring">Recurring annually</Label>
                    </div>
                    <div class="flex items-center gap-2">
                        <Switch
                            id="ev-halfday"
                            v-model="form.is_half_day"
                        />
                        <Label for="ev-halfday">Half day</Label>
                    </div>
                </div>

                <!-- Half-day period (conditional) -->
                <div v-if="form.is_half_day" class="space-y-1.5">
                    <Label>Half-day Period <span class="text-destructive">*</span></Label>
                    <Select v-model="form.half_day_period">
                        <SelectTrigger :class="{ 'border-destructive': form.errors.half_day_period }">
                            <SelectValue placeholder="Select period" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="morning">Morning</SelectItem>
                            <SelectItem value="afternoon">Afternoon</SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.half_day_period" class="text-xs text-destructive">
                        {{ form.errors.half_day_period }}
                    </p>
                </div>

                <!-- Description -->
                <div class="space-y-1.5">
                    <Label for="ev-desc">Description</Label>
                    <Textarea
                        id="ev-desc"
                        v-model="form.description"
                        placeholder="Optional notes…"
                        :rows="2"
                        class="resize-none"
                    />
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="emit('update:open', false)" :disabled="form.processing">
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : isEditing() ? 'Save Changes' : 'Create Event' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

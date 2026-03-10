<template>
    <div class="min-h-[200px] space-y-2">
        <div
            v-if="fields.length === 0"
            class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed p-12 text-center text-muted-foreground"
        >
            <MousePointerClick class="mb-2 h-8 w-8" />
            <p class="text-sm font-medium">No fields yet</p>
            <p class="text-xs">Click a component from the palette to add fields.</p>
        </div>

        <div
            v-for="(field, index) in fields"
            :key="field.uuid || index"
            class="group relative cursor-pointer rounded-lg border p-4 transition-all"
            :class="selectedIndex === index ? 'ring-2 ring-primary border-primary bg-accent/30' : 'hover:border-foreground/30'"
            @click="$emit('select-field', index)"
        >
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <GripVertical class="h-4 w-4 text-muted-foreground" />
                    <Badge variant="secondary" class="text-xs">{{ field.input_type?.label || 'Unknown' }}</Badge>
                    <span class="text-sm font-medium">{{ field.label || 'Untitled Field' }}</span>
                    <Badge v-if="field.is_required" variant="destructive" class="text-xs">Required</Badge>
                </div>
                <div class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                    <Button type="button" variant="ghost" size="icon" class="h-7 w-7" :disabled="index === 0" @click.stop="$emit('move-up', index)">
                        <ChevronUp class="h-4 w-4" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="h-7 w-7"
                        :disabled="index === fields.length - 1"
                        @click.stop="$emit('move-down', index)"
                    >
                        <ChevronDown class="h-4 w-4" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="h-7 w-7"
                        title="Duplicate"
                        @click.stop="$emit('duplicate-field', index)"
                    >
                        <Copy class="h-4 w-4" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="h-7 w-7 text-destructive hover:text-destructive"
                        @click.stop="$emit('remove-field', index)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
            </div>

            <!-- Inline field preview -->
            <div class="mt-3 pointer-events-none opacity-60">
                <template v-if="field.input_type?.name === 'textarea'">
                    <textarea
                        disabled
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        rows="2"
                        :placeholder="field.placeholder || field.label"
                    />
                </template>
                <template v-else-if="field.input_type?.name === 'select'">
                    <select disabled class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                        <option>{{ field.placeholder || `Select ${field.label}...` }}</option>
                    </select>
                </template>
                <template v-else-if="field.input_type?.name === 'checkbox'">
                    <div class="flex flex-wrap gap-3">
                        <label
                            v-for="opt in field.options?.length ? field.options : [{ label: 'Option 1', value: '1' }]"
                            :key="opt.value"
                            class="flex items-center gap-1.5 text-sm"
                        >
                            <input type="checkbox" disabled class="rounded border-gray-300" />
                            {{ opt.label }}
                        </label>
                    </div>
                </template>
                <template v-else-if="field.input_type?.name === 'radio'">
                    <div class="flex flex-wrap gap-3">
                        <label
                            v-for="opt in field.options?.length ? field.options : [{ label: 'Option 1', value: '1' }]"
                            :key="opt.value"
                            class="flex items-center gap-1.5 text-sm"
                        >
                            <input type="radio" disabled class="border-gray-300" />
                            {{ opt.label }}
                        </label>
                    </div>
                </template>
                <template v-else-if="field.input_type?.name === 'file'">
                    <div class="flex items-center gap-2 rounded-md border border-dashed p-3 text-sm text-muted-foreground">
                        <Upload class="h-4 w-4" />
                        <span>{{ field.multiple ? 'Choose files...' : 'Choose file...' }}</span>
                    </div>
                </template>
                <template v-else>
                    <input
                        disabled
                        :type="field.input_type?.name === 'number' ? 'number' : 'text'"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        :placeholder="field.placeholder || field.label"
                    />
                </template>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ChevronDown, ChevronUp, Copy, GripVertical, MousePointerClick, Trash2, Upload } from 'lucide-vue-next';

interface Option {
    label: string;
    value: string;
}

interface InputType {
    id: number;
    name: string;
    label: string;
    has_options: boolean;
}

interface BuilderField {
    uuid?: string;
    input_type_id: number;
    input_type?: InputType;
    label: string;
    name: string;
    description: string;
    placeholder: string;
    default_value: string;
    is_required: boolean;
    max_length: number | undefined;
    order: number;
    options: Option[];
    multiple: boolean;
    max_files: number | undefined;
    max_size: number | undefined;
    allowed_types: string[];
}

defineProps<{
    fields: BuilderField[];
    selectedIndex: number | null;
}>();

defineEmits<{
    'select-field': [index: number];
    'move-up': [index: number];
    'move-down': [index: number];
    'remove-field': [index: number];
    'duplicate-field': [index: number];
}>();
</script>

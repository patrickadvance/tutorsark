<template>
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="space-y-2">
            <h2 class="text-2xl font-bold">{{ title || 'Untitled Form' }}</h2>
            <p v-if="description" class="text-muted-foreground">{{ description }}</p>
        </div>

        <div v-if="fields.length === 0" class="rounded-lg border-2 border-dashed p-8 text-center text-muted-foreground">
            <p>No fields to preview. Add fields using the Visual Builder.</p>
        </div>

        <div v-for="(field, index) in fields" :key="index" class="space-y-2">
            <Label>
                {{ field.label || 'Untitled Field' }}
                <span v-if="field.is_required" class="text-destructive">*</span>
            </Label>

            <template v-if="field.input_type?.name === 'textarea'">
                <Textarea :placeholder="field.placeholder || field.label" rows="3" />
            </template>

            <template v-else-if="field.input_type?.name === 'select'">
                <Select>
                    <SelectTrigger>
                        <SelectValue :placeholder="field.placeholder || `Select ${field.label}...`" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="opt in field.options" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                    </SelectContent>
                </Select>
            </template>

            <template v-else-if="field.input_type?.name === 'checkbox'">
                <div class="space-y-2">
                    <div v-for="opt in field.options" :key="opt.value" class="flex items-center gap-2">
                        <input type="checkbox" class="rounded border-gray-300" />
                        <span class="text-sm">{{ opt.label }}</span>
                    </div>
                </div>
            </template>

            <template v-else-if="field.input_type?.name === 'radio'">
                <div class="space-y-2">
                    <div v-for="opt in field.options" :key="opt.value" class="flex items-center gap-2">
                        <input type="radio" :name="`preview_${index}`" class="border-gray-300" />
                        <span class="text-sm">{{ opt.label }}</span>
                    </div>
                </div>
            </template>

            <template v-else-if="field.input_type?.name === 'file'">
                <Input type="file" :multiple="field.multiple" />
            </template>

            <template v-else-if="field.input_type?.name === 'date'">
                <Input type="date" :placeholder="field.placeholder" />
            </template>

            <template v-else-if="field.input_type?.name === 'number'">
                <Input type="number" :placeholder="field.placeholder || field.label" />
            </template>

            <template v-else>
                <Input :type="field.input_type?.name || 'text'" :placeholder="field.placeholder || field.label" />
            </template>

            <p v-if="field.description" class="text-xs text-muted-foreground">{{ field.description }}</p>
        </div>

        <div v-if="fields.length > 0">
            <Button type="button" disabled>Submit (Preview)</Button>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';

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
    title: string;
    description: string;
    fields: BuilderField[];
}>();
</script>

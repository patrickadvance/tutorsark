<!-- eslint-disable vue/no-mutating-props -->
<template>
    <Card>
        <CardHeader>
            <CardTitle class="text-base">Field Configuration</CardTitle>
            <CardDescription>Configure the selected field's properties.</CardDescription>
        </CardHeader>
        <CardContent class="space-y-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="space-y-2">
                    <Label>Label</Label>
                    <Input v-model="field.label" placeholder="Field label" @input="autoGenerateName" />
                    <p v-if="getError('label')" class="text-sm text-destructive">{{ getError('label') }}</p>
                </div>
                <div class="space-y-2">
                    <Label>Name</Label>
                    <Input v-model="field.name" placeholder="field_name" @input="nameEdited = true" />
                    <p class="text-xs text-muted-foreground">Used as the field identifier.</p>
                    <p v-if="getError('name')" class="text-sm text-destructive">{{ getError('name') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <div class="space-y-2">
                    <Label>Placeholder</Label>
                    <Input v-model="field.placeholder" placeholder="Placeholder text..." />
                </div>
                <div v-if="defaultValueType !== 'hidden'" class="space-y-2">
                    <Label>Default Value</Label>
                    <!-- Select / Radio → dropdown of current options -->
                    <template v-if="defaultValueType === 'select'">
                        <Select :model-value="field.default_value || '__none__'" @update:model-value="(v) => { field.default_value = (v as string) === '__none__' ? '' : (v as string); }">
                            <SelectTrigger>
                                <SelectValue placeholder="None" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__none__">None</SelectItem>
                                <SelectItem v-for="opt in field.options" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </template>
                    <!-- Checkbox → tick which options are default -->
                    <template v-else-if="defaultValueType === 'checkbox'">
                        <div class="flex flex-wrap gap-3 pt-1">
                            <label
                                v-for="opt in field.options"
                                :key="opt.value"
                                class="flex items-center gap-1.5 text-sm cursor-pointer"
                            >
                                <input
                                    type="checkbox"
                                    :value="opt.value"
                                    :checked="defaultCheckboxValues.includes(opt.value)"
                                    class="rounded border-gray-300"
                                    @change="toggleDefaultCheckbox(opt.value)"
                                />
                                {{ opt.label }}
                            </label>
                        </div>
                        <p v-if="!field.options?.length" class="text-xs text-muted-foreground">Add options above first.</p>
                    </template>
                    <!-- Textarea -->
                    <Textarea v-else-if="defaultValueType === 'textarea'" v-model="field.default_value" rows="2" placeholder="Default value..." />
                    <!-- Number -->
                    <Input v-else-if="defaultValueType === 'number'" v-model="field.default_value" type="number" placeholder="0" />
                    <!-- Date / Time / DateTime -->
                    <Input v-else-if="defaultValueType === 'date'" v-model="field.default_value" type="date" />
                    <Input v-else-if="defaultValueType === 'time'" v-model="field.default_value" type="time" />
                    <Input v-else-if="defaultValueType === 'datetime-local'" v-model="field.default_value" type="datetime-local" />
                    <!-- Email / URL / Password / Text -->
                    <Input v-else v-model="field.default_value" :type="defaultValueType" placeholder="Default value..." />
                </div>
            </div>

            <div class="space-y-2">
                <Label>Help Text</Label>
                <Textarea v-model="field.description" placeholder="Help text shown below the field..." rows="2" />
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="flex items-center space-x-2">
                    <Switch v-model:model-value="field.is_required" />
                    <Label>Required</Label>
                </div>
                <div v-if="showMaxLength" class="space-y-2">
                    <Label>Max Length</Label>
                    <Input v-model.number="field.max_length" type="number" min="1" placeholder="No limit" />
                </div>
            </div>

            <!-- Options (for select, radio, checkbox) -->
            <div v-if="field.input_type?.has_options" class="space-y-3">
                <div class="flex items-center justify-between">
                    <Label>Options</Label>
                    <Button type="button" variant="outline" size="sm" @click="addOption">
                        <Plus class="mr-1 h-3 w-3" /> Add Option
                    </Button>
                </div>
                <div v-for="(opt, i) in field.options" :key="i" class="flex items-center gap-2">
                    <Input v-model="opt.label" placeholder="Label" class="flex-1" />
                    <Input v-model="opt.value" placeholder="Value" class="flex-1" />
                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8 shrink-0" @click="removeOption(i)">
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
                <p v-if="!field.options?.length" class="text-sm text-muted-foreground">No options added yet.</p>
            </div>

            <!-- File settings -->
            <div v-if="field.input_type?.name === 'file'" class="space-y-4">
                <Separator />
                <h4 class="text-sm font-medium">File Settings</h4>
                <div class="flex items-center space-x-2">
                    <Switch v-model:model-value="field.multiple" />
                    <Label>Allow multiple files</Label>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <Label>Max Files</Label>
                        <Input v-model.number="field.max_files" type="number" min="1" max="20" />
                    </div>
                    <div class="space-y-2">
                        <Label>Max Size (KB)</Label>
                        <Input v-model.number="field.max_size" type="number" min="1" />
                    </div>
                </div>
                <div class="space-y-2">
                    <Label>Allowed Types</Label>
                    <div class="flex flex-wrap gap-2">
                        <label v-for="type in allowedFileTypes" :key="type" class="flex items-center space-x-1.5 text-sm">
                            <input type="checkbox" :checked="field.allowed_types?.includes(type)" class="rounded border-gray-300" @change="toggleFileType(type)" />
                            <span>{{ type }}</span>
                        </label>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>

<script setup lang="ts">
/* eslint-disable vue/no-mutating-props */
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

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

const props = defineProps<{
    field: BuilderField;
    fieldIndex: number;
    errors: Record<string, string>;
}>();

const allowedFileTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'zip', 'rar'];

const nameEdited = ref(!!props.field.uuid);

const showMaxLength = computed(() => {
    const name = props.field.input_type?.name;
    return ['text', 'textarea', 'email', 'url', 'password'].includes(name ?? '');
});

const defaultValueType = computed(() => {
    const name = props.field.input_type?.name ?? 'text';
    if (name === 'file') return 'hidden';
    if (name === 'select' || name === 'radio') return 'select';
    if (name === 'checkbox') return 'checkbox';
    if (name === 'textarea') return 'textarea';
    if (name === 'number') return 'number';
    if (name === 'date') return 'date';
    if (name === 'time') return 'time';
    if (name === 'datetime' || name === 'datetime-local') return 'datetime-local';
    if (name === 'email') return 'email';
    if (name === 'url') return 'url';
    return 'text';
});

// For checkbox default values stored as comma-separated string
const defaultCheckboxValues = computed(() =>
    props.field.default_value ? props.field.default_value.split(',').map((v) => v.trim()).filter(Boolean) : [],
);

const toggleDefaultCheckbox = (value: string) => {
    const current = defaultCheckboxValues.value.slice();
    const idx = current.indexOf(value);
    if (idx >= 0) current.splice(idx, 1);
    else current.push(value);
    props.field.default_value = current.join(',');
};

const getError = (key: string) => props.errors[`fields.${props.fieldIndex}.${key}`];

const slugify = (s: string) =>
    s
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_|_$/g, '');

const autoGenerateName = () => {
    if (!nameEdited.value) {
        props.field.name = slugify(props.field.label);
    }
};

const addOption = () => {
    if (!props.field.options) props.field.options = [];
    props.field.options.push({ label: '', value: '' });
};

const removeOption = (index: number) => {
    props.field.options.splice(index, 1);
};

const toggleFileType = (type: string) => {
    if (!props.field.allowed_types) props.field.allowed_types = [];
    const idx = props.field.allowed_types.indexOf(type);
    if (idx >= 0) props.field.allowed_types.splice(idx, 1);
    else props.field.allowed_types.push(type);
};
</script>

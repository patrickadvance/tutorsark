<template>
    <SchoolLayout container :title="`${form.title} — Field Builder`" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Field Builder</h2>
                <p class="text-muted-foreground">Design fields for <strong>{{ form.title }}</strong></p>
            </div>
            <div class="flex items-center gap-2">
                <Link :href="formsEdit.url({ form: form.uuid })">
                    <Button variant="outline"><Settings class="mr-2 h-4 w-4" />Form Settings</Button>
                </Link>
                <Button :disabled="fieldsForm.processing" @click="save">
                    <Loader2 v-if="fieldsForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    <Save v-else class="mr-2 h-4 w-4" />
                    Save Fields
                </Button>
            </div>
        </div>

        <Card>
            <CardHeader class="pb-0">
                <Tabs default-value="builder" class="w-full">
                    <TabsList class="w-full">
                        <TabsTrigger value="builder" class="flex-1">Visual Builder</TabsTrigger>
                        <TabsTrigger value="preview" class="flex-1">Preview</TabsTrigger>
                    </TabsList>

                    <CardContent class="px-0 pt-6">
                        <TabsContent value="builder" class="mt-0">
                            <div class="grid grid-cols-6 gap-4">
                                <div class="col-span-1">
                                    <ComponentsPalette 
                                        :input-types="inputTypes" 
                                        @add-component="addField" 
                                    />
                                </div>
                                <div class="col-span-3 space-y-4">
                                    <FormBuilderCanvas
                                        :fields="fieldsForm.fields"
                                        :selected-index="selectedFieldIndex"
                                        @select-field="selectedFieldIndex = $event"
                                        @move-up="moveFieldUp"
                                        @move-down="moveFieldDown"
                                        @remove-field="removeField"
                                        @duplicate-field="duplicateField"
                                    />
                                </div>
                                <div class="col-span-2 space-y-4">
                                    <FieldConfigurationPanel
                                        v-if="selectedField"
                                        :field="selectedField"
                                        :field-index="selectedFieldIndex!"
                                        :errors="fieldsForm.errors"
                                    />
                                </div>
                            </div>
                        </TabsContent>
                        <TabsContent value="preview" class="mt-0">
                            <FormPreview :title="form.title" :description="form.description ?? ''" :fields="fieldsForm.fields" />
                        </TabsContent>
                    </CardContent>
                </Tabs>
            </CardHeader>
        </Card>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { show as formsShow, edit as formsEdit } from '@/routes/school/form-management/forms';
import { sync } from '@/routes/school/form-management/forms/fields';
import ComponentsPalette from '@/components/form-management/ComponentsPalette.vue';
import FieldConfigurationPanel from '@/components/form-management/FieldConfigurationPanel.vue';
import FormBuilderCanvas from '@/components/form-management/FormBuilderCanvas.vue';
import FormPreview from '@/components/form-management/FormPreview.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2, Save, Settings } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface InputType {
    id: number;
    name: string;
    label: string;
    has_options: boolean;
}

interface Option {
    label: string;
    value: string;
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

interface Props {
    form: { uuid: string; title: string; description?: string };
    fields: BuilderField[];
    inputTypes: InputType[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Forms', href: '/form-management/forms' },
    { title: props.form.title, href: formsShow.url({ form: props.form.uuid }) },
    { title: 'Field Builder', href: '#' },
]);

const selectedFieldIndex = ref<number | null>(null);

const buildFieldsList = (): BuilderField[] => {
    return props.fields.map((f) => ({
        uuid: f.uuid,
        input_type_id: f.input_type_id,
        input_type: f.input_type,
        label: f.label || '',
        name: f.name || '',
        description: f.description || '',
        placeholder: f.placeholder || '',
        default_value: f.default_value || '',
        is_required: f.is_required ?? false,
        max_length: f.max_length ?? undefined,
        order: f.order ?? 0,
        options: f.options || [],
        multiple: f.multiple ?? false,
        max_files: f.max_files ?? undefined,
        max_size: f.max_size ?? undefined,
        allowed_types: f.allowed_types || []
    }));
};

const fieldsForm = useForm({
    fields: buildFieldsList()
});

const selectedField = computed(() =>
    selectedFieldIndex.value !== null ? fieldsForm.fields[selectedFieldIndex.value] : null,
);

const addField = (type: InputType) => {
    fieldsForm.fields.push({
        input_type_id: type.id,
        input_type: type,
        label: '',
        name: '',
        description: '',
        placeholder: '',
        default_value: '',
        is_required: false,
        max_length: undefined,
        order: fieldsForm.fields.length,
        options: [],
        multiple: false,
        max_files: undefined,
        max_size: undefined,
        allowed_types: []
    });
    selectedFieldIndex.value = fieldsForm.fields.length - 1;
};

const removeField = (index: number) => {
    fieldsForm.fields.splice(index, 1);
    if (selectedFieldIndex.value === index) {
        selectedFieldIndex.value = null;
    } else if (selectedFieldIndex.value !== null && selectedFieldIndex.value > index) {
        selectedFieldIndex.value--;
    }
};

const moveFieldUp = (index: number) => {
    if (index <= 0) return;
    const temp = fieldsForm.fields[index];
    fieldsForm.fields.splice(index, 1);
    fieldsForm.fields.splice(index - 1, 0, temp);
    if (selectedFieldIndex.value === index) selectedFieldIndex.value = index - 1;
    else if (selectedFieldIndex.value === index - 1) selectedFieldIndex.value = index;
};

const duplicateField = (index: number) => {
    const original = fieldsForm.fields[index];
    const copy = { ...original, uuid: undefined, options: original.options.map((o) => ({ ...o })) };
    fieldsForm.fields.splice(index + 1, 0, copy);
    selectedFieldIndex.value = index + 1;
};

const moveFieldDown = (index: number) => {
    if (index >= fieldsForm.fields.length - 1) return;
    const temp = fieldsForm.fields[index];
    fieldsForm.fields.splice(index, 1);
    fieldsForm.fields.splice(index + 1, 0, temp);
    if (selectedFieldIndex.value === index) selectedFieldIndex.value = index + 1;
    else if (selectedFieldIndex.value === index + 1) selectedFieldIndex.value = index;
};

const save = () => {
    fieldsForm.transform((data) => ({
        fields: data.fields.map((field: any, index: number) => {
                const { input_type: _it, ...rest } = field;
                void _it;
                return { ...rest, order: index };
            })
    }));
    fieldsForm.put(sync.url({ form: props.form.uuid }), { preserveScroll: true });
};
</script>

<template>
    <SchoolLayout container :title="isEditing ? 'Edit Form' : 'New Form'" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ isEditing ? 'Edit Form' : 'New Form' }}</h2>
                <p class="text-muted-foreground">{{ isEditing ? 'Configure form settings' : 'Create a new form' }}</p>
            </div>
            <div class="flex items-center gap-2">
                <Link v-if="isEditing" :href="fieldsIndex.url({ form: form!.uuid! })">
                    <Button variant="outline"><LayoutList class="mr-2 h-4 w-4" />Manage Fields</Button>
                </Link>
                <template v-if="!isEditing">
                    <Button :disabled="formData.processing" @click="saveForm('draft')">
                        <Loader2 v-if="formData.processing" class="mr-2 h-4 w-4 animate-spin" />
                        <Save v-else class="mr-2 h-4 w-4" />Save
                    </Button>
                </template>
                <Button v-else :disabled="formData.processing" @click="saveForm()">
                    <Loader2 v-if="formData.processing" class="mr-2 h-4 w-4 animate-spin" />
                    <Save v-else class="mr-2 h-4 w-4" />
                    Save
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6">
            <!-- Left Column -->
            <div class="space-y-4">
                <!-- Basic Information -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Basic Information</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="title">Title <span class="text-destructive">*</span></Label>
                            <Input id="title" v-model="formData.title" placeholder="e.g. Student Registration" />
                            <p v-if="formData.errors.title" class="text-sm text-destructive">{{ formData.errors.title }}</p>
                        </div>
                        <div class="space-y-2">
                            <Label for="description">Description</Label>
                            <Textarea id="description" v-model="formData.description" placeholder="A brief description..." rows="3" />
                            <p v-if="formData.errors.description" class="text-sm text-destructive">{{ formData.errors.description }}</p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Settings -->
                <Card v-if="Object.keys(availableSettings).length > 0">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Settings</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div v-for="(setting, key) in availableSettings" :key="key" class="space-y-2">
                            <Label>{{ formatLabel(key as string) }}</Label>
                            <Textarea
                                v-if="setting.type === 'textarea'"
                                v-model="formData.settings[key as string]"
                                rows="2"
                                :placeholder="setting.default || ''"
                            />
                            <Input
                                v-else-if="setting.type === 'url'"
                                v-model="formData.settings[key as string]"
                                type="url"
                                placeholder="https://example.com"
                            />
                            <Select v-else-if="setting.type === 'select' && setting.options" v-model="formData.settings[key as string]">
                                <SelectTrigger>
                                    <SelectValue :placeholder="setting.default || 'Select...'" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="(label, opt) in (setting.options as Record<string, string>)" :key="opt" :value="(opt as string)">{{ label }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <Input v-else v-model="formData.settings[key as string]" type="text" />
                            <p v-if="formData.errors[`settings.${key}`]" class="text-sm text-destructive">{{ formData.errors[`settings.${key}`] }}</p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right Column -->
            <div class="space-y-4">
                <!-- Form Behavior -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Form Behavior</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="flex items-center justify-between">
                            <Label class="text-sm">Required</Label>
                            <Switch v-model:model-value="formData.required" />
                        </div>
                        <div class="flex items-center justify-between">
                            <Label class="text-sm">Require Authentication</Label>
                            <Switch v-model:model-value="formData.requires_authentication" />
                        </div>
                        <div class="flex items-center justify-between">
                            <Label class="text-sm">Allow Multiple Submissions</Label>
                            <Switch v-model:model-value="formData.allow_multiple_submissions" />
                        </div>
                        <div class="flex items-center justify-between">
                            <Label class="text-sm">Email Notifications</Label>
                            <Switch v-model:model-value="formData.send_email_notification" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-sm">Max Submissions</Label>
                            <Input v-model.number="(formData as any).max_submissions" type="number" min="1" placeholder="Unlimited" />
                        </div>
                    </CardContent>
                </Card>

                <!-- Scheduling -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Scheduling</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label>Opens At</Label>
                            <Input v-model="formData.opens_at" type="datetime-local" />
                        </div>
                        <div class="space-y-2">
                            <Label>Closes At</Label>
                            <Input v-model="formData.closes_at" type="datetime-local" />
                            <p v-if="formData.errors.closes_at" class="text-sm text-destructive">{{ formData.errors.closes_at }}</p>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { LayoutList, Loader2, Save } from 'lucide-vue-next';
import { computed } from 'vue';
import { type BreadcrumbItem } from '@/types';
import { store, update } from '@/routes/school/form-management/forms';
import { index as fieldsIndex } from '@/routes/school/form-management/forms/fields';

interface SettingDefinition {
    type: string;
    default?: string | null;
    options?: Record<string, string>;
}

interface FormItem {
    uuid?: string;
    title: string;
    description?: string;
    status: string;
    requires_authentication: boolean;
    allow_multiple_submissions: boolean;
    send_email_notification: boolean;
    required: boolean;
    opens_at?: string;
    closes_at?: string;
    max_submissions?: number | null;
    settings?: Record<string, string>;
}

interface Props {
    form?: FormItem;
    inputTypes?: unknown[];
    availableSettings: Record<string, SettingDefinition>;
}

const props = withDefaults(defineProps<Props>(), {
    form: () => ({}) as FormItem
});

const isEditing = computed(() => !!props.form?.uuid);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Forms', href: '/form-management/forms' },
    { title: isEditing.value ? 'Edit Form' : 'New Form', href: '#' },
]);

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1).replace(/_/g, ' ');
const formatLabel = (key: string) => capitalize(key.replace(/_/g, ' '));

const buildSettingsDefaults = () => {
    const settings: Record<string, string> = {};
    for (const [key, def] of Object.entries(props.availableSettings)) {
        settings[key] = props.form?.settings?.[key] ?? def.default ?? '';
    }
    return settings;
};

const formData = useForm({
    title: props.form?.title || '',
    description: props.form?.description || '',
    status: props.form?.status || 'draft',
    requires_authentication: props.form?.requires_authentication ?? false,
    allow_multiple_submissions: props.form?.allow_multiple_submissions ?? false,
    send_email_notification: props.form?.send_email_notification ?? false,
    required: props.form?.required ?? false,
    opens_at: props.form?.opens_at || '',
    closes_at: props.form?.closes_at || '',
    max_submissions: props.form?.max_submissions ?? null,
    settings: buildSettingsDefaults()
});

const saveForm = (status?: string) => {
    if (status) formData.status = status;
    if (isEditing.value) {
        formData.put(update.url({ form: props.form!.uuid! }), { preserveScroll: true });
    } else {
        formData.post(store.url(), { preserveScroll: true });
    }
};
</script>


<template>
    <PublicLayout :title="form.title">
        <div class="mx-auto max-w-2xl">
            <!-- Form Header -->
            <div class="mb-6 rounded-lg bg-background p-8 shadow-sm border">
                <h1 class="mb-2 text-3xl font-bold tracking-tight">{{ form.title }}</h1>
                <p v-if="form.description" class="text-muted-foreground">{{ form.description }}</p>

                <!-- Availability Info -->
                <div v-if="form.opens_at || form.closes_at || form.max_submissions" class="mt-4 rounded-lg bg-blue-50 p-4 dark:bg-blue-950/20">
                    <div class="flex items-center gap-2">
                        <Info class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                        <span class="text-sm font-medium text-blue-900 dark:text-blue-300">Form Information</span>
                    </div>
                    <div class="mt-2 space-y-1 text-sm text-blue-700 dark:text-blue-400">
                        <p v-if="form.opens_at">Available from: {{ formatDate(form.opens_at) }}</p>
                        <p v-if="form.closes_at">Available until: {{ formatDate(form.closes_at) }}</p>
                        <p v-if="form.max_submissions">Maximum submissions: {{ form.max_submissions }}</p>
                    </div>
                </div>
            </div>

            <!-- Success State -->
            <div v-if="submitted" class="rounded-lg border border-green-200 bg-green-50 p-8 shadow-sm dark:bg-green-950/20 dark:border-green-800">
                <div class="flex items-start gap-4">
                    <CheckCircle class="h-8 w-8 shrink-0 text-green-600 dark:text-green-400" />
                    <div>
                        <h2 class="text-xl font-semibold text-green-900 dark:text-green-200">Submitted Successfully!</h2>
                        <p class="mt-1 text-green-700 dark:text-green-300">
                            {{ form.settings?.success_message ?? 'Thank you for your submission. We will review it shortly.' }}
                        </p>
                        <p v-if="referenceCode" class="mt-3 font-mono text-sm font-semibold text-green-800 dark:text-green-200">
                            Reference Code: {{ referenceCode }}
                        </p>
                        <a
                            v-if="referenceCode"
                            :href="trackIndex.url({ query: { reference_code: referenceCode } })"
                            class="mt-4 inline-flex items-center gap-1.5 rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800 dark:bg-green-600 dark:hover:bg-green-700 transition-colors"
                        >
                            <Search class="h-4 w-4" />
                            Track Your Submission
                        </a>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div v-else class="rounded-lg bg-background p-8 shadow-sm border">
                <!-- Auth Notice -->
                <div v-if="form.requires_authentication && !$page.props.auth.user" class="mb-6 rounded-lg bg-yellow-50 p-4 dark:bg-yellow-950/20">
                    <div class="flex items-center gap-2">
                        <AlertTriangle class="h-4 w-4 text-yellow-600 dark:text-yellow-400" />
                        <p class="text-sm text-yellow-800 dark:text-yellow-300">
                            You must be
                            <a href="/login" class="underline hover:no-underline">logged in</a>
                            to submit this form.
                        </p>
                    </div>
                </div>

                <!-- Error Flash -->
                <div v-if="$page.props.flash.error" class="mb-6 rounded-lg bg-destructive/10 p-4 text-sm text-destructive">
                    {{ $page.props.flash.error }}
                </div>

                <form @submit.prevent="submitForm" class="space-y-6">
                    <!-- Anonymous submitter info -->
                    <template v-if="!form.requires_authentication">
                        <div class="space-y-2">
                            <Label for="anon_name">Your Name</Label>
                            <Input
                                id="anon_name"
                                v-model="formData.name"
                                placeholder="Enter your name"
                                :class="{ 'border-destructive': formData.errors.name }"
                            />
                            <p v-if="formData.errors.name" class="text-sm text-destructive">{{ formData.errors.name }}</p>
                        </div>
                        <div class="space-y-2">
                            <Label for="anon_email">Your Email</Label>
                            <Input
                                id="anon_email"
                                v-model="formData.email"
                                type="email"
                                placeholder="Enter your email"
                                :class="{ 'border-destructive': formData.errors.email }"
                            />
                            <p v-if="formData.errors.email" class="text-sm text-destructive">{{ formData.errors.email }}</p>
                        </div>
                        <Separator />
                    </template>

                    <!-- Dynamic Fields -->
                    <div v-for="field in form.fields" :key="field.uuid" class="space-y-2">
                        <Label :for="'field_' + field.id">
                            {{ field.label }}
                            <span v-if="field.is_required" class="text-destructive">*</span>
                        </Label>
                        <p v-if="field.description" class="text-xs text-muted-foreground">{{ field.description }}</p>

                        <!-- Text / Email / Tel / URL / Password / Color -->
                        <Input
                            v-if="isTextLike(field)"
                            :id="'field_' + field.id"
                            v-model="formData.responses[field.id]"
                            :type="field.input_type?.name ?? 'text'"
                            :placeholder="field.placeholder || ''"
                            :maxlength="field.max_length || undefined"
                            :class="{ 'border-destructive': formData.errors[`responses.${field.id}`] }"
                        />

                        <!-- Textarea -->
                        <Textarea
                            v-else-if="field.input_type?.name === 'textarea'"
                            :id="'field_' + field.id"
                            v-model="formData.responses[field.id]"
                            :placeholder="field.placeholder || ''"
                            :maxlength="field.max_length || undefined"
                            rows="4"
                            :class="{ 'border-destructive': formData.errors[`responses.${field.id}`] }"
                        />

                        <!-- Number / Range -->
                        <Input
                            v-else-if="field.input_type?.name === 'number' || field.input_type?.name === 'range'"
                            :id="'field_' + field.id"
                            v-model="formData.responses[field.id]"
                            :type="field.input_type.name"
                            :placeholder="field.placeholder || ''"
                            :class="{ 'border-destructive': formData.errors[`responses.${field.id}`] }"
                        />

                        <!-- Date / Time / DateTime-local -->
                        <Input
                            v-else-if="isDateLike(field)"
                            :id="'field_' + field.id"
                            v-model="formData.responses[field.id]"
                            :type="field.input_type!.name"
                            :class="{ 'border-destructive': formData.errors[`responses.${field.id}`] }"
                        />

                        <!-- Select -->
                        <Select v-else-if="field.input_type?.name === 'select'" v-model="formData.responses[field.id]">
                            <SelectTrigger :class="{ 'border-destructive': formData.errors[`responses.${field.id}`] }">
                                <SelectValue :placeholder="field.placeholder || 'Select...'" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="opt in field.options" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <!-- Radio -->
                        <div v-else-if="field.input_type?.name === 'radio'" class="space-y-2">
                            <label
                                v-for="opt in field.options"
                                :key="opt.value"
                                class="flex items-center gap-2 text-sm cursor-pointer"
                            >
                                <input
                                    type="radio"
                                    :name="'field_' + field.id"
                                    :value="opt.value"
                                    v-model="formData.responses[field.id]"
                                    class="rounded-full border-border"
                                />
                                <span>{{ opt.label }}</span>
                            </label>
                        </div>

                        <!-- Checkbox -->
                        <div v-else-if="field.input_type?.name === 'checkbox'" class="space-y-2">
                            <label
                                v-for="opt in field.options"
                                :key="opt.value"
                                class="flex items-center gap-2 text-sm cursor-pointer"
                            >
                                <input
                                    type="checkbox"
                                    :value="opt.value"
                                    :checked="Array.isArray(formData.responses[field.id]) && formData.responses[field.id].includes(opt.value)"
                                    @change="toggleCheckbox(field.id, opt.value)"
                                    class="rounded border-border"
                                />
                                <span>{{ opt.label }}</span>
                            </label>
                        </div>

                        <!-- File -->
                        <div v-else-if="field.input_type?.name === 'file'">
                            <label
                                :for="'field_' + field.id"
                                class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-border p-6 text-center transition-colors hover:border-primary/50"
                                :class="{ 'border-destructive': formData.errors[`responses.${field.id}`] }"
                            >
                                <Paperclip class="mb-2 h-6 w-6 text-muted-foreground" />
                                <span class="text-sm text-muted-foreground">
                                    <span class="font-medium text-primary">Click to upload</span>
                                    {{ field.multiple ? ' files' : ' a file' }}
                                </span>
                                <span v-if="field.allowed_types?.length" class="mt-1 text-xs text-muted-foreground">
                                    Allowed: {{ field.allowed_types.join(', ').toUpperCase() }}
                                </span>
                                <span v-if="field.max_size" class="text-xs text-muted-foreground">
                                    Max {{ (field.max_size / 1024).toFixed(0) }} KB per file
                                </span>
                                <input
                                    :id="'field_' + field.id"
                                    type="file"
                                    class="hidden"
                                    :multiple="field.multiple"
                                    :accept="field.allowed_types?.map((t: string) => '.' + t).join(',')"
                                    @change="handleFileChange(field.id, $event)"
                                />
                            </label>
                            <!-- Selected file list -->
                            <ul v-if="selectedFiles[field.id]?.length" class="mt-2 space-y-1">
                                <li
                                    v-for="(file, i) in selectedFiles[field.id]"
                                    :key="i"
                                    class="flex items-center justify-between rounded-md border bg-muted/40 px-3 py-1.5 text-sm"
                                >
                                    <span class="flex items-center gap-1.5 truncate">
                                        <Paperclip class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                                        <span class="truncate">{{ file.name }}</span>
                                        <span class="shrink-0 text-xs text-muted-foreground">({{ (file.size / 1024).toFixed(1) }} KB)</span>
                                    </span>
                                    <button type="button" class="ml-2 shrink-0 text-muted-foreground hover:text-destructive" @click="removeFile(field.id, i)">
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <!-- Hidden -->
                        <Input
                            v-else-if="field.input_type?.name === 'hidden'"
                            type="hidden"
                            v-model="formData.responses[field.id]"
                        />

                        <!-- Fallback -->
                        <Input
                            v-else
                            :id="'field_' + field.id"
                            v-model="formData.responses[field.id]"
                            :placeholder="field.placeholder || ''"
                        />

                        <p v-if="formData.errors[`responses.${field.id}`]" class="text-sm text-destructive">
                            {{ formData.errors[`responses.${field.id}`] }}
                        </p>
                    </div>

                    <!-- Submit -->
                    <div class="flex justify-end pt-4">
                        <Button
                            type="submit"
                            :disabled="formData.processing || (form.requires_authentication && !$page.props.auth.user)"
                            class="px-8"
                        >
                            <Loader2 v-if="formData.processing" class="mr-2 h-4 w-4 animate-spin" />
                            {{ formData.processing ? 'Submitting...' : 'Submit Form' }}
                        </Button>
                    </div>
                </form>
        </div>
        </div>
    </PublicLayout>
</template>

<script setup lang="ts">
import { submit as publicSubmit } from '@/routes/school/form-management/forms/public';
import { trackIndex } from '@/actions/App/Modules/Universal/FormManagement/Https/Controllers/FormSubmissionController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { usePage, useForm } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle, Info, Loader2, Paperclip, Search, X } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';

interface InputType {
    id: number;
    name: string;
    label: string;
}

interface Option {
    label: string;
    value: string;
}

interface FieldItem {
    id: number;
    uuid: string;
    label: string;
    name: string;
    description?: string;
    placeholder?: string;
    default_value?: string;
    is_required: boolean;
    max_length?: number;
    multiple?: boolean;
    allowed_types?: string[];
    max_size?: number;
    max_files?: number;
    options?: Option[];
    input_type?: InputType;
}

interface FormData {
    uuid: string;
    slug: string;
    title: string;
    description?: string;
    requires_authentication: boolean;
    allow_multiple_submissions: boolean;
    opens_at?: string;
    closes_at?: string;
    max_submissions?: number;
    settings?: { success_message?: string; redirect_url?: string };
    fields: FieldItem[];
}

const props = defineProps<{ form: FormData }>();
const page = usePage();

const submitted = ref(false);
const referenceCode = ref<string | null>(null);

const textLikeTypes = ['text', 'email', 'tel', 'url', 'password', 'color'];
const dateLikeTypes = ['date', 'time', 'datetime-local'];
const isTextLike = (field: FieldItem) => textLikeTypes.includes(field.input_type?.name ?? 'text');
const isDateLike = (field: FieldItem) => dateLikeTypes.includes(field.input_type?.name ?? '');

const buildInitialResponses = () => {
    const responses: Record<number, any> = {};
    for (const field of props.form.fields) {
        responses[field.id] = field.input_type?.name === 'checkbox' ? [] : (field.default_value ?? '');
    }
    return responses;
};

// Files are tracked separately so Inertia can detect File objects and send multipart
const selectedFiles = reactive<Record<number, File[]>>({});

const formData = useForm<Record<string, any>>({
    responses: buildInitialResponses(),
    name: '',
    email: '',
    metadata: {},
});

const toggleCheckbox = (fieldId: number, value: string) => {
    const arr = formData.responses[fieldId] as string[];
    const idx = arr.indexOf(value);
    if (idx >= 0) arr.splice(idx, 1);
    else arr.push(value);
};

const handleFileChange = (fieldId: number, event: Event) => {
    const input = event.target as HTMLInputElement;
    if (!input.files) return;
    const incoming = Array.from(input.files);
    if (!selectedFiles[fieldId]) selectedFiles[fieldId] = [];
    // Append for multiple, replace for single
    const field = props.form.fields.find(f => f.id === fieldId);
    selectedFiles[fieldId] = field?.multiple
        ? [...selectedFiles[fieldId], ...incoming]
        : incoming.slice(0, 1);
    input.value = ''; // reset so same file can be re-selected
};

const removeFile = (fieldId: number, index: number) => {
    selectedFiles[fieldId]?.splice(index, 1);
};

const formatDate = (dateStr: string) =>
    new Date(dateStr).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });

const submitForm = () => {
    formData
        .transform((data) => {
            // Merge selected files into responses so Inertia sends multipart/form-data
            const responses = { ...data.responses };
            for (const [fieldId, files] of Object.entries(selectedFiles)) {
                if (files.length > 0) {
                    const id = Number(fieldId);
                    const field = props.form.fields.find(f => f.id === id);
                    responses[id] = field?.multiple ? files : files[0];
                }
            }
            return { ...data, responses };
        })
        .post(publicSubmit.url({ form: props.form.uuid }), {
            onSuccess: () => {
                submitted.value = true;
                referenceCode.value = page.props.flash.reference_code ?? null;
                if (props.form.settings?.redirect_url) {
                    window.location.href = props.form.settings.redirect_url;
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            onError: () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
        });
};

// Also detect success via flash if page is visited after redirect
watch(
    () => page.props.flash.success,
    (val) => {
        if (val) {
            submitted.value = true;
            referenceCode.value = page.props.flash.reference_code ?? null;
        }
    },
    { immediate: true },
);
</script>

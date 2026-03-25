<template>
    <div class="space-y-4">
        <div
            v-for="req in requirements"
            :key="req.uuid"
            class="rounded-xl border bg-card p-4 shadow-sm"
        >
            <!-- Requirement header -->
            <div class="mb-3 flex items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <p class="text-sm font-semibold">{{ req.name }}</p>
                        <span
                            v-if="req.is_required"
                            class="rounded-full bg-destructive/10 px-2 py-0.5 text-xs font-medium text-destructive"
                        >Required</span>
                        <span
                            v-else
                            class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                        >Optional</span>
                    </div>
                    <p v-if="req.description" class="mt-0.5 text-xs text-muted-foreground">{{ req.description }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <template v-if="req.accepted_types?.length">
                            Accepted: {{ req.accepted_types.join(', ') }} ·
                        </template>
                        <template v-if="req.max_size_kb">
                            Max {{ formatSize(req.max_size_kb * 1024) }}
                        </template>
                        <template v-if="req.allow_multiple">
                            · Multiple files allowed
                        </template>
                    </p>
                </div>
            </div>

            <!-- File input -->
            <label
                :for="`doc_input_${req.uuid}`"
                class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed px-4 py-5 text-center transition-colors hover:border-primary/50 hover:bg-primary/5"
                :class="selectedFiles(req.uuid).length > 0 ? 'border-primary/40 bg-primary/5' : 'border-border'"
            >
                <input
                    :id="`doc_input_${req.uuid}`"
                    type="file"
                    class="sr-only"
                    :multiple="req.allow_multiple"
                    :accept="req.accepted_types?.join(',') ?? undefined"
                    @change="onFileChange(req.uuid, $event)"
                />

                <!-- No file selected -->
                <template v-if="selectedFiles(req.uuid).length === 0">
                    <Upload class="mb-2 h-6 w-6 text-muted-foreground" />
                    <p class="text-sm font-medium">
                        {{ req.allow_multiple ? 'Choose files' : 'Choose a file' }}
                    </p>
                    <p class="text-xs text-muted-foreground">or drag & drop</p>
                </template>

                <!-- Files selected -->
                <template v-else>
                    <div class="w-full space-y-1">
                        <div
                            v-for="(f, idx) in selectedFiles(req.uuid)"
                            :key="idx"
                            class="flex items-center justify-between rounded-lg bg-background px-3 py-1.5 text-left shadow-sm"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <FileCheck class="h-4 w-4 shrink-0 text-primary" />
                                <span class="truncate text-xs font-medium">{{ f.name }}</span>
                            </div>
                            <span class="ml-2 shrink-0 text-xs text-muted-foreground">{{ formatSize(f.size) }}</span>
                        </div>
                        <p class="text-xs text-primary">Click to change</p>
                    </div>
                </template>
            </label>

            <!-- Validation error -->
            <p v-if="fileError(req.uuid)" class="mt-1.5 text-xs text-destructive">
                {{ fileError(req.uuid) }}
            </p>
        </div>

        <!-- Empty state when no requirements -->
        <div v-if="requirements.length === 0" class="rounded-xl border border-dashed bg-muted/20 py-8 text-center text-sm text-muted-foreground">
            No document requirements for this application.
        </div>
    </div>
</template>

<script setup lang="ts">
import { FileCheck, Upload } from 'lucide-vue-next';
import { computed } from 'vue';

interface DocumentRequirement {
    uuid: string;
    name: string;
    description?: string;
    category: string;
    is_required: boolean;
    allow_multiple: boolean;
    accepted_types?: string[];
    max_size_kb?: number;
}

const props = defineProps<{
    requirements: DocumentRequirement[];
    modelValue: Record<string, File[]>;
    errors?: Record<string, string>;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: Record<string, File[]>];
}>();

const selectedFiles = (uuid: string): File[] => props.modelValue[uuid] ?? [];

const fileError = (uuid: string): string | undefined => {
    // Check errors keyed as document_files.{uuid} or document_files.{uuid}.0
    return props.errors?.[`document_files.${uuid}`] ?? props.errors?.[`document_files.${uuid}.0`];
};

const onFileChange = (uuid: string, event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    emit('update:modelValue', { ...props.modelValue, [uuid]: files });
};

const formatSize = (bytes: number): string => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / 1048576).toFixed(2)} MB`;
};
</script>

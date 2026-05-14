<script setup lang="ts">
import { ref, computed } from 'vue'
import { Paperclip, X, FileText, Image, FileSpreadsheet, Archive } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'

const MAX_FILES = 3
const MAX_BYTES = 5 * 1024 * 1024 // 5 MB

const props = defineProps<{
    modelValue: File[]
    disabled?: boolean
}>()

const emit = defineEmits<{
    'update:modelValue': [files: File[]]
}>()

const fileInput = ref<HTMLInputElement | null>(null)
const dragOver  = ref(false)
const errors    = ref<string[]>([])
const open      = ref(false)

const ACCEPT = '.jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip'

function validate(incoming: File[]): { valid: File[]; errors: string[] } {
    const errs: string[] = []
    const combined = [...props.modelValue, ...incoming]

    if (combined.length > MAX_FILES) {
        errs.push(`Max ${MAX_FILES} files allowed.`)
        return { valid: [], errors: errs }
    }

    const valid: File[] = []
    for (const file of incoming) {
        if (file.size > MAX_BYTES) {
            errs.push(`"${file.name}" exceeds 5 MB.`)
            continue
        }
        const ext = file.name.split('.').pop()?.toLowerCase() ?? ''
        const allowed = ['jpg','jpeg','png','gif','webp','pdf','doc','docx','xls','xlsx','txt','zip']
        if (!allowed.includes(ext)) {
            errs.push(`"${file.name}" is not an allowed file type.`)
            continue
        }
        valid.push(file)
    }
    return { valid, errors: errs }
}

function addFiles(incoming: File[]) {
    const { valid, errors: errs } = validate(incoming)
    errors.value = errs
    if (valid.length) {
        emit('update:modelValue', [...props.modelValue, ...valid])
    }
}

function onInput(e: Event) {
    const files = Array.from((e.target as HTMLInputElement).files ?? [])
    addFiles(files)
    if (fileInput.value) fileInput.value.value = ''
}

function onDrop(e: DragEvent) {
    dragOver.value = false
    if (props.disabled) return
    const files = Array.from(e.dataTransfer?.files ?? [])
    addFiles(files)
}

function remove(index: number) {
    const next = props.modelValue.filter((_, i) => i !== index)
    emit('update:modelValue', next)
    errors.value = []
    if (next.length === 0) open.value = false
}

function humanSize(bytes: number): string {
    if (bytes < 1024)    return `${bytes} B`
    if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`
    return `${(bytes / 1048576).toFixed(2)} MB`
}

function fileIcon(name: string) {
    const ext = name.split('.').pop()?.toLowerCase() ?? ''
    if (['jpg','jpeg','png','gif','webp'].includes(ext)) return Image
    if (['xls','xlsx'].includes(ext)) return FileSpreadsheet
    if (ext === 'zip') return Archive
    return FileText
}

const slotsFilled = computed(() => props.modelValue.length >= MAX_FILES)
</script>

<template>
    <div class="space-y-2">
        <!-- Toggle button -->
        <div class="flex items-center gap-2">
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="h-7 gap-1.5 px-2 text-xs text-muted-foreground hover:text-foreground"
                :disabled="disabled"
                @click="open = !open"
            >
                <Paperclip class="h-3.5 w-3.5" />
                Attach files
                <span
                    v-if="modelValue.length"
                    class="flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold text-primary-foreground"
                >
                    {{ modelValue.length }}
                </span>
            </Button>
        </div>

        <!-- Drop zone (shown when open or when files are attached) -->
        <template v-if="open || modelValue.length">
            <!-- Validation errors -->
            <p v-for="err in errors" :key="err" class="flex items-center gap-1 text-xs text-destructive">
                <X class="h-3 w-3" /> {{ err }}
            </p>

            <!-- Selected files list -->
            <ul v-if="modelValue.length" class="divide-y divide-border rounded-md border">
                <li
                    v-for="(file, i) in modelValue"
                    :key="file.name + i"
                    class="flex items-center gap-2.5 px-3 py-2"
                >
                    <component :is="fileIcon(file.name)" class="size-4 shrink-0 text-muted-foreground" />
                    <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ file.name }}</span>
                    <span class="shrink-0 text-xs text-muted-foreground">{{ humanSize(file.size) }}</span>
                    <button
                        type="button"
                        class="shrink-0 rounded p-0.5 text-muted-foreground hover:text-destructive hover:bg-destructive/10 transition-colors"
                        :disabled="disabled"
                        @click="remove(i)"
                    >
                        <X class="size-3.5" />
                    </button>
                </li>
            </ul>

            <!-- Drop zone -->
            <div
                v-if="!slotsFilled"
                class="relative flex cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed px-4 py-4 text-center transition-colors"
                :class="[
                    disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
                    dragOver
                        ? 'border-primary bg-primary/5'
                        : 'border-border hover:border-primary/50 hover:bg-muted/30',
                ]"
                @click="!disabled && fileInput?.click()"
                @dragover.prevent="dragOver = true"
                @dragleave="dragOver = false"
                @drop.prevent="onDrop"
            >
                <p class="text-xs font-medium text-foreground">
                    {{ dragOver ? 'Drop files here' : 'Click or drag to add files' }}
                </p>
                <p class="text-[11px] text-muted-foreground">
                    Up to {{ MAX_FILES }} files · Max 5 MB each · JPG, PNG, PDF, DOCX, XLSX, TXT, ZIP
                </p>
                <input
                    ref="fileInput"
                    type="file"
                    :accept="ACCEPT"
                    multiple
                    class="sr-only"
                    :disabled="disabled"
                    @change="onInput"
                />
            </div>
        </template>
    </div>
</template>

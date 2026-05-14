<script setup lang="ts">
import { Download, Paperclip } from 'lucide-vue-next'

interface Attachment {
    uuid: string
    original_name: string
    size: number
    mime_type: string
}

const props = defineProps<{
    documents: Attachment[]
    downloadBase: string
}>()

function humanSize(bytes: number): string {
    if (bytes < 1024)    return `${bytes} B`
    if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`
    return `${(bytes / 1048576).toFixed(2)} MB`
}

function downloadUrl(uuid: string): string {
    return `${props.downloadBase}/${uuid}/download`
}
</script>

<template>
    <div v-if="documents.length > 0" class="divide-y divide-border rounded-md border">
        <a
            v-for="doc in documents"
            :key="doc.uuid"
            :href="downloadUrl(doc.uuid)"
            target="_blank"
            rel="noopener"
            class="flex items-center gap-3 px-3 py-2 text-sm hover:bg-muted/50 transition-colors"
        >
            <Paperclip class="size-4 shrink-0 text-muted-foreground" />
            <span class="min-w-0 flex-1 truncate font-medium">{{ doc.original_name }}</span>
            <span class="shrink-0 text-xs text-muted-foreground">{{ humanSize(doc.size) }}</span>
            <Download class="size-4 shrink-0 text-muted-foreground" />
        </a>
    </div>
</template>

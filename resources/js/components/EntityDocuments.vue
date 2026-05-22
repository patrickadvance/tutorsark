<template>
    <Card class="overflow-hidden">
        <!-- Card header -->
        <CardHeader v-if="showHeader" class="border-b bg-muted/30 px-5 py-4">
            <div class="flex items-center justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <FileStack class="h-4 w-4 shrink-0 text-muted-foreground" />
                        {{ title }}
                        <span
                            v-if="documents.length > 0"
                            class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                        >{{ documents.length }}</span>
                    </CardTitle>
                    <CardDescription v-if="description" class="mt-0.5">{{ description }}</CardDescription>
                </div>
                <Button
                    v-if="canManage && canUpload"
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="openUploadFor(null)"
                >
                    <Plus class="mr-1.5 h-3.5 w-3.5" />
                    Upload
                </Button>
            </div>
        </CardHeader>

        <CardContent class="p-0">
            <!-- Empty state -->
            <div
                v-if="groupedDocs.length === 0"
                class="flex flex-col items-center justify-center py-10 text-center text-sm text-muted-foreground"
            >
                <FileStack class="mb-2 h-8 w-8 opacity-30" />
                <p class="font-medium">No documents yet</p>
                <p class="mt-0.5 text-xs">No documents or requirements configured.</p>
            </div>

            <!-- Requirement groups -->
            <template v-else>
                <div
                    v-for="(group, idx) in groupedDocs"
                    :key="group.requirementUuid ?? '__unlinked__'"
                    :class="idx > 0 ? 'border-t' : ''"
                >
                    <!-- Group sub-header -->
                    <div class="flex items-center justify-between bg-muted/20 px-5 py-2.5">
                        <div class="flex items-center gap-2">
                            <FolderOpen class="h-3.5 w-3.5 text-muted-foreground" />
                            <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ group.label }}</span>
                            <span
                                v-if="group.isRequired && group.docs.length === 0"
                                class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-950/40 dark:text-amber-400"
                            >Missing</span>
                            <span
                                v-else-if="group.isRequired"
                                class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400"
                            >Provided</span>
                        </div>
                        <Button
                            v-if="canManage && canUpload && (group.allowMultiple || group.docs.length === 0)"
                            type="button"
                            size="sm"
                            variant="ghost"
                            class="h-7 gap-1 text-xs"
                            @click="openUploadFor(group)"
                        >
                            <Upload class="h-3 w-3" /> Upload
                        </Button>
                    </div>

                    <!-- Document list -->
                    <ul v-if="group.docs.length > 0" class="divide-y">
                        <li
                            v-for="doc in group.docs"
                            :key="doc.uuid"
                            class="flex items-center gap-3 px-5 py-3 text-sm"
                        >
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/5 text-primary">
                                <component :is="fileIcon(doc.extension)" class="h-4 w-4" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ doc.name }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    <span class="uppercase font-medium">{{ doc.extension }}</span>
                                    · {{ doc.human_size }}
                                    <span v-if="doc.uploader"> · {{ doc.uploader.name }}</span>
                                    · {{ formatDate(doc.created_at) }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-1">
                                <a
                                    v-if="isPreviewable(doc.mime_type)"
                                    :href="preview(doc).url"
                                    target="_blank"
                                    class="rounded-md p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground transition-colors"
                                    title="Preview"
                                >
                                    <Eye class="h-3.5 w-3.5" />
                                </a>
                                <a
                                    :href="download(doc).url"
                                    class="rounded-md p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground transition-colors"
                                    title="Download"
                                >
                                    <Download class="h-3.5 w-3.5" />
                                </a>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    class="rounded-md p-1.5 text-muted-foreground hover:bg-destructive/10 hover:text-destructive transition-colors"
                                    title="Delete"
                                    @click="confirmDelete(doc)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </li>
                    </ul>

                    <!-- Empty within group -->
                    <div v-else class="px-5 py-5 text-center text-sm text-muted-foreground">
                        <p>No documents uploaded yet.</p>
                        <p v-if="group.description" class="mt-0.5 text-xs">{{ group.description }}</p>
                    </div>
                </div>
            </template>
        </CardContent>
    </Card>

    <!-- Upload Dialog -->
    <Dialog v-model:open="uploadDialogOpen">
        <DialogScrollContent class="max-w-sm">
            <DialogHeader>
                <DialogTitle>Upload Document</DialogTitle>
                <DialogDescription>Select a file to attach to this record.</DialogDescription>
            </DialogHeader>
            <div class="space-y-4">
                <div class="space-y-1.5">
                    <Label>File <span class="text-destructive">*</span></Label>
                    <input
                        ref="fileInputRef"
                        type="file"
                        class="block w-full rounded-md border px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                        :accept="uploadAccept"
                        @change="onUploadFileChange"
                    />
                    <div v-if="uploadMaxSizeLabel || uploadAccept" class="space-y-0.5 text-xs text-muted-foreground">
                        <p v-if="uploadMaxSizeLabel">Max size: {{ uploadMaxSizeLabel }}</p>
                        <p v-if="uploadAccept">Accepted: {{ uploadAccept }}</p>
                    </div>
                </div>
                <div class="space-y-1.5">
                    <Label>Display Name</Label>
                    <Input v-model="uploadForm.name" placeholder="Leave blank to use filename" />
                </div>
                <div
                    v-if="Object.keys(uploadForm.errors).length > 0"
                    class="rounded-lg border border-destructive/50 bg-destructive/5 p-3 text-xs text-destructive space-y-1"
                >
                    <p v-for="(err, key) in uploadForm.errors" :key="key">{{ err }}</p>
                </div>
            </div>
            <DialogFooter>
                <Button type="button" variant="outline" @click="cancelUpload">Cancel</Button>
                <Button
                    type="button"
                    :disabled="uploadForm.processing || !uploadFile"
                    @click="submitUpload"
                >
                    <Loader2 v-if="uploadForm.processing" class="mr-2 h-3.5 w-3.5 animate-spin" />
                    <Upload v-else class="mr-2 h-3.5 w-3.5" />
                    {{ uploadForm.processing ? 'Uploading…' : 'Upload' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Delete Confirmation -->
    <AlertDialog v-model:open="deleteDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Document?</AlertDialogTitle>
                <AlertDialogDescription>
                    <strong>{{ deletingDoc?.name }}</strong> will be permanently deleted and cannot be recovered.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="executeDelete"
                >
                    Yes, Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { destroy as destroyDoc, download, preview, store as storeDoc } from '@/actions/App/Modules/School/DocumentManagement/Http/Controllers/DocumentController';
import {
    Download,
    Eye,
    File,
    FileImage,
    FileStack,
    FileText,
    FolderOpen,
    Loader2,
    Plus,
    Trash2,
    Upload,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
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

interface Uploader {
    name: string;
}

interface Document {
    id: number;
    uuid: string;
    name: string;
    original_name: string;
    document_requirement_id?: number | null;
    mime_type: string;
    extension: string;
    size: number;
    human_size: string;
    created_at: string;
    uploader?: Uploader | null;
}

interface DocumentRequirement {
    id: number;
    uuid: string;
    name: string;
    description?: string;
    is_required: boolean;
    allow_multiple: boolean;
    accepted_types?: string[] | null;
    max_size_kb?: number | null;
}

interface DocumentGroup {
    requirementId: number | null;
    requirementUuid: string | null;
    label: string;
    description?: string;
    isRequired: boolean;
    allowMultiple: boolean;
    acceptedTypes?: string[] | null;
    maxSizeKb?: number | null;
    docs: Document[];
}

const props = withDefaults(defineProps<{
    documents: Document[];
    requirements: DocumentRequirement[];
    documentableType: string;
    documentableId: number;
    canManage?: boolean;
    canUpload?: boolean;
    showHeader?: boolean;
    title?: string;
    description?: string;
}>(), {
    canManage: false,
    canUpload: true,
    showHeader: true,
    title: 'Documents',
});

// ── Grouping ──────────────────────────────────────────────────────────────────

const groupedDocs = computed((): DocumentGroup[] => {
    const groups: DocumentGroup[] = props.requirements.map((req) => ({
        requirementId:   req.id,
        requirementUuid: req.uuid,
        label:           req.name,
        description:     req.description,
        isRequired:      req.is_required,
        allowMultiple:   req.allow_multiple,
        acceptedTypes:   req.accepted_types ?? null,
        maxSizeKb:       req.max_size_kb ?? null,
        docs:            props.documents.filter((d) => d.document_requirement_id === req.id),
    }));

    // Unlinked docs (not tied to any requirement)
    const unlinked = props.documents.filter((d) => !d.document_requirement_id);
    if (unlinked.length > 0) {
        groups.push({
            requirementId:   null,
            requirementUuid: null,
            label:           'Other Documents',
            isRequired:      false,
            allowMultiple:   true,
            docs:            unlinked,
        });
    }

    return groups;
});

// ── Upload ─────────────────────────────────────────────────────────────────────

const uploadDialogOpen = ref(false);
const uploadingGroup = ref<DocumentGroup | null>(null);
const uploadFile = ref<File | null>(null);
const fileInputRef = ref<HTMLInputElement | null>(null);

const uploadForm = useForm({ name: '', file: null as File | null });

const openUploadFor = (group: DocumentGroup | null) => {
    uploadingGroup.value = group;
    uploadDialogOpen.value = true;
    uploadFile.value = null;
    uploadForm.reset();
    if (fileInputRef.value) fileInputRef.value.value = '';
};

const cancelUpload = () => {
    uploadDialogOpen.value = false;
    uploadingGroup.value = null;
    uploadFile.value = null;
    uploadForm.reset();
    if (fileInputRef.value) fileInputRef.value.value = '';
};

const onUploadFileChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    uploadForm.clearErrors('file');
    if (file && uploadingGroup.value?.maxSizeKb) {
        const maxBytes = uploadingGroup.value.maxSizeKb * 1024;
        if (file.size > maxBytes) {
            const label = uploadingGroup.value.maxSizeKb >= 1024
                ? `${(uploadingGroup.value.maxSizeKb / 1024).toFixed(0)} MB`
                : `${uploadingGroup.value.maxSizeKb} KB`;
            uploadForm.setError('file', `File exceeds the maximum allowed size of ${label}.`);
            uploadFile.value = null;
            return;
        }
    }
    uploadFile.value = file;
};

const submitUpload = () => {
    if (!uploadFile.value) return;

    uploadForm.transform(() => ({
        documentable_type:        props.documentableType,
        documentable_id:          props.documentableId,
        document_requirement_id:  uploadingGroup.value?.requirementUuid ?? null,
        name:                     uploadForm.name || undefined,
        file:                     uploadFile.value,
    })).post(storeDoc().url, {
        forceFormData: true,
        onSuccess: () => cancelUpload(),
    });
};

// ── Delete ──────────────────────────────────────────────────────────────────────

const deleteDialogOpen = ref(false);
const deletingDoc = ref<Document | null>(null);

const confirmDelete = (doc: Document) => {
    deletingDoc.value = doc;
    deleteDialogOpen.value = true;
};

const executeDelete = () => {
    if (!deletingDoc.value) return;
    const uuid = deletingDoc.value.uuid;
    deleteDialogOpen.value = false;
    deletingDoc.value = null;
    router.delete(destroyDoc(uuid).url, { preserveScroll: true });
};

// ── Helpers ──────────────────────────────────────────────────────────────────────

const isPreviewable = (mime: string): boolean =>
    mime.startsWith('image/') || mime === 'application/pdf';

const fileIcon = (ext: string) => {
    if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext)) return FileImage;
    if (['pdf', 'doc', 'docx', 'txt', 'odt'].includes(ext)) return FileText;
    return File;
};

const formatDate = (dateStr: string): string => {
    return new Date(dateStr).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
};

const uploadAccept = computed((): string | undefined => {
    const types = uploadingGroup.value?.acceptedTypes;
    return types && types.length > 0 ? types.join(',') : undefined;
});

const uploadMaxSizeLabel = computed((): string | null => {
    const kb = uploadingGroup.value?.maxSizeKb;
    if (!kb) return null;
    return kb >= 1024 ? `${(kb / 1024).toFixed(0)} MB` : `${kb} KB`;
});
</script>

<template>
    <SchoolLayout container title="Document Requirements" :breadcrumbs="breadcrumbs">
        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Document Requirements</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Define which documents are required for each entity type.
                    </p>
                </div>
                <Button @click="openCreate">
                    <Plus class="mr-2 h-4 w-4" />
                    Add Requirement
                </Button>
            </div>

            <!-- Model type tabs -->
            <Tabs :model-value="currentType" @update:model-value="switchType" class="w-full">
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-1">
                        <TabsList class="h-11 gap-0 bg-transparent p-0">
                            <TabsTrigger
                                v-for="model in modelTypes"
                                :key="model.class"
                                :value="model.class"
                                class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                            >
                                {{ model.label }}
                                <span v-if="model.class === currentType && requirements.length > 0" class="ml-1.5 rounded-full bg-primary/10 px-1.5 py-0.5 text-xs font-medium text-primary">
                                    {{ requirements.length }}
                                </span>
                            </TabsTrigger>
                        </TabsList>
                    </div>

                    <!-- Table -->
                    <div v-if="requirements.length > 0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="w-8 text-center">#</TableHead>
                                    <TableHead>Name</TableHead>
                                    <TableHead>Category</TableHead>
                                    <TableHead class="text-center">Required</TableHead>
                                    <TableHead class="text-center">Multiple</TableHead>
                                    <TableHead>Accepted Types</TableHead>
                                    <TableHead class="text-center">Max Size</TableHead>
                                    <TableHead class="text-center">Active</TableHead>
                                    <TableHead class="text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="req in requirements" :key="req.uuid">
                                    <TableCell class="text-center text-xs text-muted-foreground">{{ req.sort_order }}</TableCell>
                                    <TableCell>
                                        <div>
                                            <p class="font-medium text-sm">{{ req.name }}</p>
                                            <p v-if="req.description" class="text-xs text-muted-foreground mt-0.5 max-w-xs truncate">{{ req.description }}</p>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <Badge variant="secondary" class="capitalize text-xs">{{ req.category }}</Badge>
                                    </TableCell>
                                    <TableCell class="text-center">
                                        <CheckCircle2 v-if="req.is_required" class="mx-auto h-4 w-4 text-emerald-500" />
                                        <Minus v-else class="mx-auto h-4 w-4 text-muted-foreground" />
                                    </TableCell>
                                    <TableCell class="text-center">
                                        <CheckCircle2 v-if="req.allow_multiple" class="mx-auto h-4 w-4 text-emerald-500" />
                                        <Minus v-else class="mx-auto h-4 w-4 text-muted-foreground" />
                                    </TableCell>
                                    <TableCell>
                                        <div v-if="req.accepted_types?.length" class="flex flex-wrap gap-1">
                                            <span
                                                v-for="t in req.accepted_types"
                                                :key="t"
                                                class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                            >{{ t }}</span>
                                        </div>
                                        <span v-else class="text-xs text-muted-foreground">Any</span>
                                    </TableCell>
                                    <TableCell class="text-center text-xs">
                                        <span v-if="req.max_size_kb">{{ req.max_size_kb >= 1024 ? (req.max_size_kb / 1024).toFixed(0) + ' MB' : req.max_size_kb + ' KB' }}</span>
                                        <span v-else class="text-muted-foreground">—</span>
                                    </TableCell>
                                    <TableCell class="text-center">
                                        <CheckCircle2 v-if="req.is_active" class="mx-auto h-4 w-4 text-emerald-500" />
                                        <XCircle v-else class="mx-auto h-4 w-4 text-muted-foreground" />
                                    </TableCell>
                                    <TableCell class="text-right">
                                        <div class="flex justify-end gap-1">
                                            <Button variant="ghost" size="icon" class="h-8 w-8" @click="openEdit(req)">
                                                <Pencil class="h-3.5 w-3.5" />
                                            </Button>
                                            <Button variant="ghost" size="icon" class="h-8 w-8 text-destructive hover:text-destructive" @click="openDelete(req)">
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <div v-else class="flex flex-col items-center justify-center py-12 text-center text-muted-foreground">
                        <FileStack class="mb-3 h-10 w-10 opacity-30" />
                        <p class="font-medium">No requirements defined</p>
                        <p class="mt-1 text-sm">Click "Add Requirement" to define what documents are needed.</p>
                    </div>
                </div>
            </Tabs>
        </div>

        <!-- Create / Edit Dialog -->
        <Dialog v-model:open="formDialog.open">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ formDialog.editing ? 'Edit Requirement' : 'Add Requirement' }}</DialogTitle>
                    <DialogDescription>
                        {{ formDialog.editing ? 'Update the document requirement details.' : 'Define a new document requirement for this entity type.' }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitForm">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <!-- Name -->
                        <div class="sm:col-span-2 space-y-1.5">
                            <Label for="req-name">Name <span class="text-destructive">*</span></Label>
                            <Input id="req-name" v-model="form.name" placeholder="e.g. Birth Certificate" />
                            <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                        </div>

                        <!-- Description -->
                        <div class="sm:col-span-2 space-y-1.5">
                            <Label for="req-desc">Description</Label>
                            <Textarea id="req-desc" v-model="form.description" :rows="2" placeholder="Instructions for applicants…" class="resize-none" />
                        </div>

                        <!-- Category -->
                        <div class="space-y-1.5">
                            <Label>Category <span class="text-destructive">*</span></Label>
                            <Select v-model="form.category">
                                <SelectTrigger>
                                    <SelectValue placeholder="Select category" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="cat in categories" :key="cat.value" :value="cat.value">
                                        {{ cat.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p v-if="form.errors.category" class="text-xs text-destructive">{{ form.errors.category }}</p>
                        </div>

                        <!-- Max size -->
                        <div class="space-y-1.5">
                            <Label for="req-maxsize">Max Size (KB)</Label>
                            <Input id="req-maxsize" type="number" v-model.number="form.max_size_kb" min="1" placeholder="e.g. 2048 for 2 MB" />
                            <p class="text-xs text-muted-foreground">Leave blank for no limit.</p>
                        </div>

                        <!-- Accepted types -->
                        <div class="sm:col-span-2 space-y-1.5">
                            <Label>Accepted File Types</Label>
                            <FileTypeSelect
                                v-model="form.accepted_types"
                                :options="fileTypeOptions"
                            />
                            <p class="text-xs text-muted-foreground">Leave empty to accept any file type.</p>
                        </div>

                        <!-- Toggles -->
                        <div class="sm:col-span-2 flex flex-wrap gap-5 pt-1">
                            <div class="flex items-center gap-2">
                                <Switch id="req-required" v-model:model-value="form.is_required" />
                                <Label for="req-required" class="cursor-pointer">Required</Label>
                            </div>
                            <div class="flex items-center gap-2">
                                <Switch id="req-multiple" v-model:model-value="form.allow_multiple" />
                                <Label for="req-multiple" class="cursor-pointer">Allow Multiple Files</Label>
                            </div>
                            <div v-if="formDialog.editing" class="flex items-center gap-2">
                                <Switch id="req-active" v-model:model-value="form.is_active" />
                                <Label for="req-active" class="cursor-pointer">Active</Label>
                            </div>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="formDialog.open = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving…' : (formDialog.editing ? 'Save Changes' : 'Create Requirement') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation -->
        <AlertDialog v-model:open="deleteDialog.open">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Requirement?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This will permanently delete <strong>{{ deleteDialog.requirement?.name }}</strong> and all
                        documents uploaded against this requirement. This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="confirmDelete"
                    >
                        Yes, Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    FileStack,
    Minus,
    Pencil,
    Plus,
    Trash2,
    XCircle,
} from 'lucide-vue-next';
import { reactive } from 'vue';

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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import FileTypeSelect from '@/components/FileTypeSelect.vue';
import { type BreadcrumbItem } from '@/types';
import { destroy, store, update } from '@/actions/App/Modules/School/DocumentManagement/Http/Controllers/DocumentRequirementController';

interface Requirement {
    uuid: string;
    name: string;
    description?: string;
    category: string;
    is_required: boolean;
    allow_multiple: boolean;
    accepted_types?: string[];
    max_size_kb?: number;
    sort_order: number;
    is_active: boolean;
}

interface ModelType {
    class: string;
    label: string;
}

interface SelectOption {
    value: string;
    label: string;
}

interface FileTypeOption {
    value: string;
    label: string;
}

interface FileTypeGroup {
    group: string;
    options: FileTypeOption[];
}

interface Props {
    requirements: Requirement[];
    modelTypes: ModelType[];
    currentType: string;
    categories: SelectOption[];
    fileTypeOptions: FileTypeGroup[];
}

const props = defineProps<Props>();

const fileTypeOptions = props.fileTypeOptions;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Document Requirements', href: '/document-management/document-requirements' },
];

// ── Model type tab switching ──────────────────────────────────────────────────
const switchType = (type: string | number) => {
    router.get('/document-management/document-requirements', { type: String(type) }, { preserveState: false, replace: true });
};

// ── Create / Edit form ────────────────────────────────────────────────────────
const formDialog = reactive({ open: false, editing: false, uuid: '' });

const form = useForm({
    documentable_type: props.currentType,
    name:              '',
    description:       '',
    category:          'general',
    is_required:       true,
    allow_multiple:    false,
    accepted_types:    [] as string[],
    max_size_kb:       undefined as number | undefined,
    is_active:         true,
});

const openCreate = () => {
    form.reset();
    form.documentable_type = props.currentType;
    form.category           = 'general';
    form.is_required        = true;
    form.allow_multiple     = false;
    form.accepted_types     = [];
    form.is_active          = true;
    formDialog.editing = false;
    formDialog.uuid    = '';
    formDialog.open    = true;
};

const openEdit = (req: Requirement) => {
    form.reset();
    form.documentable_type = props.currentType;
    form.name              = req.name;
    form.description       = req.description ?? '';
    form.category          = req.category;
    form.is_required       = req.is_required;
    form.allow_multiple    = req.allow_multiple;
    form.accepted_types    = [...(req.accepted_types ?? [])];
    form.max_size_kb       = req.max_size_kb ?? undefined;
    form.is_active         = req.is_active;
    formDialog.editing = true;
    formDialog.uuid    = req.uuid;
    formDialog.open    = true;
};

const submitForm = () => {
    if (formDialog.editing) {
        form.put(update({ requirement: formDialog.uuid }).url, {
            preserveScroll: true,
            onSuccess: () => { formDialog.open = false; },
        });
    } else {
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => { formDialog.open = false; },
        });
    }
};

// ── Delete ────────────────────────────────────────────────────────────────────
const deleteDialog = reactive({ open: false, requirement: null as Requirement | null });

const openDelete = (req: Requirement) => {
    deleteDialog.requirement = req;
    deleteDialog.open = true;
};

const confirmDelete = () => {
    if (!deleteDialog.requirement) return;
    router.delete(destroy({ requirement: deleteDialog.requirement.uuid }).url, {
        preserveScroll: true,
        onSuccess: () => { deleteDialog.open = false; deleteDialog.requirement = null; },
    });
};
</script>

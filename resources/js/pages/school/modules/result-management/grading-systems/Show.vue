<template>
    <SchoolLayout container :title="gradingSystem.name" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ gradingSystem.name }}
                    <Badge v-if="gradingSystem.is_system" variant="secondary" class="ml-1.5">System</Badge>
                    <Badge v-else :variant="gradingSystem.is_active ? 'default' : 'secondary'">
                        {{ gradingSystem.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </h2>
                <p class="text-muted-foreground">{{ gradingSystem.description || 'No description provided.' }}</p>
            </div>
            <div v-if="can.update || can.delete || inUse" class="flex gap-2">
                <Button v-if="can.update" variant="outline" @click="openEditDialog">
                    <Edit2 class="mr-2 h-4 w-4" /> Edit
                </Button>
                <TooltipProvider v-if="!can.delete && inUse">
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <span tabindex="0">
                                <Button variant="destructive" disabled class="pointer-events-none opacity-50">
                                    <Trash2 class="mr-2 h-4 w-4" /> Delete
                                </Button>
                            </span>
                        </TooltipTrigger>
                        <TooltipContent>
                            This grading system is assigned to one or more classes and cannot be deleted.
                        </TooltipContent>
                    </Tooltip>
                </TooltipProvider>
                <Button v-else-if="can.delete" variant="destructive" @click="deleteGsDialogOpen = true">
                    <Trash2 class="mr-2 h-4 w-4" /> Delete
                </Button>
            </div>
        </div>

        <!-- ── Edit Grading System Dialog ─────────────────────────── -->
        <Dialog v-model:open="editDialogOpen">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Edit Grading System</DialogTitle>
                    <DialogDescription>Update the grading system details.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div class="space-y-2">
                        <Label for="gs-name">Name <span class="text-destructive">*</span></Label>
                        <Input id="gs-name" v-model="editForm.name"
                            placeholder="e.g. Standard Grading, Junior School"
                            :class="{ 'border-destructive': editForm.errors.name }" />
                        <p v-if="editForm.errors.name" class="text-sm text-destructive">{{ editForm.errors.name }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="gs-desc">Description</Label>
                        <Textarea id="gs-desc" v-model="editForm.description" :rows="3"
                            placeholder="Optional description of when this grading system is used..."
                            :class="{ 'border-destructive': editForm.errors.description }" />
                        <p v-if="editForm.errors.description" class="text-sm text-destructive">{{ editForm.errors.description }}</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <Switch id="gs-active" v-model:model-value="editForm.is_active" />
                        <Label for="gs-active">Active</Label>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="ghost" @click="editDialogOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="editForm.processing">
                            <Loader2 v-if="editForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Update Grading System
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>
        <!-- ── Grade Scales ─────────────────────────────────────────── -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between">
                <div>
                    <CardTitle>Grade Scales</CardTitle>
                    <CardDescription>Define score ranges and their corresponding grades</CardDescription>
                </div>
                <div v-if="scalesLocked" class="flex items-center gap-1.5 text-sm text-muted-foreground">
                    <Lock class="h-4 w-4" /> Scales locked — published results exist
                </div>
                <Button v-if="can.update && !scalesLocked" size="sm" @click="openScaleDialog()">
                    <Plus class="mr-2 h-4 w-4" /> Add Scale
                </Button>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-12">#</TableHead>
                            <TableHead>Grade</TableHead>
                            <TableHead>Min Score</TableHead>
                            <TableHead>Max Score</TableHead>
                            <TableHead>Grade Point</TableHead>
                            <TableHead>Remark</TableHead>
                            <TableHead v-if="can.update && !scalesLocked" class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="gradingSystem.scales.length === 0">
                            <TableCell :colspan="(can.update && !scalesLocked) ? 7 : 6" class="py-10 text-center text-muted-foreground">
                                No grade scales defined yet.<template v-if="can.update && !scalesLocked"> Add your first scale.</template>
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="scale in gradingSystem.scales" :key="scale.uuid">
                            <TableCell class="text-muted-foreground">{{ scale.position }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="font-mono text-base">{{ scale.grade }}</Badge>
                            </TableCell>
                            <TableCell>{{ Number(scale.min_score).toFixed(1) }}</TableCell>
                            <TableCell>{{ Number(scale.max_score).toFixed(1) }}</TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ scale.grade_point != null && scale.grade_point !== '' ? Number(scale.grade_point).toFixed(2) : '—' }}
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{ scale.remark || '—' }}</TableCell>
                            <TableCell v-if="can.update && !scalesLocked" class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" @click="openScaleDialog(scale)">
                                        <Edit2 class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" class="text-red-600 hover:text-red-700" @click="confirmDeleteScale(scale)">
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- ── Scale Dialog ───────────────────────────────────────── -->
        <Dialog v-model:open="scaleDialogOpen">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ editingScale ? 'Edit Scale' : 'Add Grade Scale' }}</DialogTitle>
                    <DialogDescription>
                        Define a grade and its score range.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitScale">
                    <div class="grid grid-cols-2 gap-4">
                        <!-- Grade -->
                        <div class="col-span-2 space-y-2">
                            <Label for="s-grade">Grade <span class="text-destructive">*</span></Label>
                            <Input id="s-grade" v-model="scaleForm.grade" placeholder="e.g. A1, B2, F9" maxlength="10"
                                :class="{ 'border-destructive': scaleForm.errors.grade }" />
                            <p v-if="scaleForm.errors.grade" class="text-sm text-destructive">{{ scaleForm.errors.grade }}</p>
                        </div>
                        <!-- Min score -->
                        <div class="space-y-2">
                            <Label for="s-min">Min Score <span class="text-destructive">*</span></Label>
                            <Input id="s-min" v-model="scaleForm.min_score" type="number" min="0" max="100" step="0.01"
                                :class="{ 'border-destructive': scaleForm.errors.min_score }" />
                            <p v-if="scaleForm.errors.min_score" class="text-sm text-destructive">{{ scaleForm.errors.min_score }}</p>
                        </div>
                        <!-- Max score -->
                        <div class="space-y-2">
                            <Label for="s-max">Max Score <span class="text-destructive">*</span></Label>
                            <Input id="s-max" v-model="scaleForm.max_score" type="number" min="0" max="100" step="0.01"
                                :class="{ 'border-destructive': scaleForm.errors.max_score }" />
                            <p v-if="scaleForm.errors.max_score" class="text-sm text-destructive">{{ scaleForm.errors.max_score }}</p>
                        </div>
                        <!-- Grade Point -->
                        <div class="col-span-2 space-y-2">
                            <Label for="s-gp">
                                Grade Point
                                <span class="ml-1 text-xs text-muted-foreground">(optional, e.g. 4.0 for GPA)</span>
                            </Label>
                            <Input id="s-gp" v-model="scaleForm.grade_point" type="number" min="0" max="10" step="0.01"
                                placeholder="e.g. 4.00"
                                :class="{ 'border-destructive': scaleForm.errors.grade_point }" />
                            <p v-if="scaleForm.errors.grade_point" class="text-sm text-destructive">{{ scaleForm.errors.grade_point }}</p>
                        </div>
                        <!-- Remark -->
                        <div class="col-span-2 space-y-2">
                            <Label for="s-remark">Remark</Label>
                            <Input id="s-remark" v-model="scaleForm.remark" placeholder="e.g. Excellent, Credit, Fail"
                                :class="{ 'border-destructive': scaleForm.errors.remark }" />
                            <p v-if="scaleForm.errors.remark" class="text-sm text-destructive">{{ scaleForm.errors.remark }}</p>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="ghost" @click="scaleDialogOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="scaleForm.processing">
                            <Loader2 v-if="scaleForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                            {{ editingScale ? 'Update Scale' : 'Add Scale' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>

        <!-- ── Delete Scale Confirmation ─────────────────────────── -->
        <AlertDialog v-model:open="deleteDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Scale</AlertDialogTitle>
                    <AlertDialogDescription>
                        Are you sure you want to delete the <strong>{{ scaleToDelete?.grade }}</strong> scale?
                        This cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction class="bg-destructive text-destructive-foreground hover:bg-destructive/90" @click="executeDeleteScale">
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <!-- ── Delete Grading System Confirmation ──────────────── -->
        <AlertDialog v-model:open="deleteGsDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Grading System</AlertDialogTitle>
                    <AlertDialogDescription>
                        Are you sure you want to delete <strong>{{ gradingSystem.name }}</strong>?
                        All associated grade scales will also be removed. This cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction class="bg-destructive text-destructive-foreground hover:bg-destructive/90" @click="executeDeleteGs">
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { update, destroy } from '@/routes/school/result-management/grading-systems';
import {
    store as storeScale,
    update as updateScale,
    destroy as destroyScale,
} from '@/routes/school/result-management/grading-systems/scales';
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
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Edit2, Loader2, Lock, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Scale {
    uuid: string;
    grade: string;
    min_score: number | string;
    max_score: number | string;
    grade_point: number | string | null;
    remark?: string;
    position: number;
}

interface GradingSystem {
    uuid: string;
    name: string;
    description?: string;
    is_active: boolean;
    is_system: boolean;
    scales: Scale[];
}

interface Props {
    gradingSystem: GradingSystem;
    can: {
        update: boolean;
        delete: boolean;
    };
    inUse: boolean;
    scalesLocked: boolean;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Grading Systems', href: '/result-management/grading-systems' },
    { title: props.gradingSystem.name, href: '#' },
]);

// ── Edit grading system dialog ──────────────────────────────────────────

const editDialogOpen = ref(false);

const editForm = useForm({
    name:        props.gradingSystem.name,
    description: props.gradingSystem.description ?? '',
    is_active:   props.gradingSystem.is_active,
});

const openEditDialog = () => {
    editForm.name        = props.gradingSystem.name;
    editForm.description = props.gradingSystem.description ?? '';
    editForm.is_active   = props.gradingSystem.is_active;
    editForm.clearErrors();
    editDialogOpen.value = true;
};

const submitEdit = () => {
    editForm.put(update.url({ grading_system: props.gradingSystem.uuid }), {
        preserveScroll: true,
        onSuccess: ()  => { editDialogOpen.value = false; },
    });
};

// ── Scale dialog ─────────────────────────────────────────────────────────────

const scaleDialogOpen = ref(false);
const editingScale = ref<Scale | null>(null);

const scaleForm = useForm({
    grade:       '',
    min_score:   0 as number | string,
    max_score:   100 as number | string,
    grade_point: '' as number | string,
    remark:      '',
});

const openScaleDialog = (scale?: Scale) => {
    editingScale.value = scale ?? null;
    scaleForm.reset();
    scaleForm.clearErrors();
    if (scale) {
        scaleForm.grade       = scale.grade;
        scaleForm.min_score   = scale.min_score;
        scaleForm.max_score   = scale.max_score;
        scaleForm.grade_point = scale.grade_point ?? '';
        scaleForm.remark      = scale.remark ?? '';
    }
    scaleDialogOpen.value = true;
};

const submitScale = () => {
    if (editingScale.value) {
        scaleForm.put(
            updateScale.url({
                grading_system: props.gradingSystem.uuid,
                grading_scale:  editingScale.value.uuid,
            }),
            {
                preserveScroll: true,
                onSuccess: () => { scaleDialogOpen.value = false; },
            }
        );
    } else {
        scaleForm.post(
            storeScale.url({ grading_system: props.gradingSystem.uuid }),
            {
                preserveScroll: true,
                onSuccess: () => { scaleDialogOpen.value = false; },
            }
        );
    }
};

// ── Delete grading system ──────────────────────────────────────────

const deleteGsDialogOpen = ref(false);

const executeDeleteGs = () => {
    router.delete(destroy.url({ grading_system: props.gradingSystem.uuid }));
};

// ── Delete confirmation (scale) ────────────────────────────────

const deleteDialogOpen = ref(false);
const scaleToDelete = ref<Scale | null>(null);

const confirmDeleteScale = (scale: Scale) => {
    scaleToDelete.value = scale;
    deleteDialogOpen.value = true;
};

const executeDeleteScale = () => {
    if (!scaleToDelete.value) return;
    router.delete(
        destroyScale.url({
            grading_system: props.gradingSystem.uuid,
            grading_scale:  scaleToDelete.value.uuid,
        }),
        { preserveScroll: true }
    );
};
</script>

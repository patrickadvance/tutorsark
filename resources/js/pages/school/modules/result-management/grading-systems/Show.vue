<template>
    <SchoolLayout container :title="gradingSystem.name" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ gradingSystem.name }}</h2>
                <p class="text-muted-foreground">{{ gradingSystem.description || 'No description provided.' }}</p>
            </div>
            <div class="flex gap-2">
                <Link :href="edit.url({ grading_system: gradingSystem.uuid })">
                    <Button variant="outline">
                        <Edit2 class="mr-2 h-4 w-4" /> Edit
                    </Button>
                </Link>
                <Link :href="gsIndex.url()">
                    <Button variant="ghost">Back</Button>
                </Link>
            </div>
        </div>

        <!-- Status badges -->
        <div class="flex gap-2">
            <Badge :variant="gradingSystem.is_active ? 'default' : 'secondary'">
                {{ gradingSystem.is_active ? 'Active' : 'Inactive' }}
            </Badge>
        </div>

        <!-- ── Grade Scales ─────────────────────────────────────────── -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between">
                <div>
                    <CardTitle>Grade Scales</CardTitle>
                    <CardDescription>Define score ranges and their corresponding grades</CardDescription>
                </div>
                <Button size="sm" @click="openScaleDialog()">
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
                                <TableHead>Remark</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="gradingSystem.scales.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No grade scales defined yet. Add your first scale.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="scale in gradingSystem.scales" :key="scale.uuid">
                            <TableCell class="text-muted-foreground">{{ scale.position }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="font-mono text-base">{{ scale.grade }}</Badge>
                            </TableCell>
                            <TableCell>{{ scale.min_score }}</TableCell>
                            <TableCell>{{ scale.max_score }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ scale.remark || '—' }}</TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" @click="openScaleDialog(scale)">
                                        <Edit2 class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" class="text-red-600 hover:text-red-700" @click="deleteScale(scale)">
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
            <DialogContent class="sm:max-w-md">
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
            </DialogContent>
        </Dialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as gsIndex, edit } from '@/routes/school/result-management/grading-systems';
import {
    store as storeScale,
    update as updateScale,
    destroy as destroyScale,
} from '@/routes/school/result-management/grading-systems/scales';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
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
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';

import { Edit2, Loader2, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Scale {
    uuid: string;
    grade: string;
    min_score: number;
    max_score: number;
    remark?: string;
    position: number;
}

interface GradingSystem {
    uuid: string;
    name: string;
    description?: string;
    is_active: boolean;
    scales: Scale[];
}

interface Props {
    gradingSystem: GradingSystem;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Grading Systems', href: '/result-management/grading-systems' },
    { title: props.gradingSystem.name, href: '#' },
]);

// ── Scale dialog ─────────────────────────────────────────────────────────────

const scaleDialogOpen = ref(false);
const editingScale = ref<Scale | null>(null);

const scaleForm = useForm({
    grade:     '',
    min_score: 0,
    max_score: 100,
    remark:    '',
});

const openScaleDialog = (scale?: Scale) => {
    editingScale.value = scale ?? null;
    scaleForm.reset();
    scaleForm.clearErrors();
    if (scale) {
        scaleForm.grade     = scale.grade;
        scaleForm.min_score = scale.min_score;
        scaleForm.max_score = scale.max_score;
        scaleForm.remark    = scale.remark ?? '';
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

const deleteScale = (scale: Scale) => {
    if (confirm(`Delete grade "${scale.grade}"? This cannot be undone.`)) {
        router.delete(
            destroyScale.url({
                grading_system: props.gradingSystem.uuid,
                grading_scale:  scale.uuid,
            }),
            { preserveScroll: true }
        );
    }
};
</script>

<template>
    <SchoolLayout container :title="`${academicClass.name} – Score Types`" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Score Types</h2>
                <p class="text-muted-foreground">Assessment components for {{ academicClass.name }}</p>
            </div>
            <Button @click="openCreate" :disabled="usedScore >= 100">
                <Plus class="mr-2 h-4 w-4" />
                Add Score Type
            </Button>
        </div>

        <!-- Score budget -->
        <Card>
            <CardContent class="p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="flex-1 space-y-1.5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium">Score Budget</span>
                            <span class="tabular-nums text-muted-foreground">
                                <span :class="usedScore >= 100 ? 'font-semibold text-destructive' : 'font-medium text-foreground'">{{ usedScore.toFixed(0) }}</span>
                                <span> / 100 marks</span>
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full transition-all"
                                :class="usedScore >= 100 ? 'bg-destructive' : 'bg-primary'"
                                :style="{ width: `${Math.min(usedScore, 100)}%` }"
                            />
                        </div>
                    </div>
                    <Badge v-if="usedScore >= 100" variant="destructive" class="shrink-0">Budget Full</Badge>
                    <Badge v-else variant="outline" class="shrink-0">{{ (100 - usedScore).toFixed(0) }} marks remaining</Badge>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-16 text-center">#</TableHead>
                            <TableHead class="w-24">Code</TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead class="w-28 text-right">Max Score</TableHead>
                            <TableHead class="w-24 text-center">Status</TableHead>
                            <TableHead class="w-24 text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="scoreTypes.length === 0">
                            <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                                No score types configured yet.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="st in scoreTypes" :key="st.uuid">
                            <TableCell class="text-center text-sm text-muted-foreground">{{ st.position }}</TableCell>
                            <TableCell class="font-mono text-sm font-medium uppercase">{{ st.code }}</TableCell>
                            <TableCell class="font-medium">{{ st.name }}</TableCell>
                            <TableCell class="text-right tabular-nums">{{ st.max_score }}</TableCell>
                            <TableCell class="text-center">
                                <Badge :variant="st.is_active ? 'success' : 'secondary'">
                                    {{ st.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(st)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete" @click="confirmRemove(st)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </SchoolLayout>

    <ScoreTypeFormDialog
        v-model:open="dialogOpen"
        :academic-class="academicClass"
        :score-type="editingScoreType ?? undefined"
        :used-score="usedScore"
    />

    <AlertDialog v-model:open="deleteDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Score Type?</AlertDialogTitle>
                <AlertDialogDescription>
                    <strong>{{ deletingScoreType?.name }}</strong> will be permanently removed. This cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive text-destructive-foreground hover:bg-destructive/90" @click="submitDelete">
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { destroy } from '@/routes/school/class-management/academic-classes/score-types';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import ScoreTypeFormDialog from './partials/ScoreTypeFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { Edit, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface ScoreTypeItem {
    uuid: string;
    name: string;
    code: string;
    max_score: string;
    position: number;
    is_active: boolean;
}

interface AcademicClass {
    uuid: string;
    name: string;
    session: { uuid: string; name: string } | null;
}

interface Props {
    academicClass: AcademicClass;
    scoreTypes: ScoreTypeItem[];
}

const props = defineProps<Props>();

const dialogOpen       = ref(false);
const editingScoreType = ref<ScoreTypeItem | null>(null);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
            href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Score Types', href: '#' },
]);

const openCreate = () => {
    editingScoreType.value = null;
    dialogOpen.value       = true;
};

const openEdit = (st: ScoreTypeItem) => {
    editingScoreType.value = st;
    dialogOpen.value       = true;
};

const deleteDialogOpen  = ref(false);
const deletingScoreType = ref<ScoreTypeItem | null>(null);

const confirmRemove = (st: ScoreTypeItem) => {
    deletingScoreType.value = st;
    deleteDialogOpen.value  = true;
};

const submitDelete = () => {
    if (!deletingScoreType.value) return;
    router.delete(destroy.url({ academic_class: props.academicClass.uuid, score_type: deletingScoreType.value.uuid }), {
        preserveScroll: true,
        onFinish: () => { deletingScoreType.value = null; },
    });
};

const usedScore = computed(() =>
    props.scoreTypes.filter(st => st.is_active).reduce((sum, st) => sum + parseFloat(st.max_score), 0),
);
</script>

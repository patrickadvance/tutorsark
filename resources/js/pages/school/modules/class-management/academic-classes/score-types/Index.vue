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
                                <Badge :variant="st.is_active ? 'default' : 'secondary'">
                                    {{ st.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(st)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete" @click="remove(st)">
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
</template>

<script setup lang="ts">
import { destroy } from '@/routes/school/class-management/academic-classes/score-types';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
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
        href: classesIndex.url({ session: props.academicClass.session?.uuid ?? '' }),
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

const remove = (st: ScoreTypeItem) => {
    if (confirm(`Delete score type "${st.name}"? This cannot be undone.`)) {
        router.delete(destroy.url({ academic_class: props.academicClass.uuid, score_type: st.uuid }), { preserveScroll: true });
    }
};

const usedScore = computed(() =>
    props.scoreTypes.reduce((sum, st) => sum + parseFloat(st.max_score), 0),
);
</script>

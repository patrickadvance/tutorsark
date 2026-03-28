<template>
    <SchoolLayout container :title="`${academicClass.name} – Subjects`" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Class Subjects</h2>
                <p class="text-muted-foreground">Subjects assigned to {{ academicClass.name }}</p>
            </div>
            <Button :disabled="availableSubjects.length === 0" @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Subject
            </Button>
        </div>

        <p v-if="availableSubjects.length === 0 && allocations.length > 0" class="text-sm text-muted-foreground">
            All active subjects have been allocated to this class.
        </p>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-24">Code</TableHead>
                            <TableHead>Subject</TableHead>
                            <TableHead class="w-28">Type</TableHead>
                            <TableHead>Assigned Teacher</TableHead>
                            <TableHead class="w-24 text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="allocations.length === 0">
                            <TableCell colspan="5" class="py-12 text-center text-muted-foreground">
                                No subjects assigned yet.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="alloc in allocations" :key="alloc.uuid">
                            <TableCell class="font-mono text-sm font-medium">{{ alloc.subject.code }}</TableCell>
                            <TableCell class="font-medium">{{ alloc.subject.name }}</TableCell>
                            <TableCell>
                                <Badge :variant="typeBadgeVariant(alloc.subject.type)">
                                    {{ capitalize(alloc.subject.type) }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{ alloc.teacher?.name ?? '—' }}</TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Link :href="scoresRedirect.url({ academic_class: academicClass.uuid, subject: alloc.subject.uuid })">
                                        <Button variant="ghost" size="sm" title="Score sheet">
                                            <ClipboardEdit class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Button variant="ghost" size="sm" title="Change teacher" @click="openEdit(alloc)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Remove subject" @click="removeAllocation(alloc)">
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

    <SubjectAllocationFormDialog
        v-model:open="dialogOpen"
        :academic-class="academicClass"
        :allocation="editingAllocation ?? undefined"
        :available-subjects="availableSubjects"
    />
</template>

<script setup lang="ts">
import { destroy } from '@/routes/school/class-management/academic-classes/subjects';
import { redirect as scoresRedirect } from '@/routes/school/class-management/academic-classes/subjects/scores';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
import SubjectAllocationFormDialog from './partials/SubjectAllocationFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { ClipboardEdit, Edit, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Subject {
    uuid: string;
    id: number;
    name: string;
    code: string;
    type: string;
}

interface AllocationItem {
    uuid: string;
    subject: Subject;
    teacher: { id: number; name: string } | null;
}

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    session: { uuid: string; name: string } | null;
}

interface Props {
    academicClass: AcademicClass;
    allocations: AllocationItem[];
    availableSubjects: Subject[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
        href: classesIndex.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Subjects', href: '#' },
]);

const dialogOpen        = ref(false);
const editingAllocation = ref<AllocationItem | null>(null);

const openCreate = () => {
    editingAllocation.value = null;
    dialogOpen.value        = true;
};

const openEdit = (alloc: AllocationItem) => {
    editingAllocation.value = alloc;
    dialogOpen.value        = true;
};

const removeAllocation = (alloc: AllocationItem) => {
    if (confirm(`Remove "${alloc.subject.name}" from this class?`)) {
        router.delete(
            destroy.url({ academic_class: props.academicClass.uuid, subject: alloc.uuid }),
            { preserveScroll: true },
        );
    }
};

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const typeBadgeVariant = (type: string): 'default' | 'secondary' | 'outline' => {
    if (type === 'core') return 'default';
    if (type === 'elective') return 'secondary';
    return 'outline';
};
</script>

<template>
    <SchoolLayout container :title="`${session.name} – Classes`" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Academic Classes</h2>
                <p class="text-muted-foreground">Classes assigned to this academic session</p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <Button
                    :disabled="availableArms.length === 0 || availableRooms.length === 0"
                    @click="openCreate"
                >
                    <Plus class="mr-2 h-4 w-4" />
                    Add Class
                </Button>
            </div>
        </div>

        <!-- No-arms/rooms notice -->
        <p v-if="(availableArms.length === 0 || availableRooms.length === 0) && classes.length > 0" class="text-sm text-muted-foreground">
            <span v-if="availableArms.length === 0">All available classes have been assigned to this session.</span>
            <span v-else>All available classrooms have been assigned to this session.</span>
        </p>

        <!-- Classes table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Class</TableHead>
                            <TableHead>Classroom</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="classes.length === 0">
                            <TableCell colspan="4" class="py-12 text-center text-muted-foreground">
                                No classes assigned yet.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="cls in classes" :key="cls.uuid">
                            <TableCell class="font-medium">{{ cls.name }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.classRoom?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge v-if="cls.status === 'active'" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                                    <CheckCircle class="mr-1 h-3 w-3" />Active
                                </Badge>
                                <Badge v-else-if="cls.status === 'upcoming'" class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">
                                    <Clock class="mr-1 h-3 w-3" />Upcoming
                                </Badge>
                                <Badge v-else-if="cls.status === 'completed'" variant="secondary">Completed</Badge>
                                <Badge v-else variant="outline">Draft</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Link :href="classShow.url({ session: session.uuid, academic_class: cls.uuid })" title="View class">
                                        <Button variant="ghost" size="sm">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Button variant="ghost" size="sm" title="Edit class" @click="openEdit(cls)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Remove class" @click="deleteClass(cls)">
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

    <AcademicClassFormDialog
        v-model:open="dialogOpen"
        :session="session"
        :academic-class="editingClass ?? undefined"
        :available-arms="availableArms"
        :available-rooms="availableRooms"
    />
</template>

<script setup lang="ts">
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { destroy, show as classShow } from '@/routes/school/session-management/sessions/academic-classes';
import AcademicClassFormDialog from '../partials/AcademicClassFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle, Clock, Edit, Eye, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Arm {
    id: number;
    label: string;
}

interface ClassRoom {
    id: number;
    name: string;
}

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    arm: Arm;
    classRoom: ClassRoom | null;
}

interface Session {
    id: number;
    uuid: string;
    name: string;
    status: string;
}

interface Props {
    session: Session;
    classes: AcademicClass[];
    availableArms: Arm[];
    availableRooms: ClassRoom[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: props.session.name, href: sessionShow.url({ session: props.session.uuid }) },
    { title: 'Classes', href: '#' },
]);

const dialogOpen   = ref(false);
const editingClass = ref<AcademicClass | null>(null);

const openCreate = () => {
    editingClass.value = null;
    dialogOpen.value   = true;
};

const openEdit = (cls: AcademicClass) => {
    editingClass.value = cls;
    dialogOpen.value   = true;
};

const deleteClass = (cls: AcademicClass) => {
    if (confirm(`Remove "${cls.name}" from this session?`)) {
        router.delete(destroy.url({ session: props.session.uuid, academic_class: cls.uuid }), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <SchoolLayout container title="Academic Classes" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Academic Classes</h2>
                <p class="text-muted-foreground">{{ session.name }}</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Class
            </Button>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search class name…"
                class="col-span-2 w-full sm:max-w-sm"
                @input="search"
            />

            <Select v-model="filters.status" @update:model-value="applyFilter">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="upcoming">Upcoming</SelectItem>
                    <SelectItem value="completed">Completed</SelectItem>
                    <SelectItem value="draft">Draft</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Classes table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Class</TableHead>
                            <TableHead>Classroom</TableHead>
                            <TableHead>Class Teacher</TableHead>
                            <TableHead>Grading System</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="classes.length === 0">
                            <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                                No academic classes found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="cls in classes" :key="cls.uuid">
                            <TableCell class="font-medium">{{ cls.name }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.classRoom?.name ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.teacher?.name ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">
                                <span v-if="cls.gradingSystem">
                                    {{ cls.gradingSystem.name }}
                                </span>
                                <span v-else>—</span>
                            </TableCell>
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
                                    <Link :href="classShow.url({ academic_class: cls.uuid })" title="View class">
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
        :academic-class="editingClass ?? undefined"
        :session-uuid="session.uuid"
        :arms="arms"
        :rooms="rooms"
        :grading-systems="gradingSystems"
        :teachers="teachers"
        :used-arm-ids="usedArmIds"
        :used-room-ids="usedRoomIds"
    />
</template>

<script setup lang="ts">
import { index } from '@/routes/school/class-management/sessions/academic-classes';
import { destroy, show as classShow } from '@/routes/school/class-management/academic-classes';
import AcademicClassFormDialog from './partials/AcademicClassFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle, Clock, Edit, Eye, Plus, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Session {
    uuid: string;
    name: string;
}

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
    teacher: { id: number; name: string } | null;
    gradingSystem: { uuid: string; name: string } | null;
}

interface Props {
    session: Session;
    classes: AcademicClass[];
    arms: Arm[];
    rooms: ClassRoom[];
    gradingSystems: { uuid: string; name: string }[];
    teachers: { id: number; name: string }[];
    usedArmIds: number[];
    usedRoomIds: number[];
    filters: Record<string, string>;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: props.session.name, href: '#' },
    { title: 'Academic Classes', href: '#' },
];

const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(index.url({ session: props.session.uuid }), filters, { preserveState: true, replace: true });
    }, 300);
};

const applyFilter = () => {
    router.get(index.url({ session: props.session.uuid }), filters, { preserveState: true, replace: true });
};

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
    if (confirm(`Remove "${cls.name}"?`)) {
        router.delete(destroy.url({ academic_class: cls.uuid }), { preserveScroll: true });
    }
};
</script>

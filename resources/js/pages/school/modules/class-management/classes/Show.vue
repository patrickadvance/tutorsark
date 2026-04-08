<template>
    <SchoolLayout container :title="schoolClass.name" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ schoolClass.name }}</h2>
                <p class="text-muted-foreground">Class overview and arms</p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 order-first sm:order-last">
                <Button variant="outline" @click="editDialogOpen = true">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit
                </Button>
            </div>
        </div>

        <!-- Stats cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Code</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ schoolClass.code }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Division</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ schoolClass.division?.name || '—' }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Level</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ schoolClass.level }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Total Arms</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ schoolClass.arms_count }}</p>
                </CardContent>
            </Card>
        </div>

        <!-- Description -->
        <Card v-if="schoolClass.description">
            <CardHeader>
                <CardTitle class="text-base">Description</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-muted-foreground">{{ schoolClass.description }}</p>
            </CardContent>
        </Card>

        <!-- Arms list -->
        <Card>
            <CardHeader>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle>Class Arms</CardTitle>
                        <CardDescription>Sections/streams within this class</CardDescription>
                    </div>
                    <Button size="sm" @click="openCreate">
                        <Plus class="mr-2 h-4 w-4" />
                        Add Arm
                    </Button>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Code</TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="schoolClass.arms.length === 0">
                            <TableCell colspan="4" class="py-8 text-center text-muted-foreground">
                                No arms yet. Click "Add Arm" to create one.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="arm in schoolClass.arms" :key="arm.uuid">
                            <TableCell class="font-medium">{{ arm.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ arm.code }}</Badge>
                            </TableCell>
                            <TableCell class="max-w-[300px] truncate text-muted-foreground">
                                {{ arm.description || '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <Button variant="ghost" size="sm" title="Edit" @click="openEdit(arm)">
                                    <Edit class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Arm Form Dialog -->
        <ClassArmDialog
            v-model:open="dialogOpen"
            :school-class="schoolClass"
            :arm="editingArm"
        />

        <!-- Edit Class Dialog -->
        <SchoolClassFormDialog
            v-model:open="editDialogOpen"
            :school-class="schoolClassForEdit"
        />
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Edit, Plus } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import ClassArmDialog from './partials/ClassArmDialog.vue';
import SchoolClassFormDialog from './partials/SchoolClassFormDialog.vue';

interface Division {
    id: number;
    name: string;
}

interface ClassArm {
    uuid: string;
    name: string;
    code: string;
    description?: string;
}

interface SchoolClass {
    id: number;
    uuid: string;
    name: string;
    code: string;
    level: number;
    description?: string;
    arms_count: number;
    division?: Division;
    arms: ClassArm[];
}

interface Props {
    schoolClass: SchoolClass;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Classes', href: '/class-management/school-classes' },
    { title: props.schoolClass.name, href: '#' },
]);

const dialogOpen    = ref(false);
const editingArm    = ref<ClassArm | undefined>(undefined);
const editDialogOpen = ref(false);

const schoolClassForEdit = computed(() => ({
    uuid:        props.schoolClass.uuid,
    name:        props.schoolClass.name,
    description: props.schoolClass.description,
    level:       props.schoolClass.level,
    division_id: props.schoolClass.division?.id ?? 0,
}));

const openCreate = () => {
    editingArm.value = undefined;
    dialogOpen.value = true;
};

const openEdit = (arm: ClassArm) => {
    editingArm.value = arm;
    dialogOpen.value = true;
};

</script>

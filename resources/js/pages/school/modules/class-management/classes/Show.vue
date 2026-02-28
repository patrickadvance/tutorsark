<template>
    <SchoolLayout container :title="schoolClass.name" class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">{{ schoolClass.name }}</h2>
                <p class="text-muted-foreground">Class overview and arms</p>
            </div>
            <div class="flex items-center space-x-2">
                <Link :href="edit.url({ school_class: schoolClass.uuid })">
                    <Button variant="outline">
                        <Edit class="mr-2 h-4 w-4" />
                        Edit
                    </Button>
                </Link>
                <Link :href="classesIndex.url()">
                    <Button variant="ghost">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back
                    </Button>
                </Link>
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
                <div class="flex items-center justify-between">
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
                            <TableHead>Classroom</TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="schoolClass.arms.length === 0">
                            <TableCell colspan="5" class="py-8 text-center text-muted-foreground">
                                No arms yet. Click "Add Arm" to create one.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="arm in schoolClass.arms" :key="arm.uuid">
                            <TableCell class="font-medium">{{ arm.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ arm.code }}</Badge>
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ arm.class_room?.name || '—' }}
                            </TableCell>
                            <TableCell class="max-w-[300px] truncate text-muted-foreground">
                                {{ arm.description || '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="showArm.url({ class_arm: arm.uuid })">
                                        <Button variant="ghost" size="sm" title="View">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(arm)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete" class="text-red-600 hover:text-red-600" @click="deleteArm(arm)">
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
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
            :rooms="props.rooms"
        />
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as classesIndex, edit } from '@/routes/school/class-management/school-classes';
import { show as showArm, destroy as destroyArm } from '@/routes/school/class-management/class-arms';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Edit, Eye, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import ClassArmDialog from './partials/ClassArmDialog.vue';

interface Division {
    id: number;
    name: string;
}

interface ClassArm {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    class_room_id?: number | null;
    class_room?: { id: number; name: string; code: string } | null;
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
    rooms: { id: number; name: string; code: string }[];
}

const props = defineProps<Props>();

const dialogOpen = ref(false);
const editingArm = ref<ClassArm | undefined>(undefined);

const openCreate = () => {
    editingArm.value = undefined;
    dialogOpen.value = true;
};

const openEdit = (arm: ClassArm) => {
    editingArm.value = arm;
    dialogOpen.value = true;
};

const deleteArm = (arm: ClassArm) => {
    if (!confirm(`Delete arm "${arm.name}"? This cannot be undone.`)) return;
    router.delete(destroyArm.url({ class_arm: arm.uuid }));
};
</script>

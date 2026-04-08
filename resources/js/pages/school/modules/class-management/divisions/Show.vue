<template>
    <SchoolLayout container :title="division.name" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ division.name }}</h2>
                <p class="text-muted-foreground">Division overview and classes</p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 order-first sm:order-last">
                <Button variant="outline" @click="dialogOpen = true">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit
                </Button>
            </div>
        </div>

        <!-- Stats cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Code</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ division.code }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Total Classes</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ division.classes_count }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Total Arms</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ division.arms_count }}</p>
                </CardContent>
            </Card>
        </div>

        <!-- Description -->
        <Card v-if="division.description">
            <CardHeader>
                <CardTitle class="text-base">Description</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-muted-foreground">{{ division.description }}</p>
            </CardContent>
        </Card>

        <!-- Division Heads -->
        <Card>
            <CardHeader class="border-b pb-3">
                <CardTitle class="text-base">{{ division.head_title }} Assignments</CardTitle>
                <CardDescription>One {{ division.head_title }} per academic session</CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Session</TableHead>
                            <TableHead>{{ division.head_title }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="heads.length === 0">
                            <TableCell colspan="2" class="py-8 text-center text-muted-foreground">
                                No {{ division.head_title }} assigned yet.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="h in heads" :key="h.id">
                            <TableCell class="font-medium">{{ h.session.name }}</TableCell>
                            <TableCell>{{ h.user.name }}</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Classes list -->
        <Card>
            <CardHeader>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle>Classes</CardTitle>
                        <CardDescription>Classes belonging to this division</CardDescription>
                    </div>
                    <Button size="sm" @click="classDialogOpen = true">
                            <Plus class="mr-2 h-4 w-4" />
                            Add Class
                        </Button>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Code</TableHead>
                            <TableHead>Level</TableHead>
                            <TableHead>Arms</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="division.classes.length === 0">
                            <TableCell colspan="5" class="py-8 text-center text-muted-foreground">
                                No classes yet. Add one to get started.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="cls in division.classes" :key="cls.uuid">
                            <TableCell class="font-medium">{{ cls.name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ cls.code }}</Badge>
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{ cls.level }}</TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ cls.arms.length }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="showClass.url({ school_class: cls.uuid })">
                                    <Button variant="ghost" size="sm" title="View">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <DivisionFormDialog v-model:open="dialogOpen" :division="division" />
        <SchoolClassFormDialog v-model:open="classDialogOpen" :division="divisionForClass" />
    </SchoolLayout>
</template>

<script setup lang="ts">
import DivisionFormDialog from './partials/DivisionFormDialog.vue';
import SchoolClassFormDialog from '@/pages/school/modules/class-management/classes/partials/SchoolClassFormDialog.vue';
import { index as divisionsIndex } from '@/routes/school/class-management/divisions';
import { show as showClass } from '@/routes/school/class-management/school-classes';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Edit, Eye, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface ClassArm  { uuid: string; name: string }
interface SchoolClass {
    uuid: string;
    name: string;
    code: string;
    level: number;
    arms: ClassArm[];
}
interface HeadAssignment {
    id: number;
    session_id: number;
    session: { id: number; name: string };
    user_id: number;
    user: { id: number; name: string };
}

interface Division {
    id: number;
    uuid: string;
    name: string;
    code: string;
    description?: string;
    head_title: string;
    order: number;
    classes_count: number;
    arms_count: number;
    classes: SchoolClass[];
}

interface Props {
    division: Division;
    heads:    HeadAssignment[];
}

const props = defineProps<Props>();

const dialogOpen      = ref(false);
const classDialogOpen = ref(false);

const divisionForClass = computed(() => ({
    id:   props.division.id,
    name: props.division.name,
}));

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Divisions', href: '/class-management/divisions' },
    { title: props.division.name, href: '#' },
]);
</script>

<template>
    <SchoolLayout container :title="`${division.name} – Classes`" class="space-y-6" :breadcrumbs="breadcrumbs">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Classes</h2>
                <p class="text-muted-foreground">{{ division.name }}</p>
            </div>
            <Button size="sm" @click="classDialogOpen = true">
                <Plus class="mr-2 h-4 w-4" />
                Add Class
            </Button>
        </div>

        <!-- Classes table -->
        <Card>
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
                            <TableCell colspan="5" class="py-12 text-center text-muted-foreground">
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

        <SchoolClassFormDialog v-model:open="classDialogOpen" :division="divisionForClass" />
    </SchoolLayout>
</template>

<script setup lang="ts">
import SchoolClassFormDialog from '@/pages/school/modules/class-management/classes/partials/SchoolClassFormDialog.vue';
import { show as divisionShow } from '@/routes/school/class-management/divisions';
import { index as classesIndex } from '@/routes/school/class-management/divisions/classes';
import { show as showClass } from '@/routes/school/class-management/school-classes';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Eye, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface ClassArm { uuid: string; name: string }
interface SchoolClass {
    uuid: string;
    name: string;
    code: string;
    level: number;
    arms: ClassArm[];
}

interface Props {
    division: {
        id: number;
        uuid: string;
        name: string;
        code: string;
        classes: SchoolClass[];
    };
}

const props = defineProps<Props>();

const classDialogOpen = ref(false);

const divisionForClass = computed(() => ({
    id:   props.division.id,
    name: props.division.name,
}));

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Divisions', href: '/class-management/divisions' },
    { title: props.division.name, href: divisionShow.url({ division: props.division.uuid }) },
    { title: 'Classes', href: classesIndex.url({ division: props.division.uuid }) },
]);
</script>

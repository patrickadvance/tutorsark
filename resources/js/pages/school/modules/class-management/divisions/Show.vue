<template>
    <SchoolLayout container :title="division.name" class="space-y-6" :breadcrumbs="breadcrumbs">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ division.name }}</h2>
                    <Badge variant="outline" class="font-mono">{{ division.code }}</Badge>
                </div>
                <p v-if="division.description" class="text-muted-foreground">{{ division.description }}</p>
                <p v-else class="text-muted-foreground">
                    {{ division.classes_count }} class{{ division.classes_count !== 1 ? 'es' : '' }} &middot;
                    {{ division.arms_count }} arm{{ division.arms_count !== 1 ? 's' : '' }}
                </p>
            </div>
            <Button variant="outline" size="sm" class="shrink-0" @click="dialogOpen = true">
                <Edit class="mr-1.5 h-3.5 w-3.5" />
                Edit
            </Button>
        </div>

        <!-- Nav cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Link :href="classesIndex.url({ division: division.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <BookOpen class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Classes</CardTitle>
                        <CardDescription>Manage school classes in this division</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ division.classes_count }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            {{ division.classes_count === 0 ? 'No classes yet' : `class${division.classes_count !== 1 ? 'es' : ''} configured` }}
                        </p>
                    </CardContent>
                </Card>
            </Link>

            <Link :href="periodsIndex.url({ division: division.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <CalendarCheck class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Periods</CardTitle>
                        <CardDescription>Bell schedule for this division</CardDescription>
                    </CardHeader>
                </Card>
            </Link>
        </div>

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

        <DivisionFormDialog v-model:open="dialogOpen" :division="division" />
    </SchoolLayout>
</template>

<script setup lang="ts">
import DivisionFormDialog from './partials/DivisionFormDialog.vue';
import { index as classesIndex } from '@/routes/school/class-management/divisions/classes';
import { index as periodsIndex } from '@/routes/school/class-management/divisions/periods';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck, ChevronRight, Edit } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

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
}

interface Props {
    division: Division;
    heads:    HeadAssignment[];
}

const props = defineProps<Props>();

const dialogOpen = ref(false);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Divisions', href: '/class-management/divisions' },
    { title: props.division.name, href: '#' },
]);
</script>

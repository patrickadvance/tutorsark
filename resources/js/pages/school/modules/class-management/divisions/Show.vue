<template>
    <SchoolLayout container :title="division.name" class="space-y-6" :breadcrumbs="breadcrumbs">

        <!-- Hero Card -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="flex flex-col gap-5 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-2 ring-primary/20">
                        <Layers class="h-7 w-7 text-primary" />
                    </div>
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold leading-tight tracking-tight">{{ division.name }}</h2>
                            <Badge variant="outline" class="font-mono text-xs">{{ division.code }}</Badge>
                            <Badge variant="secondary" class="text-xs">Order {{ division.order }}</Badge>
                        </div>
                        <p v-if="division.description" class="text-sm text-muted-foreground line-clamp-2">{{ division.description }}</p>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                            <span>
                                <span class="font-medium text-foreground">{{ division.classes_count }}</span>
                                {{ division.classes_count === 1 ? 'class' : 'classes' }}
                            </span>
                            <span class="text-border">·</span>
                            <span>
                                <span class="font-medium text-foreground">{{ division.arms_count }}</span>
                                {{ division.arms_count === 1 ? 'arm' : 'arms' }}
                            </span>
                            <span class="text-border">·</span>
                            <span>Head title: <span class="font-medium text-foreground">{{ division.head_title }}</span></span>
                        </div>
                    </div>
                </div>
                <Button variant="outline" size="sm" class="shrink-0" @click="dialogOpen = true">
                    <Edit class="mr-1.5 h-3.5 w-3.5" />
                    Edit
                </Button>
            </div>
        </div>

        <!-- Main content: nav cards + head sidebar -->
        <div class="grid gap-6 lg:grid-cols-3">

            <!-- Nav Cards (2-column grid on the left 2/3) -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-2">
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
                        <CardContent>
                            <p class="text-sm text-muted-foreground">Configure daily time periods and the bell schedule.</p>
                        </CardContent>
                    </Card>
                </Link>
            </div>

            <!-- Division Head Sidebar -->
            <Card class="h-fit">
                <CardHeader class="border-b pb-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <CardTitle class="text-base">{{ division.head_title }}</CardTitle>
                            <CardDescription>Current head of this division</CardDescription>
                        </div>
                        <Link :href="roleAssignmentsShow.url({ context_type: 'division', item: division.uuid })" class="shrink-0">
                            <Button variant="outline" size="sm">
                                <UserPlus class="mr-1.5 h-3.5 w-3.5" />
                                Manage
                            </Button>
                        </Link>
                    </div>
                </CardHeader>
                <CardContent class="pt-4">
                    <div v-if="division.head" class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 ring-2 ring-primary/20">
                            <User class="h-4 w-4 text-primary" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ division.head.name }}</p>
                            <p class="text-xs text-muted-foreground">{{ division.head_title }}</p>
                        </div>
                    </div>
                    <div v-else class="flex flex-col items-center gap-2 py-4 text-center">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-muted">
                            <User class="h-4 w-4 text-muted-foreground" />
                        </div>
                        <p class="text-sm text-muted-foreground">No {{ division.head_title }} assigned yet.</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <DivisionFormDialog v-model:open="dialogOpen" :division="division" />
    </SchoolLayout>
</template>

<script setup lang="ts">
import DivisionFormDialog from './partials/DivisionFormDialog.vue';
import { index as classesIndex } from '@/routes/school/class-management/divisions/classes';
import { index as periodsIndex } from '@/routes/school/class-management/divisions/periods';
import { show as roleAssignmentsShow } from '@/routes/school/staff-management/role-assignments';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck, ChevronRight, Edit, Layers, User, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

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
    head: { id: number; name: string } | null;
}

interface Props {
    division: Division;
}

const props = defineProps<Props>();

const dialogOpen = ref(false);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Divisions', href: '/class-management/divisions' },
    { title: props.division.name, href: '#' },
]);
</script>

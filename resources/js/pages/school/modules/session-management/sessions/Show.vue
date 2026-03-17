<template>
    <SchoolLayout container :title="session.name" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ session.name }}</h2>
                <p class="text-muted-foreground">Academic session overview</p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <Link :href="edit.url({ session: session.uuid })">
                    <Button variant="outline">
                        <Edit class="mr-2 h-4 w-4" />
                        Edit
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Status</CardDescription>
                </CardHeader>
                <CardContent>
                    <Badge v-if="session.status === 'active'" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                        <CheckCircle class="mr-1 h-3 w-3" />Active Session
                    </Badge>
                    <Badge v-else-if="session.status === 'upcoming'" class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">
                        <Clock class="mr-1 h-3 w-3" />Upcoming
                    </Badge>
                    <Badge v-else-if="session.status === 'completed'" variant="secondary">Completed</Badge>
                    <Badge v-else variant="outline">Draft</Badge>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Max. Terms</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ session.max_terms ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">Maximum terms allowed</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Session Start</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ session.start_date ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">From first term start date</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Session End</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ session.end_date ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">From last term end date</p>
                </CardContent>
            </Card>
        </div>

        <!-- Description -->
        <Card v-if="session.description">
            <CardHeader>
                <CardTitle class="text-base">Description</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-muted-foreground">{{ session.description }}</p>
            </CardContent>
        </Card>

        <!-- Navigation cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <!-- Terms card -->
            <Link :href="termsIndex.url({ session: session.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                    <CalendarDays class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle>Terms</CardTitle>
                                    <CardDescription>Manage academic terms</CardDescription>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ session.terms_count }}</p>
                        <p class="text-sm text-muted-foreground">
                            <span v-if="session.terms_count === 0">No terms added yet</span>
                            <span v-else>term{{ session.terms_count !== 1 ? 's' : '' }} of {{ session.max_terms }} max</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>

            <!-- Classes card -->
            <Link :href="classesIndex.url({ session: session.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                    <GraduationCap class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle>Academic Classes</CardTitle>
                                    <CardDescription>Manage assigned classes</CardDescription>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ session.academic_classes_count }}</p>
                        <p class="text-sm text-muted-foreground">
                            <span v-if="session.academic_classes_count === 0">No classes assigned yet</span>
                            <span v-else>class{{ session.academic_classes_count !== 1 ? 'es' : '' }} assigned</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { edit} from '@/routes/school/session-management/sessions';
import { index as classesIndex } from '@/routes/school/session-management/sessions/academic-classes';
import { index as termsIndex } from '@/routes/school/session-management/sessions/terms';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { CalendarDays, CheckCircle, ChevronRight, Clock, Edit, GraduationCap } from 'lucide-vue-next';
import { computed } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface AcademicSession {
    id: number;
    uuid: string;
    name: string;
    description?: string;
    status: string;
    max_terms: number;
    start_date?: string;
    end_date?: string;
    terms_count: number;
    academic_classes_count: number;
}

const props = defineProps<{ session: AcademicSession }>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: props.session.name, href: '#' },
]);
</script>


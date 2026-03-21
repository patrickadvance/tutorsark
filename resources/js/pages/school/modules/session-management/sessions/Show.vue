<template>
    <SchoolLayout container :title="session.name" class="space-y-6" :breadcrumbs="breadcrumbs">

        <!-- ── Header ─────────────────────────────────────────────── -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ session.name }}</h2>
                    <Badge variant="outline" class="font-mono text-sm tracking-widest">{{ session.code }}</Badge>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Badge v-if="session.status === 'active'" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                        <CheckCircle class="mr-1 h-3 w-3" /> Active Session
                    </Badge>
                    <Badge v-else-if="session.status === 'upcoming'" class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">
                        <Clock class="mr-1 h-3 w-3" /> Upcoming
                    </Badge>
                    <Badge v-else-if="session.status === 'completed'" variant="secondary">
                        <CheckCircle class="mr-1 h-3 w-3" /> Completed
                    </Badge>
                    <Badge v-else variant="outline">Draft</Badge>
                    <span class="text-sm text-muted-foreground">Academic session overview</span>
                </div>
            </div>
            <Link :href="edit.url({ session: session.uuid })">
                <Button variant="outline" size="sm">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit Session
                </Button>
            </Link>
        </div>

        <!-- ── Stats ──────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <Card>
                <CardContent class="pt-6">
                    <div class="flex flex-col gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <BookOpen class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Terms</p>
                            <p class="mt-0.5 text-3xl font-bold">{{ session.terms_count }}</p>
                            <p class="text-xs text-muted-foreground">of {{ session.max_terms }} max</p>
                        </div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="flex flex-col gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <GraduationCap class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Classes</p>
                            <p class="mt-0.5 text-3xl font-bold">{{ session.academic_classes_count }}</p>
                            <p class="text-xs text-muted-foreground">assigned</p>
                        </div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="flex flex-col gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <CalendarDays class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Starts</p>
                            <p class="mt-0.5 text-lg font-bold">{{ session.start_date ?? '—' }}</p>
                            <p class="text-xs text-muted-foreground">First term start</p>
                        </div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="flex flex-col gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <CalendarCheck2 class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Ends</p>
                            <p class="mt-0.5 text-lg font-bold">{{ session.end_date ?? '—' }}</p>
                            <p class="text-xs text-muted-foreground">Last term end</p>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ── Details ────────────────────────────────────────────── -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Description -->
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center gap-2">
                        <FileText class="h-4 w-4 text-muted-foreground" />
                        <CardTitle class="text-base">Description</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <p v-if="session.description" class="text-sm leading-relaxed text-muted-foreground">{{ session.description }}</p>
                    <p v-else class="text-sm italic text-muted-foreground">No description provided.</p>
                </CardContent>
            </Card>

            <!-- Admission Window -->
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <CalendarClock class="h-4 w-4 text-muted-foreground" />
                            <CardTitle class="text-base">Admission Window</CardTitle>
                        </div>
                        <Badge v-if="admissionStatus === 'open'" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">Open Now</Badge>
                        <Badge v-else-if="admissionStatus === 'upcoming'" class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">Upcoming</Badge>
                        <Badge v-else-if="admissionStatus === 'closed'" variant="secondary">Closed</Badge>
                        <Badge v-else variant="outline" class="text-muted-foreground">Not Configured</Badge>
                    </div>
                    <CardDescription>Period during which admissions are accepted for this session.</CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between rounded-md border bg-muted/30 px-3 py-2">
                            <span class="text-sm text-muted-foreground">Opens</span>
                            <span class="text-sm font-medium">
                                {{ session.admission_opens_at ? formatDateTime(session.admission_opens_at) : '—' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-md border bg-muted/30 px-3 py-2">
                            <span class="text-sm text-muted-foreground">Closes</span>
                            <span class="text-sm font-medium">
                                {{ session.admission_closes_at ? formatDateTime(session.admission_closes_at) : '—' }}
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ── Navigation ─────────────────────────────────────────── -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <!-- Terms -->
            <Link :href="termsIndex.url({ session: session.uuid })" class="group block">
                <Card class="h-full transition-all duration-200 hover:border-primary/30 hover:shadow-md">
                    <CardContent class="pt-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 transition-colors group-hover:bg-primary/20">
                                    <CalendarDays class="h-6 w-6 text-primary" />
                                </div>
                                <div>
                                    <p class="font-semibold">Terms</p>
                                    <p class="text-sm text-muted-foreground">Manage academic terms</p>
                                    <p class="mt-1 text-2xl font-bold">
                                        {{ session.terms_count }}
                                        <span class="text-sm font-normal text-muted-foreground">/ {{ session.max_terms }}</span>
                                    </p>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <!-- Progress bar -->
                        <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary transition-all duration-300"
                                :style="{ width: `${Math.min((session.terms_count / session.max_terms) * 100, 100)}%` }"
                            />
                        </div>
                    </CardContent>
                </Card>
            </Link>

            <!-- Classes -->
            <Link :href="classesIndex.url({ session: session.uuid })" class="group block">
                <Card class="h-full transition-all duration-200 hover:border-primary/30 hover:shadow-md">
                    <CardContent class="pt-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 transition-colors group-hover:bg-primary/20">
                                    <GraduationCap class="h-6 w-6 text-primary" />
                                </div>
                                <div>
                                    <p class="font-semibold">Academic Classes</p>
                                    <p class="text-sm text-muted-foreground">Manage assigned classes</p>
                                    <p class="mt-1 text-2xl font-bold">
                                        {{ session.academic_classes_count }}
                                        <span class="text-sm font-normal text-muted-foreground">assigned</span>
                                    </p>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <p class="mt-4 text-xs text-muted-foreground">
                            <span v-if="session.academic_classes_count === 0">No classes assigned yet. Click to add.</span>
                            <span v-else>{{ session.academic_classes_count }} class{{ session.academic_classes_count !== 1 ? 'es' : '' }} configured for this session.</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { edit } from '@/routes/school/session-management/sessions';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
import { index as termsIndex } from '@/routes/school/session-management/sessions/terms';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck2, CalendarClock, CalendarDays, CheckCircle, ChevronRight, Clock, Edit, FileText, GraduationCap } from 'lucide-vue-next';
import { computed } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface AcademicSession {
    id: number;
    uuid: string;
    name: string;
    code: string;
    description?: string;
    status: string;
    max_terms: number;
    start_date?: string;
    end_date?: string;
    terms_count: number;
    academic_classes_count: number;
    admission_opens_at?: string | null;
    admission_closes_at?: string | null;
}

const props = defineProps<{ session: AcademicSession }>();

const formatDateTime = (value: string) => {
    return new Date(value).toLocaleString(undefined, {
        year: 'numeric', month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit',
    });
};

const admissionStatus = computed(() => {
    const { admission_opens_at, admission_closes_at } = props.session;
    if (!admission_opens_at && !admission_closes_at) return null;
    const now = new Date();
    const opens  = admission_opens_at  ? new Date(admission_opens_at)  : null;
    const closes = admission_closes_at ? new Date(admission_closes_at) : null;
    if (opens && now < opens)   return 'upcoming';
    if (closes && now > closes) return 'closed';
    return 'open';
});

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: props.session.name, href: '#' },
]);
</script>


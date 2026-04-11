<template>
    <SchoolLayout container :title="`${academicClass.name} – ${subject.name} Results`" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Subject Results</h2>
                <p class="text-muted-foreground">{{ academicClass.name }} &mdash; {{ subject.name }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="scoresIndex.url({ academic_class: academicClass.uuid, subject: subject.uuid, term: activeTerm.uuid })">
                    <Button variant="outline">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Score Sheet
                    </Button>
                </Link>
                <Link :href="studentResultsIndex.url({ academic_class: academicClass.uuid, term: activeTerm.uuid })">
                    <Button variant="outline">
                        <Users class="mr-2 h-4 w-4" />
                        Student Report
                    </Button>
                </Link>
                <Button v-if="!isPublished" variant="outline" :disabled="computeForm.processing" @click="compute">
                    <Loader2 v-if="computeForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    <Calculator v-else class="mr-2 h-4 w-4" />
                    {{ hasResults ? 'Recompute' : 'Compute Results' }}
                </Button>
                <Button v-if="hasResults && isPublished && !studentResultsPublished" variant="outline" :disabled="unpublishForm.processing" @click="unpublish">
                    <Loader2 v-if="unpublishForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    <EyeOff v-else class="mr-2 h-4 w-4" />
                    Unpublish
                </Button>
                <Button v-if="hasResults && !isPublished" :disabled="publishForm.processing" @click="publish">
                    <Loader2 v-if="publishForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    <Send v-else class="mr-2 h-4 w-4" />
                    Publish
                </Button>
            </div>
        </div>

        <!-- Stats row -->
        <div v-if="stats" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs font-medium text-muted-foreground">Students</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">{{ stats.total_students }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs font-medium text-muted-foreground">Class Average</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">{{ stats.average }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs font-medium text-muted-foreground">Highest Score</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-green-600 dark:text-green-400">{{ stats.highest }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs font-medium text-muted-foreground">Lowest Score</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-red-500 dark:text-red-400">{{ stats.lowest }}</p>
                </CardContent>
            </Card>
        </div>

        <!-- No terms -->
        <Card v-if="terms.length === 0">
            <CardContent class="py-16 text-center text-muted-foreground">
                <CalendarDays class="mx-auto mb-3 h-8 w-8 opacity-30" />
                No terms have been set up for this session yet.
            </CardContent>
        </Card>

        <div v-else class="space-y-4">

            <!-- Term tabs -->
            <div class="flex flex-wrap gap-2">
                <Link
                    v-for="term in terms"
                    :key="term.uuid"
                    :href="resultsIndex.url({ academic_class: academicClass.uuid, subject: subject.uuid, term: term.uuid })"
                    preserve-scroll
                >
                    <Button :variant="activeTerm.uuid === term.uuid ? 'default' : 'outline'" size="sm">
                        {{ term.name }}
                    </Button>
                </Link>
            </div>

            <!-- Published banner -->
            <div
                v-if="isPublished"
                class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-2.5 text-sm font-medium text-green-700 dark:border-green-800 dark:bg-green-950/30 dark:text-green-400"
            >
                <CheckCircle2 class="h-4 w-4 shrink-0" />
                Results published
                <span v-if="stats?.computed_at" class="ml-auto text-xs font-normal opacity-70">
                    Last updated {{ stats.computed_at }}
                </span>
            </div>

            <!-- Empty state: not yet computed -->
            <Card v-if="!hasResults">
                <CardContent class="py-16 text-center">
                    <BarChart3 class="mx-auto mb-4 h-12 w-12 text-muted-foreground/25" />
                    <p class="text-sm font-medium">No results computed yet</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Click "Compute Results" to generate grades and rankings from the current score sheet.
                    </p>
                    <Button class="mt-5" :disabled="computeForm.processing" @click="compute">
                        <Loader2 v-if="computeForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        <Calculator v-else class="mr-2 h-4 w-4" />
                        Compute Results
                    </Button>
                </CardContent>
            </Card>

            <!-- Results table -->
            <Card v-else>
                <CardHeader class="border-b pb-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <BarChart3 class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <CardTitle class="text-base">{{ subject.name }}</CardTitle>
                            <CardDescription>{{ activeTerm.name }} &mdash; {{ results.length }} students</CardDescription>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="w-10 text-center text-xs">Pos</TableHead>
                                    <TableHead class="min-w-[180px]">Student</TableHead>
                                    <TableHead
                                        v-for="st in scoreTypes"
                                        :key="st.id"
                                        class="w-20 px-2 text-right"
                                    >
                                        <div class="font-semibold">{{ st.code }}</div>
                                        <div class="text-xs font-normal text-muted-foreground">/ {{ st.max_score }}</div>
                                    </TableHead>
                                    <TableHead class="w-20 text-right font-semibold">Total</TableHead>
                                    <TableHead class="w-16 text-center">Grade</TableHead>
                                    <TableHead class="w-12 text-right">GP</TableHead>
                                    <TableHead class="min-w-[110px]">Remark</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="row in results" :key="row.student.id">
                                    <TableCell class="text-center font-semibold tabular-nums text-sm">
                                        {{ row.class_position ? ordinal(row.class_position) : '—' }}
                                    </TableCell>
                                    <TableCell class="font-medium">{{ row.student.name }}</TableCell>
                                    <TableCell
                                        v-for="st in scoreTypes"
                                        :key="st.id"
                                        class="px-2 text-right tabular-nums text-sm text-muted-foreground"
                                    >
                                        {{ row.scores[st.id] || '—' }}
                                    </TableCell>
                                    <TableCell class="text-right font-bold tabular-nums">
                                        {{ row.total_score ?? '—' }}
                                    </TableCell>
                                    <TableCell class="text-center">
                                        <Badge v-if="row.grade" :class="gradeBadgeClass(row.grade)" variant="secondary">
                                            {{ row.grade }}
                                        </Badge>
                                        <span v-else class="text-xs text-muted-foreground">—</span>
                                    </TableCell>
                                    <TableCell class="text-right tabular-nums text-sm text-muted-foreground">
                                        {{ row.grade_point ?? '—' }}
                                    </TableCell>
                                    <TableCell class="text-sm text-muted-foreground">
                                        {{ row.remark ?? '—' }}
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            <!-- Flash feedback -->
            <p v-if="$page.props.flash?.success" class="text-sm font-medium text-green-600 dark:text-green-400">
                {{ $page.props.flash.success }}
            </p>

        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as resultsIndex, compute as resultsCompute, publish as resultsPublish, unpublish as resultsUnpublish } from '@/routes/school/class-management/academic-classes/subjects/results';
import { index as scoresIndex } from '@/routes/school/class-management/academic-classes/subjects/scores';
import { index as studentResultsIndex } from '@/routes/school/class-management/academic-classes/terms/student-results';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, BarChart3, Calculator, CalendarDays, CheckCircle2, EyeOff, Loader2, Send, Users } from 'lucide-vue-next';
import { computed } from 'vue';

interface Term      { uuid: string; name: string; status: string }
interface ScoreType { id: number; name: string; code: string; max_score: string }
interface Subject   { uuid: string; id: number; name: string; code: string }

interface AcademicClass {
    uuid: string;
    name: string;
    session: { uuid: string; name: string } | null;
}

interface ResultRow {
    student:        { id: number; uuid: string; name: string };
    scores:         Record<number, string>;
    total_score:    string | null;
    grade:          string | null;
    grade_point:    string | null;
    remark:         string | null;
    class_position: number | null;
    class_size:     number | null;
    is_published:   boolean;
}

interface Stats {
    total_students: number;
    average:        string;
    highest:        string;
    lowest:         string;
    computed_at:    string;
}

interface Props {
    academicClass: AcademicClass;
    subject:       Subject;
    terms:         Term[];
    activeTerm:    Term;
    scoreTypes:    ScoreType[];
    results:       ResultRow[];
    hasResults:    boolean;
    isPublished:   boolean;
    studentResultsPublished: boolean;
    stats:         Stats | null;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: props.academicClass.session?.name ?? 'Session', href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }) },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: props.subject.name, href: scoresIndex.url({ academic_class: props.academicClass.uuid, subject: props.subject.uuid, term: props.activeTerm.uuid }) },
    { title: 'Results', href: '#' },
]);

// ── Compute ──────────────────────────────────────────────────────────────────
const computeForm = useForm({});
const compute = () => {
    computeForm.post(resultsCompute.url({
        academic_class: props.academicClass.uuid,
        subject:        props.subject.uuid,
        term:           props.activeTerm.uuid,
    }));
};

// ── Publish ──────────────────────────────────────────────────────────────────
const publishForm = useForm({});
const publish = () => {
    publishForm.post(resultsPublish.url({
        academic_class: props.academicClass.uuid,
        subject:        props.subject.uuid,
        term:           props.activeTerm.uuid,
    }));
};

// ── Unpublish ─────────────────────────────────────────────────────────────────
const unpublishForm = useForm({});
const unpublish = () => {
    unpublishForm.post(resultsUnpublish.url({
        academic_class: props.academicClass.uuid,
        subject:        props.subject.uuid,
        term:           props.activeTerm.uuid,
    }));
};

// ── Grade badge colour ────────────────────────────────────────────────────────
const gradeBadgeClass = (grade: string): string => {
    const letter = grade.charAt(0).toUpperCase();
    if (letter === 'A') return 'bg-green-100 text-green-700 hover:bg-green-100 dark:bg-green-900/30 dark:text-green-400 border-transparent';
    if (letter === 'B') return 'bg-teal-100 text-teal-700 hover:bg-teal-100 dark:bg-teal-900/30 dark:text-teal-400 border-transparent';
    if (letter === 'C') return 'bg-yellow-100 text-yellow-700 hover:bg-yellow-100 dark:bg-yellow-900/30 dark:text-yellow-400 border-transparent';
    if (letter === 'D' || letter === 'E') return 'bg-orange-100 text-orange-700 hover:bg-orange-100 dark:bg-orange-900/30 dark:text-orange-400 border-transparent';
    return 'bg-red-100 text-red-700 hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400 border-transparent';
};

// ── Ordinal suffix ────────────────────────────────────────────────────────────
const ordinal = (n: number): string => {
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
};
</script>

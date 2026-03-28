<template>
    <SchoolLayout :title="`Report Card – ${student.name}`" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Top action bar (hidden when printing) -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between print:hidden">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Report Card</h2>
                <p class="text-muted-foreground">{{ student.name }} &mdash; {{ activeTerm.name }}</p>
            </div>
            <div class="flex items-center gap-2">
                <!-- Term tabs -->
                <Link
                    v-for="term in terms"
                    :key="term.uuid"
                    :href="reportCardRoute.url({ academic_class: academicClass.uuid, term: term.uuid, academic_student: student.uuid })"
                >
                    <Button :variant="activeTerm.uuid === term.uuid ? 'default' : 'outline'" size="sm">
                        {{ term.name }}
                    </Button>
                </Link>
                <Separator orientation="vertical" class="h-6" />
                <Button variant="outline" size="sm" @click="print">
                    <Printer class="mr-2 h-4 w-4" />
                    Print
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <a :href="downloadReportCardRoute.url({ academic_class: academicClass.uuid, term: activeTerm.uuid, academic_student: student.uuid })">
                        <Download class="mr-2 h-4 w-4" />
                        Download PDF
                    </a>
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="studentResultsIndex.url({ academic_class: academicClass.uuid, term: activeTerm.uuid })">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back
                    </Link>
                </Button>
            </div>
        </div>

        <!-- ── Report Card ──────────────────────────────────────────────── -->
        <div
            id="report-card"
            class="mx-auto w-full max-w-4xl rounded-xl border bg-white shadow-sm dark:bg-card print:max-w-full print:rounded-none print:border-none print:shadow-none"
        >
            <!-- School Header -->
            <div class="border-b px-8 py-6 text-center">
                <h1 class="text-2xl font-bold uppercase tracking-wide">{{ school.name }}</h1>
                <p v-if="school.address" class="mt-0.5 text-sm text-muted-foreground">{{ school.address }}</p>
                <div class="mt-1 flex items-center justify-center gap-4 text-xs text-muted-foreground">
                    <span v-if="school.phone">Tel: {{ school.phone }}</span>
                    <span v-if="school.email">Email: {{ school.email }}</span>
                </div>
                <div class="mt-3 inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                    Student Report Card
                </div>
            </div>

            <!-- Student Info Grid -->
            <div class="grid grid-cols-2 gap-x-8 border-b px-8 py-4 text-sm sm:grid-cols-3">
                <div>
                    <span class="text-xs font-medium uppercase text-muted-foreground">Student Name</span>
                    <p class="font-semibold">{{ student.name }}</p>
                </div>
                <div>
                    <span class="text-xs font-medium uppercase text-muted-foreground">Class</span>
                    <p class="font-semibold">{{ academicClass.name }}</p>
                </div>
                <div>
                    <span class="text-xs font-medium uppercase text-muted-foreground">Session</span>
                    <p class="font-semibold">{{ academicClass.session?.name ?? '—' }}</p>
                </div>
                <div class="mt-3">
                    <span class="text-xs font-medium uppercase text-muted-foreground">Term</span>
                    <p class="font-semibold">{{ activeTerm.name }}</p>
                </div>
                <div v-if="studentResult" class="mt-3">
                    <span class="text-xs font-medium uppercase text-muted-foreground">Class Position</span>
                    <p class="font-semibold">
                        {{ studentResult.class_position ? ordinal(studentResult.class_position) : '—' }}
                        <span v-if="studentResult.class_size" class="font-normal text-muted-foreground"> / {{ studentResult.class_size }}</span>
                    </p>
                </div>
                <div v-if="studentResult" class="mt-3">
                    <span class="text-xs font-medium uppercase text-muted-foreground">Subjects Passed</span>
                    <p class="font-semibold">
                        {{ studentResult.subjects_passed }}
                        <span class="font-normal text-muted-foreground"> / {{ studentResult.total_subjects }}</span>
                    </p>
                </div>
            </div>

            <!-- Published badge / draft warning -->
            <div class="px-8 py-2">
                <div
                    v-if="studentResult?.is_published"
                    class="flex items-center gap-1.5 text-xs font-medium text-green-600 dark:text-green-400"
                >
                    <CheckCircle2 class="h-3.5 w-3.5 shrink-0" />
                    Published{{ studentResult.published_at ? ` · ${studentResult.published_at}` : '' }}
                </div>
                <div
                    v-else
                    class="flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400"
                >
                    <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                    Draft — not yet published
                </div>
            </div>

            <!-- Subject Results Table -->
            <div class="overflow-x-auto px-8 pb-2">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-t">
                            <th class="py-2 text-left font-semibold">Subject</th>
                            <th
                                v-for="st in scoreTypes"
                                :key="st.id"
                                class="px-2 py-2 text-center font-semibold"
                            >
                                <div>{{ st.code }}</div>
                                <div class="text-xs font-normal text-muted-foreground">/{{ st.max_score }}</div>
                            </th>
                            <th class="px-2 py-2 text-center font-semibold">Total<div class="text-xs font-normal text-muted-foreground">/{{ totalMaxScore }}</div></th>
                            <th class="px-2 py-2 text-center font-semibold">Grade</th>
                            <th class="px-2 py-2 text-center font-semibold">GP</th>
                            <th class="px-2 py-2 text-center font-semibold">Remark</th>
                            <th class="px-2 py-2 text-center font-semibold">Position</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in subjectBreakdown"
                            :key="row.subject.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="py-1.5 font-medium">{{ row.subject.name }}</td>
                            <td
                                v-for="st in scoreTypes"
                                :key="st.id"
                                class="px-2 py-1.5 text-center tabular-nums"
                            >
                                {{ row.scores[st.id] ?? '—' }}
                            </td>
                            <td class="px-2 py-1.5 text-center font-bold tabular-nums">
                                {{ row.total_score ?? '—' }}
                            </td>
                            <td class="px-2 py-1.5 text-center">
                                <span
                                    v-if="row.grade"
                                    :class="gradeBadgeClass(row.grade)"
                                    class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold"
                                >
                                    {{ row.grade }}
                                </span>
                                <span v-else class="text-xs text-muted-foreground">—</span>
                            </td>
                            <td class="px-2 py-1.5 text-center tabular-nums text-sm text-muted-foreground">
                                {{ row.grade_point ?? '—' }}
                            </td>
                            <td class="px-2 py-1.5 text-center text-xs text-muted-foreground">
                                {{ row.remark ?? '—' }}
                            </td>
                            <td class="px-2 py-1.5 text-center text-xs tabular-nums">
                                <span v-if="row.class_position">
                                    {{ ordinal(row.class_position) }}
                                    <span v-if="row.class_size" class="text-muted-foreground">/{{ row.class_size }}</span>
                                </span>
                                <span v-else class="text-muted-foreground">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Aggregate Summary -->
            <div v-if="studentResult" class="grid grid-cols-2 gap-4 border-t px-8 py-4 sm:grid-cols-4">
                <div class="text-center">
                    <p class="text-xs font-medium uppercase text-muted-foreground">Total Score</p>
                    <p class="mt-0.5 text-xl font-bold tabular-nums">{{ studentResult.total_score }}</p>
                </div>
                <div class="text-center">
                    <p class="text-xs font-medium uppercase text-muted-foreground">Average</p>
                    <p class="mt-0.5 text-xl font-bold tabular-nums">{{ studentResult.average_score }}</p>
                </div>
                <div class="text-center">
                    <p class="text-xs font-medium uppercase text-muted-foreground">GPA</p>
                    <p class="mt-0.5 text-xl font-bold tabular-nums">{{ studentResult.gpa ?? '—' }}</p>
                </div>
                <div class="text-center">
                    <p class="text-xs font-medium uppercase text-muted-foreground">Position</p>
                    <p class="mt-0.5 text-xl font-bold tabular-nums">
                        {{ studentResult.class_position ? ordinal(studentResult.class_position) : '—' }}
                        <span v-if="studentResult.class_size" class="text-base font-normal text-muted-foreground">/{{ studentResult.class_size }}</span>
                    </p>
                </div>
            </div>

            <!-- Grading Scale -->
            <div v-if="gradingSystem" class="border-t px-8 py-5">
                <p class="mb-2 text-xs font-medium uppercase text-muted-foreground">Grading Scale &mdash; {{ gradingSystem.name }}</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b">
                                <th class="pb-1 text-left font-semibold">Grade</th>
                                <th class="px-3 pb-1 text-center font-semibold">Score Range</th>
                                <th class="px-3 pb-1 text-center font-semibold">Grade Point</th>
                                <th class="px-3 pb-1 text-left font-semibold">Remark</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="scale in gradingSystem.scales"
                                :key="scale.grade"
                                class="border-b last:border-0"
                            >
                                <td class="py-1 font-semibold">
                                    <span
                                        :class="gradeBadgeClass(scale.grade)"
                                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold"
                                    >{{ scale.grade }}</span>
                                </td>
                                <td class="px-3 py-1 text-center tabular-nums">{{ scale.min_score }} &ndash; {{ scale.max_score }}</td>
                                <td class="px-3 py-1 text-center tabular-nums">{{ scale.grade_point ?? '\u2014' }}</td>
                                <td class="px-3 py-1 text-muted-foreground">{{ scale.remark ?? '\u2014' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Remarks Section -->
            <div class="grid grid-cols-1 gap-4 border-t px-8 py-5 sm:grid-cols-2">
                <div>
                    <p class="mb-1 text-xs font-medium uppercase text-muted-foreground">Class Teacher's Remark</p>
                    <div class="min-h-10 rounded-lg border bg-muted/30 px-3 py-2 text-sm">
                        {{ studentResult?.teacher_remarks || '—' }}
                    </div>
                    <p v-if="teacherName" class="mt-1 text-right text-xs text-muted-foreground italic">— {{ teacherName }}</p>
                </div>
                <div>
                    <p class="mb-1 text-xs font-medium uppercase text-muted-foreground">{{ headTitle }}'s Remark</p>
                    <div class="min-h-10 rounded-lg border bg-muted/30 px-3 py-2 text-sm">
                        {{ studentResult?.division_head_remarks || '—' }}
                    </div>
                    <p v-if="divisionHeadName" class="mt-1 text-right text-xs text-muted-foreground italic">— {{ divisionHeadName }}</p>
                </div>
            </div>

            <!-- Footer -->
            <div class="rounded-b-xl border-t px-8 py-3 text-center text-xs text-muted-foreground">
                {{ school.name }} &bull; {{ academicClass.session?.name }} &bull; {{ activeTerm.name }}
            </div>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { downloadReportCard as downloadReportCardRoute, reportCard as reportCardRoute, index as studentResultsIndex } from '@/routes/school/class-management/academic-classes/terms/student-results';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, CheckCircle2, Download, Printer } from 'lucide-vue-next';
import { computed } from 'vue';

interface ScoreType     { id: number; code: string; name: string; max_score: string }
interface SubjectRow {
    subject:        { id: number; name: string; code: string };
    scores:         Record<number, string | null>;
    total_score:    string | null;
    grade:          string | null;
    grade_point:    string | null;
    remark:         string | null;
    class_position: number | null;
    class_size:     number | null;
}

interface StudentResultSummary {
    total_score:     string;
    average_score:   string;
    gpa:             string | null;
    class_position:  number | null;
    class_size:      number | null;
    total_subjects:  number | null;
    subjects_passed: number | null;
    teacher_remarks:       string | null;
    division_head_remarks: string | null;
    is_published:    boolean;
    published_at:    string | null;
}

interface Props {
    school:           { name: string; address: string | null; phone: string | null; email: string | null };
    academicClass:    { uuid: string; name: string; session: { uuid: string; name: string } | null };
    student:          { uuid: string; name: string };
    activeTerm:       { uuid: string; name: string };
    terms:            { uuid: string; name: string }[];
    scoreTypes:       ScoreType[];
    subjectBreakdown: SubjectRow[];
    studentResult:    StudentResultSummary | null;
    headTitle:        string;
    divisionHeadName: string | null;
    teacherName:      string | null;
    gradingSystem:    { name: string; scales: { grade: string; min_score: string; max_score: string; grade_point: string | null; remark: string | null }[] } | null;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Student Results', href: studentResultsIndex.url({ academic_class: props.academicClass.uuid, term: props.activeTerm.uuid }) },
    { title: props.student.name, href: '' },
];

const totalMaxScore = computed(() =>
    props.scoreTypes.reduce((sum, st) => sum + parseFloat(st.max_score), 0)
);

const ordinal = (n: number): string => {
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
};

const gradeBadgeClass = (grade: string): string => {
    const letter = grade.charAt(0).toUpperCase();
    if (letter === 'A') return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 border-transparent';
    if (letter === 'B') return 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400 border-transparent';
    if (letter === 'C') return 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400 border-transparent';
    if (letter === 'D' || letter === 'E') return 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400 border-transparent';
    return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 border-transparent';
};

const print = () => window.print();
</script>

<style>
@media print {
    body * { visibility: hidden; }
    #report-card, #report-card * { visibility: visible; }
    #report-card { position: absolute; left: 0; top: 0; width: 100%; }
}
</style>

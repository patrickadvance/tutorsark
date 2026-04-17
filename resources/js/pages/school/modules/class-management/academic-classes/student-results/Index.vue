<template>
    <SchoolLayout container :title="`${academicClass.name} – Student Results`" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Student Results</h2>
                <p class="text-muted-foreground">{{ academicClass.name }} &mdash; {{ activeTerm.name }}</p>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" :disabled="computeForm.processing" @click="compute">
                    <Loader2 v-if="computeForm.processing" class="animate-spin" />
                    <Calculator v-else />
                    Recompute
                </Button>
                <Button
                    v-if="hasResults && !isPublished"
                    size="sm"
                    :disabled="publishAllForm.processing"
                    @click="publishAll"
                >
                    <Loader2 v-if="publishAllForm.processing" class="animate-spin" />
                    <Send v-else />
                    Publish All
                </Button>
            </div>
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
                    :href="studentResultsIndex.url({ academic_class: academicClass.uuid, term: term.uuid })"
                    preserve-scroll
                >
                    <Button :variant="activeTerm.uuid === term.uuid ? 'default' : 'outline'" size="sm">
                        {{ term.name }}
                    </Button>
                </Link>
            </div>

            <!-- Stats cards -->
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
                        <p class="text-xs font-medium text-muted-foreground">Highest Average</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-green-600 dark:text-green-400">{{ stats.highest }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="pt-5">
                        <p class="text-xs font-medium text-muted-foreground">Lowest Average</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-red-500 dark:text-red-400">{{ stats.lowest }}</p>
                    </CardContent>
                </Card>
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

            <!-- Empty state -->
            <Card v-if="!hasResults">
                <CardContent class="py-16 text-center">
                    <Users class="mx-auto mb-4 h-12 w-12 text-muted-foreground/25" />
                    <p class="text-sm font-medium">No student results computed yet</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Compute subject results for each subject first, then click "Compute" to generate the student report.
                    </p>
                    <Button class="mt-5" :disabled="computeForm.processing" @click="compute">
                        <Loader2 v-if="computeForm.processing" class="animate-spin" />
                        <Calculator v-else />
                        Compute Results
                    </Button>
                </CardContent>
            </Card>

            <!-- Results table -->
            <Card v-else>
                <CardHeader class="border-b pb-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10">
                                <Users class="h-4 w-4 text-primary" />
                            </div>
                            <div>
                                <CardTitle class="text-base">{{ academicClass.name }}</CardTitle>
                                <CardDescription>{{ activeTerm.name }} &mdash; {{ results.length }} students</CardDescription>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Auto-save control -->
                            <AutosaveControl
                                v-if="(isClassTeacher || isDivisionHead) && !isPublished"
                                ref="autosaveControl"
                                :on-save="handleAutosave"
                            />
                            <Button
                                v-if="isClassTeacher && !isPublished"
                                variant="outline"
                                size="sm"
                                :disabled="savingAllComments || !hasTeacherChanges"
                                @click="saveAllComments"
                            >
                                <Loader2 v-if="savingAllComments" class="animate-spin" />
                                <MessageSquare v-else />
                                Save Comments
                                <span v-if="hasTeacherChanges" class="ml-1.5 h-1.5 w-1.5 rounded-full bg-orange-400" />
                            </Button>
                            <Button
                                v-if="isDivisionHead && !isPublished"
                                variant="outline"
                                size="sm"
                                :disabled="savingDivisionHeadRemarks || !hasDivisionHeadChanges"
                                @click="saveDivisionHeadRemarks"
                            >
                                <Loader2 v-if="savingDivisionHeadRemarks" class="animate-spin" />
                                <MessageSquare v-else />
                                Save {{ academicClass.headTitle }} Remarks
                                <span v-if="hasDivisionHeadChanges" class="ml-1.5 h-1.5 w-1.5 rounded-full bg-orange-400" />
                            </Button>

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
                                    <!-- Per-subject columns -->
                                    <TableHead
                                        v-for="subject in subjects"
                                        :key="subject.id"
                                        class="w-24 px-2 text-center"
                                    >
                                        <div class="font-semibold">{{ subject.code }}</div>
                                        <div class="text-xs font-normal text-muted-foreground">{{ subject.name }}</div>
                                    </TableHead>
                                    <!-- Aggregates -->
                                    <TableHead class="w-20 text-right font-semibold">Total</TableHead>
                                    <TableHead class="w-20 text-right font-semibold">Avg</TableHead>
                                    <TableHead class="w-16 text-right">GPA</TableHead>
                                    <TableHead class="w-20 text-center">Passed</TableHead>
                                    <TableHead v-if="traits.length > 0" class="w-24 text-center">Traits</TableHead>
                                    <TableHead class="min-w-[200px]">Teacher's Comment</TableHead>
                                    <TableHead class="min-w-[200px]">{{ academicClass.headTitle }}'s Remarks</TableHead>
                                    <TableHead class="w-24 text-center"></TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="row in results" :key="row.student.id">
                                    <TableCell class="text-center text-sm font-semibold tabular-nums">
                                        {{ row.class_position ? ordinal(row.class_position) : '—' }}
                                    </TableCell>
                                    <TableCell class="font-medium">
                                        <div class="flex items-center gap-2">
                                            <Avatar class="h-7 w-7 shrink-0">
                                                <AvatarImage v-if="row.student.avatar" :src="row.student.avatar" :alt="row.student.name" />
                                                <AvatarFallback class="text-[10px] font-semibold">
                                                    {{ row.student.name.split(' ').map((w: string) => w[0]).slice(0, 2).join('') }}
                                                </AvatarFallback>
                                            </Avatar>
                                            <span class="whitespace-nowrap">{{ row.student.name }}</span>
                                        </div>
                                    </TableCell>
                                    <TableCell
                                        v-for="subject in subjects"
                                        :key="subject.id"
                                        class="px-2 text-center"
                                    >
                                        <template v-if="row.subject_results[subject.id]">
                                            <div class="text-sm tabular-nums font-medium">
                                                {{ row.subject_results[subject.id]?.total_score }}
                                            </div>
                                            <Badge
                                                v-if="row.subject_results[subject.id]?.grade"
                                                :class="gradeBadgeClass(row.subject_results[subject.id]?.grade ?? '')"
                                                variant="secondary"
                                                class="mt-0.5 text-xs"
                                            >
                                                {{ row.subject_results[subject.id]?.grade }}
                                            </Badge>
                                        </template>
                                        <span v-else class="text-xs text-muted-foreground">—</span>
                                    </TableCell>
                                    <TableCell class="text-right font-bold tabular-nums">
                                        {{ row.total_score ?? '—' }}
                                    </TableCell>
                                    <TableCell class="text-right tabular-nums font-semibold">
                                        {{ row.average_score ?? '—' }}
                                    </TableCell>
                                    <TableCell class="text-right tabular-nums text-sm text-muted-foreground">
                                        {{ row.gpa ?? '—' }}
                                    </TableCell>
                                    <TableCell class="text-center text-sm">
                                        <span v-if="row.total_subjects">
                                            <span :class="row.subjects_passed === row.total_subjects ? 'text-green-600 dark:text-green-400' : 'text-orange-500 dark:text-orange-400'" class="font-semibold tabular-nums">
                                                {{ row.subjects_passed }}
                                            </span>
                                            <span class="text-muted-foreground">/{{ row.total_subjects }}</span>
                                        </span>
                                        <span v-else class="text-xs text-muted-foreground">—</span>
                                    </TableCell>
                                    <!-- Traits column cell -->
                                    <TableCell v-if="traits.length > 0" class="text-center">
                                        <TooltipProvider v-if="isClassTeacher">
                                            <Tooltip>
                                                <TooltipTrigger as-child>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        class="h-7 gap-1.5 px-2 text-xs"
                                                        :class="traitButtonClass[traitState(row.student.uuid)]"
                                                        @click="openTraitDialog(row)"
                                                    >
                                                        <CheckCircle2 v-if="traitState(row.student.uuid) === 'complete'" class="size-3.5" />
                                                        <ListChecks v-else class="size-3.5" />
                                                        {{ row.is_published ? 'View Traits' : traitButtonLabel[traitState(row.student.uuid)] }}
                                                    </Button>
                                                </TooltipTrigger>
                                                <TooltipContent class="max-w-56 text-center text-xs">
                                                    {{ row.is_published ? 'Result is published — ratings are locked and view-only.' : traitButtonTooltip[traitState(row.student.uuid)] }}
                                                </TooltipContent>
                                            </Tooltip>
                                        </TooltipProvider>
                                        <span v-else-if="allTraitsRated(row.student.uuid)" class="inline-flex items-center gap-1 text-xs font-medium text-primary">
                                            <CheckCircle2 class="h-3 w-3" /> Rated
                                        </span>
                                        <span v-else-if="hasTraitRatings(row.student.uuid)" class="text-xs text-amber-500">Partial</span>
                                        <span v-else class="text-xs text-muted-foreground">—</span>
                                    </TableCell>
                                    <!-- Teacher's comment cell -->
                                    <TableCell class="min-w-76">
                                        <template v-if="isClassTeacher && !row.is_published">
                                            <p
                                                v-if="traits.length > 0 && !allTraitsRated(row.student.uuid)"
                                                class="text-xs italic text-muted-foreground"
                                            >
                                                Rate traits first.
                                            </p>
                                            <Textarea
                                                v-else
                                                v-model="commentDraft[row.student.uuid]"
                                                rows="2"
                                                maxlength="500"
                                                class="min-h-0 resize-none text-xs"
                                                :class="[
                                                    commentDraft[row.student.uuid] !== savedCommentDraft[row.student.uuid]
                                                        ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/30'
                                                        : '',
                                                    !(commentDraft[row.student.uuid] ?? '').trim() ? 'border-red-400' : ''
                                                ]"
                                                placeholder="Required…"
                                            />
                                        </template>
                                        <span v-else class="text-xs text-muted-foreground">
                                            {{ row.teacher_remarks || '—' }}
                                        </span>
                                    </TableCell>
                                    <!-- Division head remarks cell -->
                                    <TableCell class="min-w-76">
                                        <template v-if="isDivisionHead && !row.is_published">
                                            <p
                                                v-if="traits.length > 0 && !allTraitsRated(row.student.uuid)"
                                                class="text-xs italic text-muted-foreground"
                                            >
                                                Traits not rated yet.
                                            </p>
                                            <Textarea
                                                v-else
                                                v-model="divisionHeadDraft[row.student.uuid]"
                                                rows="2"
                                                maxlength="500"
                                                class="min-h-0 resize-none text-xs"
                                                :class="[
                                                    divisionHeadDraft[row.student.uuid] !== savedDivisionHeadDraft[row.student.uuid]
                                                        ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/30'
                                                        : '',
                                                    !(divisionHeadDraft[row.student.uuid] ?? '').trim() ? 'border-red-400' : ''
                                                ]"
                                                placeholder="Required…"
                                            />
                                        </template>
                                        <span v-else class="text-xs text-muted-foreground">
                                            {{ row.division_head_remarks || '—' }}
                                        </span>
                                    </TableCell>
                                    <!-- Actions: Publish / Download -->
                                    <TableCell class="text-center">
                                        <div class="flex flex-row items-center gap-2">
                                            <!-- Publish button (only while unpublished) -->
                                            <Button
                                                v-if="!row.is_published"
                                                size="sm"
                                                variant="outline"
                                                :disabled="publishingStudent === row.student.uuid"
                                                :title="!(savedCommentDraft[row.student.uuid] ?? '').trim() ? 'Teacher comment required' : !(savedDivisionHeadDraft[row.student.uuid] ?? '').trim() ? `${academicClass.headTitle} remark required` : 'Publish this result'"
                                                @click="publishStudent(row)"
                                            >
                                                <Loader2 v-if="publishingStudent === row.student.uuid" class="animate-spin size-3.5" />
                                                <Send v-else class="size-3.5" />
                                                Publish
                                            </Button>
                                            <!-- Published badge (once published) -->
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/30 dark:text-green-400"
                                            >
                                                <CheckCircle2 class="h-3 w-3" />
                                                Published
                                            </span>
                                            <!-- Download button -->
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                :disabled="!row.is_published"
                                                :title="!row.is_published ? 'Result must be published before downloading' : 'Download report card PDF'"
                                                as-child
                                            >
                                                <a
                                                    v-if="row.is_published"
                                                    :href="studentResultsDownloadReportCard.url({ academic_class: academicClass.uuid, term: activeTerm.uuid, student_result: row.student_result_uuid! })"
                                                >
                                                    <Download class="size-3.5" />
                                                    Download
                                                </a>
                                                <span v-else class="opacity-40 cursor-not-allowed flex items-center">
                                                    <Download class="size-3.5" />
                                                    Download
                                                </span>
                                            </Button>
                                        </div>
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
            <p v-if="$page.props.errors?.publish" class="text-sm font-medium text-red-500">
                {{ $page.props.errors.publish }}
            </p>

        </div>
    </SchoolLayout>

    <!-- Trait Rating Dialog -->
    <TraitRatingDialog
        :student="traitDialogStudent?.student ?? null"
        :traits="traits"
        :trait-ratings="traitRatings[activeTerm.uuid]?.[traitDialogStudent?.student.uuid ?? ''] ?? {}"
        :is-class-teacher="isClassTeacher && !(traitDialogStudent?.is_published ?? false)"
        :sync-url="traitRatingsSync.url({ academic_class: academicClass.uuid, term: activeTerm.uuid })"
        @close="traitDialogStudent = null"
    />
</template>

<script setup lang="ts">
import { index as studentResultsIndex, compute as studentResultsCompute, publish as studentResultsPublish, publishStudent as studentResultsPublishStudent, comments as studentResultsComments, divisionHeadComments as studentResultsDivisionHeadComments, downloadReportCard as studentResultsDownloadReportCard } from '@/routes/school/class-management/academic-classes/terms/student-results';
import { sync as traitRatingsSync } from '@/routes/school/class-management/academic-classes/terms/trait-ratings';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AutosaveControl from '@/components/AutosaveControl.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import TraitRatingDialog from './TraitRatingDialog.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, useForm, router } from '@inertiajs/vue3';
import { Calculator, CalendarDays, CheckCircle2, Download, ListChecks, Loader2, MessageSquare, Send, Users } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';


interface Term    { uuid: string; name: string; status: string }
interface Subject { id: number; uuid: string; name: string; code: string }

interface SubjectResultCell {
    total_score:    string;
    grade:          string | null;
    grade_point:    string | null;
    class_position: number | null;
}

interface ResultRow {
    student:              { id: number; uuid: string; name: string; avatar: string | null };
    student_result_uuid:  string | null;
    subject_results:   Record<number, SubjectResultCell | null>;
    total_score:       string | null;
    average_score:     string | null;
    gpa:               string | null;
    total_subjects:    number | null;
    subjects_passed:   number | null;
    class_position:    number | null;
    class_size:        number | null;
    teacher_remarks:        string | null;
    division_head_remarks:  string | null;
    principal_remarks?:     never;
    is_published:      boolean;
}

interface Stats {
    total_students: number;
    average:        string;
    highest:        string;
    lowest:         string;
    computed_at:    string;
}

interface AcademicClass {
    uuid:      string;
    name:      string;
    headTitle: string;
    session: { uuid: string; name: string } | null;
}

interface TraitProp {
    uuid:     string;
    name:     string;
    category: string;
    position: number;
}

interface Props {
    academicClass:  AcademicClass;
    isClassTeacher: boolean;
    isDivisionHead: boolean;
    terms:          Term[];
    activeTerm:     Term;
    subjects:       Subject[];
    results:        ResultRow[];
    hasResults:     boolean;
    isPublished:    boolean;
    stats:          Stats | null;
    traits:         TraitProp[];
    traitRatings:   Record<string, Record<string, Record<string, number>>>;  // termUuid → studentUuid → traitUuid → rating
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: props.academicClass.session?.name ?? 'Session', href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }) },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Student Results', href: '#' },
]);

// ── Compute ──────────────────────────────────────────────────────────────────
const computeForm = useForm({});
const compute = () => {
    computeForm.post(studentResultsCompute.url({
        academic_class: props.academicClass.uuid,
        term:           props.activeTerm.uuid,
    }), { preserveScroll: true });
};

// ── Publish All ──────────────────────────────────────────────────────────────
const publishAllForm = useForm({});
const publishAll = () => {
    publishAllForm.post(studentResultsPublish.url({
        academic_class: props.academicClass.uuid,
        term:           props.activeTerm.uuid,
    }), { preserveScroll: true });
};

// ── Publish individual student ────────────────────────────────────────────────
const publishingStudent = ref<string | null>(null);
const publishStudent = (row: ResultRow) => {
    publishingStudent.value = row.student.uuid;
    router.post(
        studentResultsPublishStudent.url({
            academic_class:  props.academicClass.uuid,
            term:            props.activeTerm.uuid,
            student_result:  row.student_result_uuid!,
        }),
        {},
        {
            preserveScroll: true,
            onFinish: () => { publishingStudent.value = null; },
        }
    );
};

// ── Helpers ──────────────────────────────────────────────────────────────────
const ordinal = (n: number): string => {
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
};

const gradeBadgeClass = (grade: string): string => {
    const letter = grade.charAt(0).toUpperCase();
    if (letter === 'A') return 'bg-green-100 text-green-700 hover:bg-green-100 dark:bg-green-900/30 dark:text-green-400 border-transparent';
    if (letter === 'B') return 'bg-teal-100 text-teal-700 hover:bg-teal-100 dark:bg-teal-900/30 dark:text-teal-400 border-transparent';
    if (letter === 'C') return 'bg-yellow-100 text-yellow-700 hover:bg-yellow-100 dark:bg-yellow-900/30 dark:text-yellow-400 border-transparent';
    if (letter === 'D' || letter === 'E') return 'bg-orange-100 text-orange-700 hover:bg-orange-100 dark:bg-orange-900/30 dark:text-orange-400 border-transparent';
    return 'bg-red-100 text-red-700 hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400 border-transparent';
};

// ── Teacher comment ────────────────────────────────────────────────────────────
const isClassTeacher = computed(() => props.isClassTeacher);
const isDivisionHead = computed(() => props.isDivisionHead);
// Initialise draft map from current remarks
const commentDraft = reactive<Record<string, string>>(
    Object.fromEntries(props.results.map(r => [r.student.uuid, r.teacher_remarks ?? '']))
);
const savedCommentDraft = ref<Record<string, string>>(
    Object.fromEntries(props.results.map(r => [r.student.uuid, r.teacher_remarks ?? '']))
);

const hasTeacherChanges = computed(() =>
    Object.keys(commentDraft).some(uuid => commentDraft[uuid] !== savedCommentDraft.value[uuid])
);

const savingAllComments = ref(false);

const saveAllComments = () => {
    savingAllComments.value = true;
    router.post(
        studentResultsComments.url({ academic_class: props.academicClass.uuid, term: props.activeTerm.uuid }),
        { comments: { ...commentDraft } },
        {
            preserveScroll: true,
            onSuccess: () => { savedCommentDraft.value = { ...commentDraft }; },
            onFinish:  () => { savingAllComments.value = false; },
        }
    );
};

// ── Division head remarks ─────────────────────────────────────────────────────
const divisionHeadDraft = reactive<Record<string, string>>(
    Object.fromEntries(props.results.map(r => [r.student.uuid, r.division_head_remarks ?? '']))
);
const savedDivisionHeadDraft = ref<Record<string, string>>(
    Object.fromEntries(props.results.map(r => [r.student.uuid, r.division_head_remarks ?? '']))
);

const hasDivisionHeadChanges = computed(() =>
    Object.keys(divisionHeadDraft).some(uuid => divisionHeadDraft[uuid] !== savedDivisionHeadDraft.value[uuid])
);

const savingDivisionHeadRemarks = ref(false);

const saveDivisionHeadRemarks = () => {
    savingDivisionHeadRemarks.value = true;
    router.post(
        studentResultsDivisionHeadComments.url({ academic_class: props.academicClass.uuid, term: props.activeTerm.uuid }),
        { comments: { ...divisionHeadDraft } },
        {
            preserveScroll: true,
            onSuccess: () => { savedDivisionHeadDraft.value = { ...divisionHeadDraft }; },
            onFinish:  () => { savingDivisionHeadRemarks.value = false; },
        }
    );
};

// Whether a student has any ratings saved for the active term
const hasTraitRatings = (studentUuid: string) =>
    Object.keys(props.traitRatings[props.activeTerm.uuid]?.[studentUuid] ?? {}).length > 0;

// Whether every configured trait has been rated for a student in the active term
const allTraitsRated = (studentUuid: string) =>
    props.traits.length > 0 &&
    props.traits.every(t => !!props.traitRatings[props.activeTerm.uuid]?.[studentUuid]?.[t.uuid]);

type TraitState = 'none' | 'partial' | 'complete';
const traitState = (studentUuid: string): TraitState => {
    if (allTraitsRated(studentUuid)) return 'complete';
    if (hasTraitRatings(studentUuid)) return 'partial';
    return 'none';
};

const traitButtonLabel: Record<TraitState, string> = {
    none:     'Rate Traits',
    partial:  'Finish Rating',
    complete: 'Traits Rated',
};
const traitButtonTooltip: Record<TraitState, string> = {
    none:     'Rate all trait categories for this student. Teacher comments are locked until traits are rated.',
    partial:  'Some traits are still unrated. Complete all categories to unlock comments.',
    complete: 'All traits have been rated. Click to review or update.',
};
const traitButtonClass: Record<TraitState, string> = {
    none:     'text-muted-foreground',
    partial:  'text-amber-500',
    complete: 'text-primary',
};

const traitDialogStudent = ref<ResultRow | null>(null);

const openTraitDialog = (row: ResultRow) => {
    traitDialogStudent.value = row;
};

// ── Auto-save ──────────────────────────────────────────────────────────
const autosaveControl = ref<InstanceType<typeof AutosaveControl> | null>(null);

const handleAutosave = () => {
    if (isClassTeacher.value && hasTeacherChanges.value && !savingAllComments.value) {
        saveAllComments();
    } else if (isDivisionHead.value && hasDivisionHeadChanges.value && !savingDivisionHeadRemarks.value) {
        saveDivisionHeadRemarks();
    }
};

watch([hasTeacherChanges, hasDivisionHeadChanges], ([tc, dhc]) => {
    if (tc || dhc) autosaveControl.value?.markDirty();
});
</script>

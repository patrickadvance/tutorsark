<template>
    <SchoolLayout container :title="`${academicClass.name} – ${subject.name} Scores`" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Score Sheet</h2>
                <p class="text-muted-foreground">{{ academicClass.name }} &mdash; {{ subject.name }}</p>
            </div>
            <Link :href="resultsIndex.url({ academic_class: academicClass.uuid, subject: subject.uuid, term: activeTerm.uuid })">
                <Button variant="outline">
                    <BarChart3 class="mr-2 h-4 w-4" />
                    View Results
                </Button>
            </Link>
        </div>

        <!-- Empty state: no terms -->
        <Card v-if="terms.length === 0">
            <CardContent class="py-16 text-center text-muted-foreground">
                <CalendarDays class="mx-auto mb-3 h-8 w-8 opacity-30" />
                No terms have been set up for this session yet.
            </CardContent>
        </Card>

        <div v-else class="space-y-4">

            <!-- Term pills -->
            <div class="flex flex-wrap gap-2">
                <Link
                    v-for="term in terms"
                    :key="term.uuid"
                    :href="scoresIndex.url({
                        academic_class: academicClass.uuid,
                        subject: subject.uuid,
                        term: term.uuid,
                    })"
                    preserve-scroll
                >
                    <Button :variant="activeTerm?.uuid === term.uuid ? 'default' : 'outline'" size="sm">
                        {{ term.name }}
                    </Button>
                </Link>
            </div>

            <!-- Published banner -->
            <div
                v-if="isPublished"
                class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-medium text-amber-700 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-400"
            >
                <Lock class="h-4 w-4 shrink-0" />
                Results have been published — this score sheet is locked.
                <Link
                    :href="resultsIndex.url({ academic_class: academicClass.uuid, subject: subject.uuid, term: activeTerm.uuid })"
                    class="ml-auto text-xs font-normal underline opacity-80 hover:opacity-100"
                >View Results</Link>
            </div>

            <!-- Score grid -->
            <Card>
                <CardHeader class="border-b pb-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10">
                                <BookOpen class="h-4 w-4 text-primary" />
                            </div>
                            <div>
                                <CardTitle class="text-base">{{ subject.name }}</CardTitle>
                                <CardDescription>{{ activeTerm.name }}</CardDescription>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Auto-save control -->
                            <AutosaveControl
                                v-if="!isPublished"
                                ref="autosaveRef"
                                :on-save="() => { if (canSave && !form.processing) save(); }"
                            />
                            <Button
                                variant="outline"
                                size="sm"
                                :disabled="!activeTerm"
                                @click="downloadTemplate"
                            >
                                <FileSpreadsheet class="mr-2 h-4 w-4" />
                                Template
                            </Button>
                            <Button
                                v-if="!isPublished"
                                variant="outline"
                                size="sm"
                                :disabled="!activeTerm"
                                @click="importDialogOpen = true"
                            >
                                <Upload class="mr-2 h-4 w-4" />
                                Import
                            </Button>
                            <Button v-if="!isPublished" size="sm" :disabled="!canSave || form.processing" @click="save">
                                <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                <Save v-else class="mr-2 h-4 w-4" />
                                Save Scores
                            </Button>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div v-if="students.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                        No enrolled students in this class.
                    </div>
                    <div v-else-if="scoreTypes.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                        No score types configured for this class.
                    </div>
                    <div v-else class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="w-10 text-center">#</TableHead>
                                    <TableHead class="min-w-[180px]">Student</TableHead>
                                    <TableHead
                                        v-for="st in scoreTypes"
                                        :key="st.id"
                                        class="w-28 px-2 text-right"
                                    >
                                        <div class="font-semibold">{{ st.code }}</div>
                                        <div class="text-xs font-normal text-muted-foreground">/ {{ st.max_score }}</div>
                                    </TableHead>
                                    <TableHead class="w-24 text-right text-muted-foreground">Total</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="(student, idx) in students" :key="student.id">
                                    <TableCell class="text-center text-xs text-muted-foreground">{{ idx + 1 }}</TableCell>
                                    <TableCell class="font-medium">{{ student.name }}</TableCell>
                                    <TableCell v-for="st in scoreTypes" :key="st.id" class="w-28 px-2 py-1.5">
                                        <div class="flex justify-end">
                                            <Input
                                                v-model="form.scores[`${student.id}_${st.id}`]"
                                                type="number"
                                                min="0"
                                                :max="parseFloat(st.max_score)"
                                                step="0.01"
                                                :disabled="!activeTerm || isPublished"
                                                :class="[
                                                    'w-20 text-right tabular-nums',
                                                    normalise(form.scores[`${student.id}_${st.id}`]) !== savedScores[`${student.id}_${st.id}`]
                                                        ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/30'
                                                        : ''
                                                ]"
                                                @input="clampScore(`${student.id}_${st.id}`, parseFloat(st.max_score))"
                                                @blur="clampScore(`${student.id}_${st.id}`, parseFloat(st.max_score))"
                                            />
                                        </div>
                                    </TableCell>
                                    <TableCell class="w-24 text-right tabular-nums font-semibold text-muted-foreground">
                                        {{ rowTotal(student.id) }}
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            <!-- Feedback -->
            <p v-if="$page.props.flash?.success" class="text-sm font-medium text-green-600 dark:text-green-400">
                {{ $page.props.flash.success }}
            </p>
            <p v-if="form.errors.scores" class="text-sm font-medium text-destructive">
                {{ form.errors.scores }}
            </p>

        </div>

        <!-- Import dialog -->
        <Dialog :open="importDialogOpen" @update:open="val => { importDialogOpen = val; if (!val) clearFile(); }">
            <DialogScrollContent class="sm:max-w-lg lg:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                            <Upload class="h-4 w-4 text-primary" />
                        </div>
                        Upload Score Sheet
                    </DialogTitle>
                    <DialogDescription>
                        Import scores for
                        <span class="font-medium text-foreground">{{ activeTerm.name }}</span>
                        from the downloaded Excel template.
                    </DialogDescription>
                </DialogHeader>

                <!-- Step guide -->
                <div class="rounded-lg border bg-muted/40 px-4 py-3">
                    <ol class="flex items-center text-xs text-muted-foreground">
                        <li class="flex items-center gap-1.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">1</span>
                            Download template
                        </li>
                        <ChevronRight class="mx-2 h-3 w-3 shrink-0 opacity-40" />
                        <li class="flex items-center gap-1.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">2</span>
                            Fill in scores
                        </li>
                        <ChevronRight class="mx-2 h-3 w-3 shrink-0 opacity-40" />
                        <li class="flex items-center gap-1.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-primary text-[10px] font-bold text-primary-foreground">3</span>
                            <span class="font-medium text-foreground">Upload here</span>
                        </li>
                    </ol>
                </div>

                <!-- Drop zone -->
                <div
                    class="group relative flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-input bg-background px-6 py-8 text-center transition-colors"
                    :class="isDragging ? 'border-primary bg-primary/5' : 'hover:border-primary/50 hover:bg-muted/50'"
                    @click="fileInputRef?.click()"
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="onFileDrop"
                >
                    <!-- Hidden native input -->
                    <input
                        ref="fileInputRef"
                        type="file"
                        accept=".xlsx,.xls,.csv"
                        class="hidden"
                        @change="onFileChange"
                    />

                    <!-- Empty state -->
                    <template v-if="!importForm.file">
                        <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-muted transition-colors group-hover:bg-primary/10">
                            <FileSpreadsheet class="h-7 w-7 text-muted-foreground transition-colors group-hover:text-primary" />
                        </div>
                        <p class="text-sm font-medium">
                            Drop your file here or
                            <span class="text-primary underline-offset-2 hover:underline">browse</span>
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">XLSX, XLS or CSV &mdash; max 5 MB</p>
                    </template>

                    <!-- File selected preview -->
                    <template v-else>
                        <div class="flex w-full items-center gap-3 rounded-lg border bg-background px-4 py-3 text-left shadow-sm">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-green-100 dark:bg-green-900/30">
                                <FileSpreadsheet class="h-5 w-5 text-green-600 dark:text-green-400" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ importForm.file.name }}</p>
                                <p class="text-xs text-muted-foreground">{{ formatFileSize(importForm.file.size) }}</p>
                            </div>
                            <button
                                type="button"
                                class="rounded p-1 text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                                @click.stop="clearFile"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground">Click to choose a different file</p>
                    </template>
                </div>

                <!-- File error -->
                <p v-if="importForm.errors.file" class="flex items-center gap-1.5 text-sm text-destructive">
                    <AlertCircle class="h-4 w-4 shrink-0" />
                    {{ importForm.errors.file }}
                </p>

                <DialogFooter>
                    <Button variant="outline" @click="importDialogOpen = false; clearFile()">Cancel</Button>
                    <Button
                        :disabled="!importForm.file || importForm.processing"
                        @click="submitImport"
                    >
                        <Loader2 v-if="importForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        <Upload v-else class="mr-2 h-4 w-4" />
                        {{ importForm.processing ? 'Importing…' : 'Import Scores' }}
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as scoresIndex, sync as scoresSync, template as scoresTemplate, upload as scoresUpload } from '@/routes/school/class-management/academic-classes/subjects/scores';
import { index as resultsIndex } from '@/routes/school/class-management/academic-classes/subjects/results';
import { index as subjectsIndex } from '@/routes/school/class-management/academic-classes/subjects';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AutosaveControl from '@/components/AutosaveControl.vue';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { AlertCircle, BarChart3, BookOpen, CalendarDays, ChevronRight, FileSpreadsheet, Loader2, Lock, Save, Upload, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Term       { uuid: string; name: string; status: string }
interface ScoreType  { id: number; uuid: string; name: string; code: string; max_score: string }
interface Subject    { uuid: string; id: number; name: string; code: string }
interface Student    { id: number; uuid: string; name: string }

interface AcademicClass {
    uuid: string;
    name: string;
    session: { uuid: string; name: string } | null;
}

interface Props {
    academicClass: AcademicClass;
    subject:      Subject;
    terms:                 Term[];
    activeTerm:            Term;        // always present — resolved from URL segment
    scoreTypes:            ScoreType[];
    students:              Student[];
    /** { student_id: { score_type_id: value } } */
    scoreGrid:             Record<number, Record<number, string>>;
    isPublished:           boolean;
}

const props = defineProps<Props>();

// Normalise a raw score string to a canonical form for comparison/storage.
// Returns '' for empty/invalid, otherwise the number as a plain string.
const normalise = (raw: string | undefined): string => {
    if (raw === '' || raw === undefined) return '';
    const val = parseFloat(raw);
    return isNaN(val) ? '' : String(val);
};

// ── Flatten scoreGrid → { "studentId_scoreTypeId": value } ──────────────────
const flattenGrid = () => {
    const flat: Record<string, string> = {};
    for (const [studentId, byType] of Object.entries(props.scoreGrid)) {
        for (const [typeId, value] of Object.entries(byType as Record<string, string>)) {
            // Normalise stored values so comparison is consistent regardless of
            // whether the server returns "5.00" and the user typed "5".
            flat[`${studentId}_${typeId}`] = normalise(value);
        }
    }
    return flat;
};

const form = useForm<{ scores: Record<string, string> }>({
    scores: flattenGrid(),
});

const savedScores = ref<Record<string, string>>(flattenGrid());

// Re-sync when term changes (Inertia re-renders the page with new props)
watch(() => props.scoreGrid, () => {
    form.scores = flattenGrid();
    savedScores.value = flattenGrid();
}, { deep: true });

const hasChanges = computed(() =>
    Object.keys(form.scores).some(key => normalise(form.scores[key]) !== savedScores.value[key])
);

const canSave = computed(() =>
    props.students.length > 0 && props.scoreTypes.length > 0 && hasChanges.value
);

// ── Auto-save ────────────────────────────────────────────────────────────────
const autosaveRef = ref<InstanceType<typeof AutosaveControl> | null>(null);

// Mark dirty whenever any score changes
watch(() => ({ ...form.scores }), () => {
    if (hasChanges.value) autosaveRef.value?.markDirty();
}, { deep: true });

// ── Excel download ───────────────────────────────────────────────────────────
const downloadTemplate = () => {
    window.location.href = scoresTemplate.url({
        academic_class: props.academicClass.uuid,
        subject:        props.subject.uuid,
        term:           props.activeTerm.uuid,
    });
};

// ── Excel import ─────────────────────────────────────────────────────────────
const importDialogOpen = ref(false);
const isDragging       = ref(false);
const fileInputRef     = ref<HTMLInputElement | null>(null);
const importForm       = useForm({ file: null as File | null });

const onFileChange = (event: Event) => {
    importForm.file = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const onFileDrop = (event: DragEvent) => {
    isDragging.value = false;
    const file = event.dataTransfer?.files?.[0];
    if (file) importForm.file = file;
};

const clearFile = () => {
    importForm.file = null;
    if (fileInputRef.value) fileInputRef.value.value = '';
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const submitImport = () => {
    if (!importForm.file) return;
    importForm.post(
        scoresUpload.url({
            academic_class: props.academicClass.uuid,
            subject:        props.subject.uuid,
            term:           props.activeTerm.uuid,
        }),
        {
            forceFormData:  true,
            preserveScroll: true,
            onSuccess: () => {
                importDialogOpen.value = false;
                importForm.reset();
                clearFile();
            },
        },
    );
};

const clampScore = (key: string, max: number) => {
    const raw = form.scores[key];
    if (raw === '' || raw === undefined) return;
    const val = parseFloat(raw);
    if (isNaN(val)) { form.scores[key] = ''; return; }
    if (val < 0)   { form.scores[key] = '0'; return; }
    if (val > max) { form.scores[key] = String(max); }
};

const rowTotal = (studentId: number): string => {
    let hasAny = false;
    const total = props.scoreTypes.reduce((sum, st) => {
        const raw = form.scores[`${studentId}_${st.id}`];
        if (raw !== '' && raw !== undefined) hasAny = true;
        const val = parseFloat(raw ?? '');
        return sum + (isNaN(val) ? 0 : val);
    }, 0);
    return hasAny ? total.toFixed(2) : '—';
};

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
            href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Subjects', href: subjectsIndex.url({ academic_class: props.academicClass.uuid }) },
    { title: props.subject.name, href: '#' },
]);

const save = () => {
    const scores = props.students.flatMap(student =>
        props.scoreTypes.map(st => ({
            academic_student_id: student.id,
            score_type_id:       st.id,
            score:               form.scores[`${student.id}_${st.id}`] ?? '',
        }))
    );

    form.transform(() => ({ scores })).post(
        scoresSync.url({
            academic_class: props.academicClass.uuid,
            subject:        props.subject.uuid,
            term:           props.activeTerm.uuid,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                // Snapshot normalised values so the dirty check resets correctly.
                const snap: Record<string, string> = {};
                for (const key of Object.keys(form.scores)) {
                    snap[key] = normalise(form.scores[key]);
                }
                savedScores.value = snap;
            },
        },
    );
};
</script>

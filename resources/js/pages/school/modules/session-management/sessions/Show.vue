<template>
    <SchoolLayout container :title="session.name" class="space-y-6" :breadcrumbs="breadcrumbs">

        <!-- ── Header ──────────────────────────────────────────────────────── -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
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
                </div>
            </div>
            <Link :href="edit.url({ session: session.uuid })">
                <Button variant="outline" size="sm">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit Session
                </Button>
            </Link>
        </div>

        <!-- ── Main grid: Division Heads (left) + Info sidebar (right) ──── -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Left column (2/3): Division Heads + navigation -->
            <div class="space-y-6 lg:col-span-2">

                <!-- Division Heads -->
                <Card>
                    <CardHeader class="border-b">
                        <div class="flex items-start justify-between">
                            <div>
                                <CardTitle>Division Heads</CardTitle>
                                <CardDescription class="mt-1">Assign the head for each division in this session.</CardDescription>
                            </div>
                            <Badge variant="outline" class="shrink-0">
                                {{ Object.keys(heads).length }} / {{ divisions.length }} assigned
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Division</TableHead>
                                    <TableHead>Role Title</TableHead>
                                    <TableHead>Assigned To</TableHead>
                                    <TableHead class="w-32 text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="divisions.length === 0">
                                    <TableCell colspan="4" class="py-10 text-center text-muted-foreground">
                                        No divisions configured yet.
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="div in divisions" :key="div.id">
                                    <TableCell class="font-medium">{{ div.name }}</TableCell>
                                    <TableCell>
                                        <Badge variant="secondary" class="text-xs">{{ div.head_title }}</Badge>
                                    </TableCell>
                                    <TableCell>
                                        <span v-if="heads[div.id]" class="font-medium">{{ heads[div.id].user.name }}</span>
                                        <span v-else class="text-sm text-muted-foreground">Not assigned</span>
                                    </TableCell>
                                    <TableCell class="text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                class="h-7 gap-1.5 text-xs"
                                                @click="openDialog(div)"
                                            >
                                                <UserPlus class="h-3 w-3" />
                                                {{ heads[div.id] ? 'Change' : 'Assign' }}
                                            </Button>
                                            <Button
                                                v-if="heads[div.id]"
                                                variant="ghost"
                                                size="icon"
                                                class="h-7 w-7 text-destructive/70 hover:text-destructive"
                                                :disabled="removing === div.id"
                                                @click="removeHead(div)"
                                            >
                                                <Loader2 v-if="removing === div.id" class="h-3.5 w-3.5 animate-spin" />
                                                <Trash2 v-else class="h-3.5 w-3.5" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <!-- Navigation cards -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                                <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full rounded-full bg-primary transition-all duration-300"
                                        :style="{ width: `${Math.min((session.terms_count / session.max_terms) * 100, 100)}%` }"
                                    />
                                </div>
                            </CardContent>
                        </Card>
                    </Link>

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
            </div>

            <!-- Right column (1/3): info sidebar -->
            <div class="space-y-4">

                <!-- Stats -->
                <div class="grid grid-cols-2 gap-3">
                    <Card>
                        <CardContent class="pt-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                                <BookOpen class="h-4 w-4 text-primary" />
                            </div>
                            <p class="mt-2 text-2xl font-bold">{{ session.terms_count }}</p>
                            <p class="text-xs text-muted-foreground">Terms</p>
                            <p class="text-xs text-muted-foreground">of {{ session.max_terms }} max</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent class="pt-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                                <GraduationCap class="h-4 w-4 text-primary" />
                            </div>
                            <p class="mt-2 text-2xl font-bold">{{ session.academic_classes_count }}</p>
                            <p class="text-xs text-muted-foreground">Classes</p>
                            <p class="text-xs text-muted-foreground">assigned</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent class="pt-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                                <CalendarDays class="h-4 w-4 text-primary" />
                            </div>
                            <p class="mt-2 text-sm font-bold">{{ session.start_date ?? '—' }}</p>
                            <p class="text-xs text-muted-foreground">Start date</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent class="pt-4">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                                <CalendarCheck2 class="h-4 w-4 text-primary" />
                            </div>
                            <p class="mt-2 text-sm font-bold">{{ session.end_date ?? '—' }}</p>
                            <p class="text-xs text-muted-foreground">End date</p>
                        </CardContent>
                    </Card>
                </div>

                <!-- Description -->
                <Card>
                    <CardHeader class="pb-2">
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
                    <CardHeader class="pb-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <CalendarClock class="h-4 w-4 text-muted-foreground" />
                                <CardTitle class="text-base">Admission Window</CardTitle>
                            </div>
                            <Badge v-if="admissionStatus === 'open'" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">Open</Badge>
                            <Badge v-else-if="admissionStatus === 'upcoming'" class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">Upcoming</Badge>
                            <Badge v-else-if="admissionStatus === 'closed'" variant="secondary">Closed</Badge>
                            <Badge v-else variant="outline" class="text-muted-foreground">Not Set</Badge>
                        </div>
                        <CardDescription>Period during which admissions are accepted.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between rounded-md border bg-muted/30 px-3 py-2">
                                <span class="text-xs text-muted-foreground">Opens</span>
                                <span class="text-xs font-medium">
                                    {{ session.admission_opens_at ? formatDateTime(session.admission_opens_at) : '—' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between rounded-md border bg-muted/30 px-3 py-2">
                                <span class="text-xs text-muted-foreground">Closes</span>
                                <span class="text-xs font-medium">
                                    {{ session.admission_closes_at ? formatDateTime(session.admission_closes_at) : '—' }}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- ── Assign Dialog ────────────────────────────────────────────────── -->
        <Dialog v-model:open="showDialog">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Assign {{ assigningDiv?.head_title }}</DialogTitle>
                    <DialogDescription>
                        Select a staff member to serve as {{ assigningDiv?.head_title }} for
                        <span class="font-medium text-foreground">{{ assigningDiv?.name }}</span>
                        this session.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitAssign">
                    <SchoolUserSelect
                        v-model="assignForm.user_id"
                        label="Staff Member"
                        hasRelation="staffProfile"
                        :error="assignForm.errors.user_id"
                    />
                    <DialogFooter>
                        <Button type="button" variant="ghost" @click="showDialog = false">Cancel</Button>
                        <Button type="submit" :disabled="!assignForm.user_id || assignForm.processing">
                            <Loader2 v-if="assignForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Assign
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { edit } from '@/routes/school/session-management/sessions';
import { store as headsStore, destroy as headsDestroy } from '@/routes/school/class-management/divisions/heads';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
import { index as termsIndex } from '@/routes/school/session-management/sessions/terms';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck2, CalendarClock, CalendarDays, CheckCircle, ChevronRight, Clock, Edit, FileText, GraduationCap, Loader2, Trash2, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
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

interface Division {
    id: number;
    uuid: string;
    name: string;
    head_title: string;
}

interface HeadEntry {
    id: number;
    user_id: number;
    user: { id: number; name: string };
}

interface Props {
    session:   AcademicSession;
    divisions: Division[];
    heads:     Record<number, HeadEntry>;
}

const props = defineProps<Props>();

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

// ── Division Heads ─────────────────────────────────────────────────────────────
const showDialog   = ref(false);
const assigningDiv = ref<Division | null>(null);
const removing     = ref<number | null>(null);

const assignForm = useForm({
    user_id: undefined as number | undefined,
    academic_session_id: props.session.id,
});

const openDialog = (div: Division) => {
    assigningDiv.value = div;
    assignForm.user_id = props.heads[div.id]?.user_id ?? undefined;
    showDialog.value = true;
};

const submitAssign = () => {
    if (!assigningDiv.value) return;
    assignForm.post(headsStore.url({ division: assigningDiv.value.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            showDialog.value = false;
            assignForm.reset();
        },
    });
};

const removeHead = (div: Division) => {
    const head = props.heads[div.id];
    if (!head) return;
    removing.value = div.id;
    router.delete(
        headsDestroy.url({ division: div.uuid, division_head: head.id }),
        { preserveScroll: true, onFinish: () => { removing.value = null; } },
    );
};
</script>


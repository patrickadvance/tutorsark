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
            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" @click="editDialogOpen = true">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit Session
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    class="text-destructive hover:text-destructive"
                    :disabled="session.status === 'active'"
                    @click="deleteDialogOpen = true"
                >
                    <Trash2 class="mr-2 h-4 w-4" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- ── Main grid: left (2/3) + sidebar (1/3) ────────────────────── -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Left column (2/3) -->
            <div class="space-y-6 lg:col-span-2">
                <Tabs default-value="classes" class="space-y-0">
                    <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                        <div class="border-b px-1">
                            <TabsList class="h-11 gap-0 bg-transparent p-0">
                                <TabsTrigger
                                    value="classes"
                                    class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                                >
                                    <GraduationCap class="mr-1.5 inline h-3.5 w-3.5" />
                                    Classes
                                </TabsTrigger>
                                <TabsTrigger
                                    value="terms"
                                    class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                                >
                                    <CalendarDays class="mr-1.5 inline h-3.5 w-3.5" />
                                    Terms
                                </TabsTrigger>
                                <TabsTrigger
                                    value="heads"
                                    class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                                >
                                    <Users class="mr-1.5 inline h-3.5 w-3.5" />
                                    Division Heads
                                </TabsTrigger>
                            </TabsList>
                        </div>

                        <TabsContent value="classes" class="m-0">
                            <SessionAcademicClassesCard
                                :session-uuid="session.uuid"
                                :academic-classes="academicClasses"
                                :arms="arms"
                                :rooms="rooms"
                                :grading-systems="gradingSystems"
                                :teachers="teachers"
                                :used-arm-ids="usedArmIds"
                                :used-room-ids="usedRoomIds"
                            />
                        </TabsContent>

                        <TabsContent value="terms" class="m-0">
                            <SessionTermsCard
                                :session="session"
                                :terms="terms"
                                :term-names="termNames"
                            />
                        </TabsContent>

                        <TabsContent value="heads" class="m-0">
                            <DivisionHeadsCard
                                :session-id="session.id"
                                :divisions="divisions"
                                :heads="heads"
                            />
                        </TabsContent>
                    </div>
                </Tabs>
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

        <!-- ── Session Form Dialog ─────────────────────────────────────────── -->
        <SessionFormDialog
            v-model:open="editDialogOpen"
            :session="session"
            :multiple-academic-sessions="multiple_academic_sessions"
        />

        <!-- ── Delete Session Dialog ─────────────────────────────────────────── -->
        <AlertDialog v-model:open="deleteDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Academic Session?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This will permanently delete <span class="font-medium text-foreground">{{ session.name }}</span> and all its data. This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="confirmDelete"
                    >
                        Delete Session
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { destroy, index as sessionsIndex } from '@/routes/school/session-management/sessions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import SessionFormDialog from './partials/SessionFormDialog.vue';
import DivisionHeadsCard from './partials/DivisionHeadsCard.vue';
import SessionTermsCard from './partials/SessionTermsCard.vue';
import SessionAcademicClassesCard from './partials/SessionAcademicClassesCard.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { router } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck2, CalendarClock, CalendarDays, CheckCircle, Clock, Edit, FileText, GraduationCap, Trash2, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface AcademicSession {
    id: number;
    uuid: string;
    name: string;
    code: string;
    description?: string;
    status: string;
    year: number;
    batch?: string;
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

interface Term {
    uuid: string;
    name: string;
    academic_session_id: number;
    position: number;
    start_date: string;
    end_date: string;
    description?: string;
    status: string;
}

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    classRoom: { name: string } | null;
    teacher: { name: string } | null;
}

interface Arm { id: number; label: string }
interface ClassRoom { id: number; name: string }
interface GradingSystem { uuid: string; name: string }
interface Teacher { id: number; name: string }

interface Props {
    session:                     AcademicSession;
    divisions:                   Division[];
    heads:                       Record<number, HeadEntry>;
    terms:                       Term[];
    termNames:                   string[];
    academicClasses:             AcademicClass[];
    arms:                        Arm[];
    rooms:                       ClassRoom[];
    gradingSystems:              GradingSystem[];
    teachers:                    Teacher[];
    usedArmIds:                  number[];
    usedRoomIds:                 number[];
    multiple_academic_sessions:  boolean;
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

// ── Session edit / delete ──────────────────────────────────────────────────────
const editDialogOpen   = ref(false);
const deleteDialogOpen = ref(false);

const confirmDelete = () => {
    router.delete(destroy.url({ session: props.session.uuid }), {
        onSuccess: () => router.visit(sessionsIndex.url()),
    });
};
</script>


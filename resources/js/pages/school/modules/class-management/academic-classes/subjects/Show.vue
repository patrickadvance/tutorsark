<template>
    <SchoolLayout container :title="`${allocation.subject.name} – ${academicClass.name}`" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Page Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight">{{ allocation.subject.name }}</h2>
                    <Badge variant="outline" class="font-mono text-xs">{{ allocation.subject.code }}</Badge>
                    <Badge :variant="typeBadgeVariant(allocation.subject.type)" class="text-xs">
                        {{ capitalize(allocation.subject.type) }}
                    </Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ academicClass.name }}
                    <span v-if="academicClass.session"> &middot; {{ academicClass.session.name }}</span>
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <Link :href="scoresRedirect.url({ academic_class: academicClass.uuid, subject: allocation.subject.uuid })">
                    <Button variant="outline" size="sm">
                        <ClipboardEdit class="mr-1.5 h-3.5 w-3.5" />
                        Score Sheet
                    </Button>
                </Link>
                <Button variant="outline" size="sm" @click="editDialogOpen = true">
                    <Pencil class="mr-1.5 h-3.5 w-3.5" />
                    Change Teacher
                </Button>
                <Button
                    variant="destructive"
                    size="sm"
                    :disabled="hasScores"
                    :title="hasScores ? 'Cannot remove — scores have been recorded for this subject' : undefined"
                    @click="deleteDialogOpen = true"
                >
                    <Trash2 class="mr-1.5 h-3.5 w-3.5" />
                    Remove
                </Button>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted">
                        <User class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">Assigned Teacher</p>
                        <p class="truncate font-semibold">{{ allocation.teacher?.name ?? 'Not assigned' }}</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted">
                        <GraduationCap class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">Academic Class</p>
                        <p class="truncate font-semibold">{{ academicClass.name }}</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted">
                        <CalendarDays class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">Session</p>
                        <p class="truncate font-semibold">{{ academicClass.session?.name ?? '—' }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Change Teacher Dialog -->
        <Dialog v-model:open="editDialogOpen">
            <DialogScrollContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Change Teacher</DialogTitle>
                    <DialogDescription>
                        Update the assigned teacher for
                        <span class="font-medium text-foreground">{{ allocation.subject.name }}</span>.
                    </DialogDescription>
                </DialogHeader>
                <form id="edit-teacher-form" class="space-y-4 py-2" @submit.prevent="submitEditTeacher">
                    <SchoolUserSelect
                        v-model="editForm.teacher_id"
                        label="Assigned Teacher"
                        has-relation="staffProfile"
                        :required="true"
                        :error="editForm.errors.teacher_id"
                    />
                </form>
                <DialogFooter>
                    <Button variant="ghost" @click="editDialogOpen = false">Cancel</Button>
                    <Button
                        type="submit"
                        form="edit-teacher-form"
                        :disabled="editForm.processing || !editForm.teacher_id"
                    >
                        <Loader2 v-if="editForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Save Changes
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>

        <!-- Remove Allocation -->
        <AlertDialog v-model:open="deleteDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Remove Subject Allocation?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This will remove
                        <span class="font-medium text-foreground">{{ allocation.subject.name }}</span>
                        from
                        <span class="font-medium text-foreground">{{ academicClass.name }}</span>.
                        This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="confirmDelete"
                    >
                        Remove
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as indexRoute, update, destroy } from '@/routes/school/class-management/academic-classes/subjects';
import { redirect as scoresRedirect } from '@/routes/school/class-management/academic-classes/subjects/scores';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, ClipboardEdit, GraduationCap, Loader2, Pencil, Trash2, User } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface AcademicClass {
    uuid: string;
    name: string;
    session: { uuid: string; name: string } | null;
}

interface Allocation {
    uuid: string;
    subject: { uuid: string; name: string; code: string; type: string };
    teacher: { id: number; name: string } | null;
}

interface Props {
    academicClass: AcademicClass;
    allocation: Allocation;
    hasScores: boolean;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
        href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    {
        title: props.academicClass.name,
        href: indexRoute.url({ academic_class: props.academicClass.uuid }),
    },
    {
        title: 'Subjects',
        href: indexRoute.url({ academic_class: props.academicClass.uuid }),
    },
    { title: props.allocation.subject.name, href: '#' },
]);

// — Change teacher —
const editDialogOpen = ref(false);
const editForm       = useForm({ teacher_id: undefined as number | undefined });

watch(editDialogOpen, (open) => {
    if (open) {
        editForm.teacher_id = props.allocation.teacher?.id ?? undefined;
        editForm.clearErrors();
    }
});

const submitEditTeacher = () => {
    editForm.put(
        update.url({ academic_class: props.academicClass.uuid, subject: props.allocation.uuid }),
        { onSuccess: () => { editDialogOpen.value = false; } },
    );
};

// — Remove allocation —
const deleteDialogOpen = ref(false);

const confirmDelete = () => {
    router.delete(
        destroy.url({ academic_class: props.academicClass.uuid, subject: props.allocation.uuid }),
        { onSuccess: () => router.visit(indexRoute.url({ academic_class: props.academicClass.uuid })) },
    );
};

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const typeBadgeVariant = (type: string): 'default' | 'secondary' | 'outline' => {
    if (type === 'core') return 'default';
    if (type === 'elective') return 'secondary';
    return 'outline';
};
</script>

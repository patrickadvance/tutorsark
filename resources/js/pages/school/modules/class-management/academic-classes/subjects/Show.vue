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

        <!-- Textbooks -->
        <Card>
            <CardHeader class="border-b py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <BookOpen class="h-4 w-4 text-muted-foreground" />
                        <CardTitle class="text-sm font-semibold">Textbooks</CardTitle>
                        <Badge variant="secondary" class="text-xs font-semibold">{{ attachedTextbooks.length }}</Badge>
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        :disabled="availableTextbooks.length === 0"
                        :title="availableTextbooks.length === 0 ? 'All active textbooks are already attached' : undefined"
                        @click="attachDialogOpen = true"
                    >
                        <Plus class="mr-1.5 h-3.5 w-3.5" />
                        Add Textbook
                    </Button>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="h-9 text-xs">Title</TableHead>
                            <TableHead class="h-9 text-xs hidden sm:table-cell">Author</TableHead>
                            <TableHead class="h-9 text-xs hidden md:table-cell">Edition</TableHead>
                            <TableHead class="h-9 text-xs hidden lg:table-cell">Resources</TableHead>
                            <TableHead class="h-9 w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="attachedTextbooks.length === 0">
                            <TableCell colspan="5" class="py-8 text-center text-sm text-muted-foreground">
                                No textbooks added to this subject yet.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="book in attachedTextbooks" :key="book.uuid">
                            <TableCell class="py-2.5 font-medium">{{ book.title }}</TableCell>
                            <TableCell class="py-2.5 hidden sm:table-cell text-sm text-muted-foreground">
                                {{ book.author || '—' }}
                            </TableCell>
                            <TableCell class="py-2.5 hidden md:table-cell text-sm text-muted-foreground">
                                {{ book.edition || '—' }}
                            </TableCell>
                            <TableCell class="py-2.5 hidden lg:table-cell">
                                <div class="flex items-center gap-1.5">
                                    <Badge v-if="book.file_original_name" variant="secondary" class="text-xs gap-1">
                                        <FileText class="h-3 w-3" /> File
                                    </Badge>
                                    <Badge v-if="book.external_url" variant="outline" class="text-xs gap-1">
                                        <Link2 class="h-3 w-3" /> URL
                                    </Badge>
                                    <span v-if="!book.file_original_name && !book.external_url" class="text-xs text-muted-foreground">—</span>
                                </div>
                            </TableCell>
                            <TableCell class="py-2.5 text-right">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    title="Remove"
                                    class="text-destructive hover:text-destructive"
                                    @click="detach(book.uuid)"
                                >
                                    <X class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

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

        <!-- Attach Textbook Dialog -->
        <Dialog v-model:open="attachDialogOpen">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Add Textbook</DialogTitle>
                    <DialogDescription>
                        Select a textbook to add to <span class="font-medium text-foreground">{{ allocation.subject.name }}</span>.
                    </DialogDescription>
                </DialogHeader>
                <div class="space-y-3 py-2">
                    <Input v-model="attachSearch" placeholder="Search textbooks..." />
                    <div class="max-h-64 overflow-y-auto divide-y rounded-md border">
                        <p v-if="filteredAvailable.length === 0" class="py-4 text-center text-sm text-muted-foreground">
                            No textbooks found.
                        </p>
                        <button
                            v-for="book in filteredAvailable"
                            :key="book.uuid"
                            type="button"
                            class="w-full px-3 py-2.5 text-left text-sm transition-colors hover:bg-muted"
                            :class="{ 'bg-primary/10 font-medium': selectedTextbook === book.uuid }"
                            @click="selectedTextbook = book.uuid"
                        >
                            <div>{{ book.title }}</div>
                            <div class="text-xs text-muted-foreground">
                                <span v-if="book.author">{{ book.author }}</span>
                                <span v-if="book.author && book.edition"> &middot; </span>
                                <span v-if="book.edition">{{ book.edition }}</span>
                            </div>
                        </button>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="ghost" @click="attachDialogOpen = false">Cancel</Button>
                    <Button :disabled="!selectedTextbook || attachForm.processing" @click="attach">
                        <Loader2 v-if="attachForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Add
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as indexRoute, update, destroy } from '@/routes/school/class-management/academic-classes/subjects';
import { store as textbookStore, destroy as textbookDestroy } from '@/routes/school/class-management/academic-classes/subjects/textbooks';
import { redirect as scoresRedirect } from '@/routes/school/class-management/academic-classes/subjects/scores';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { BookOpen, CalendarDays, ClipboardEdit, FileText, GraduationCap, Link2, Loader2, Pencil, Plus, Trash2, User, X } from 'lucide-vue-next';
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

interface AttachedTextbook {
    uuid: string;
    title: string;
    author?: string | null;
    edition?: string | null;
    file_original_name?: string | null;
    external_url?: string | null;
    is_active: boolean;
}

interface AvailableTextbook {
    uuid: string;
    title: string;
    author?: string | null;
    edition?: string | null;
}

interface Props {
    academicClass: AcademicClass;
    allocation: Allocation;
    attachedTextbooks: AttachedTextbook[];
    availableTextbooks: AvailableTextbook[];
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

// — Attach textbook —
const attachDialogOpen  = ref(false);
const attachSearch      = ref('');
const selectedTextbook  = ref<string | null>(null);
const attachForm        = useForm({ textbook_uuid: '' });

const filteredAvailable = computed(() => {
    const q = attachSearch.value.toLowerCase();
    if (!q) return props.availableTextbooks;
    return props.availableTextbooks.filter(
        (b) =>
            b.title.toLowerCase().includes(q) ||
            b.author?.toLowerCase().includes(q) ||
            b.edition?.toLowerCase().includes(q),
    );
});

const attach = () => {
    if (!selectedTextbook.value) return;
    attachForm.textbook_uuid = selectedTextbook.value;
    attachForm.post(
        textbookStore.url({ academic_class: props.academicClass.uuid, subject: props.allocation.uuid }),
        {
            onSuccess: () => {
                attachDialogOpen.value = false;
                selectedTextbook.value = null;
                attachSearch.value     = '';
            },
        },
    );
};

const detach = (textbookUuid: string) => {
    router.delete(
        textbookDestroy.url({
            academic_class: props.academicClass.uuid,
            subject:        props.allocation.uuid,
            textbook:       textbookUuid,
        }),
        { preserveScroll: true },
    );
};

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

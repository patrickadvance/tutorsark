<template>
    <div>
        <div class="border-b px-4 py-3">
            <div class="flex items-start justify-between">
                <div>
                    <p class="font-semibold">Terms</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">Manage academic terms for this session.</p>
                </div>
                <div class="flex items-center gap-2">
                    <Badge variant="outline" class="shrink-0">
                        {{ terms.length }} / {{ session.max_terms }}
                    </Badge>
                    <Button
                        size="sm"
                        :disabled="terms.length >= session.max_terms"
                        @click="openCreate"
                    >
                        <Plus class="mr-1.5 h-3.5 w-3.5" />
                        Add Term
                    </Button>
                </div>
            </div>
            <p v-if="terms.length >= session.max_terms" class="mt-1 text-xs text-muted-foreground">
                Maximum of {{ session.max_terms }} term(s) reached.
            </p>
        </div>
        <div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead class="w-10">#</TableHead>
                        <TableHead>Name</TableHead>
                        <TableHead>Start Date</TableHead>
                        <TableHead>End Date</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="terms.length === 0">
                        <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                            No terms yet. Add the first term to get started.
                        </TableCell>
                    </TableRow>
                    <TableRow v-for="term in terms" :key="term.uuid">
                        <TableCell class="text-muted-foreground">{{ term.position }}</TableCell>
                        <TableCell class="font-medium">{{ term.name }}</TableCell>
                        <TableCell class="text-muted-foreground">{{ term.start_date ?? '—' }}</TableCell>
                        <TableCell class="text-muted-foreground">{{ term.end_date ?? '—' }}</TableCell>
                        <TableCell>
                            <Badge :variant="termStatusVariant(term.status)">{{ termStatusLabel(term.status) }}</Badge>
                        </TableCell>
                        <TableCell class="text-right">
                            <div class="flex justify-end gap-1">
                                <Link :href="show.url({ term: term.uuid })">
                                    <Button variant="ghost" size="sm" title="View">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                                <Button variant="ghost" size="sm" title="Edit" @click="openEdit(term)">
                                    <Edit class="h-4 w-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    title="Delete"
                                    :disabled="term.status === 'active'"
                                    @click="confirmDelete(term)"
                                >
                                    <Trash2 class="h-4 w-4 text-destructive" />
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </div>

    <!-- Term Form Dialog -->
    <TermFormDialog
        v-model:open="dialogOpen"
        :session="session"
        :term="editingTerm ?? undefined"
        :term-names="termNames"
    />

    <!-- Delete Confirmation -->
    <AlertDialog v-model:open="deleteDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Term?</AlertDialogTitle>
                <AlertDialogDescription>
                    This will permanently delete
                    <span class="font-medium text-foreground">{{ deletingTerm?.name }}</span>.
                    This action cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="submitDelete"
                >
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { destroy } from '@/routes/school/session-management/sessions/terms';
import { show } from '@/routes/school/session-management/terms';
import TermFormDialog from './TermFormDialog.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Link, router } from '@inertiajs/vue3';
import { Edit, Eye, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Session {
    id: number;
    uuid: string;
    name: string;
    max_terms: number;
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

const props = defineProps<{
    session: Session;
    terms: Term[];
    termNames: string[];
}>();

const dialogOpen  = ref(false);
const editingTerm = ref<Term | null>(null);

const openCreate = () => {
    editingTerm.value = null;
    dialogOpen.value  = true;
};

const openEdit = (term: Term) => {
    editingTerm.value = term;
    dialogOpen.value  = true;
};

// ─── Status helpers ───────────────────────────────────────────────────────────
const TERM_STATUSES: Record<string, { label: string; variant: 'success' | 'info' | 'secondary' | 'outline' }> = {
    active:    { label: 'Active',    variant: 'success' },
    upcoming:  { label: 'Upcoming',  variant: 'info' },
    completed: { label: 'Completed', variant: 'secondary' },
    draft:     { label: 'Draft',     variant: 'outline' },
};

const termStatusVariant = (status: string) => TERM_STATUSES[status]?.variant ?? 'outline';
const termStatusLabel   = (status: string) => TERM_STATUSES[status]?.label   ?? status;

const deleteDialogOpen = ref(false);
const deletingTerm     = ref<Term | null>(null);

const confirmDelete = (term: Term) => {
    if (term.status === 'active') return;
    deletingTerm.value     = term;
    deleteDialogOpen.value = true;
};

const submitDelete = () => {
    if (!deletingTerm.value) return;
    router.delete(destroy.url({ session: props.session.uuid, term: deletingTerm.value.uuid }), {
        preserveScroll: true,
        onFinish: () => { deletingTerm.value = null; },
    });
};
</script>

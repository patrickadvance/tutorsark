<template>
    <SchoolLayout container :title="`${session.name} – Terms`" class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-muted-foreground">
                    <Link :href="sessionShow.url({ session: session.uuid })" class="hover:underline">
                        {{ session.name }}
                    </Link>
                    <span class="mx-1">/</span>
                    <span>Terms</span>
                </p>
                <h2 class="text-3xl font-bold tracking-tight">Terms</h2>
                <p class="text-muted-foreground">Manage terms for this academic session</p>
            </div>
            <div class="flex items-center gap-2">
                <Button
                    :disabled="terms.length >= session.max_terms"
                    @click="openCreate"
                >
                    <Plus class="mr-2 h-4 w-4" />
                    Add Term
                </Button>
                <Link :href="sessionShow.url({ session: session.uuid })">
                    <Button variant="ghost">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Limit notice -->
        <p v-if="terms.length >= session.max_terms" class="text-sm text-muted-foreground">
            Maximum of {{ session.max_terms }} term(s) reached for this session.
        </p>

        <!-- Terms table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>#</TableHead>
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
                                No terms yet. Add the first term to this session.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="term in terms" :key="term.uuid">
                            <TableCell class="text-muted-foreground w-10">{{ term.position }}</TableCell>
                            <TableCell class="font-medium">{{ term.name }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ term.start_date ?? '—' }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ term.end_date ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge v-if="term.status === 'active'" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                                    <CheckCircle class="mr-1 h-3 w-3" />Active
                                </Badge>
                                <Badge v-else-if="term.status === 'upcoming'" class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">
                                    <Clock class="mr-1 h-3 w-3" />Upcoming
                                </Badge>
                                <Badge v-else-if="term.status === 'completed'" variant="secondary">Completed</Badge>
                                <Badge v-else variant="outline">Draft</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit term" @click="openEdit(term)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Delete term"
                                        :disabled="term.status === 'active'"
                                        @click="deleteTerm(term)"
                                    >
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </SchoolLayout>

    <TermFormDialog
        v-model:open="dialogOpen"
        :session="session"
        :term="editingTerm ?? undefined"
        :term-names="termNames"
    />
</template>

<script setup lang="ts">
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { destroy } from '@/routes/school/session-management/sessions/terms';
import TermFormDialog from '../partials/TermFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle, Clock, Edit, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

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

interface Session {
    id: number;
    uuid: string;
    name: string;
    status: string;
    max_terms: number;
}

interface Props {
    session: Session;
    terms: Term[];
    termNames: string[];
}

const props = defineProps<Props>();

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

const deleteTerm = (term: Term) => {
    if (term.status === 'active') return;
    if (confirm(`Delete "${term.name}"? This cannot be undone.`)) {
        router.delete(destroy.url({ session: props.session.uuid, term: term.uuid }), {
            preserveScroll: true,
        });
    }
};
</script>

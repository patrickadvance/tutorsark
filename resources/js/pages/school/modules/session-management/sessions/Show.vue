<template>
    <SchoolLayout container :title="session.name" class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">{{ session.name }}</h2>
                <p class="text-muted-foreground">Academic session overview and terms</p>
            </div>
            <div class="flex items-center space-x-2">
                <Button v-if="!session.is_current" variant="outline" @click="makeCurrent">
                    <CheckCircle class="mr-2 h-4 w-4 text-green-600" />
                    Set as Current
                </Button>
                <Link :href="edit.url({ session: session.uuid })">
                    <Button variant="outline">
                        <Edit class="mr-2 h-4 w-4" />
                        Edit
                    </Button>
                </Link>
                <Link :href="sessionsIndex.url()">
                    <Button variant="ghost">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Session details cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-4">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Status</CardDescription>
                </CardHeader>
                <CardContent>
                    <Badge v-if="session.is_current" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                        <CheckCircle class="mr-1 h-3 w-3" />
                        Current Session
                    </Badge>
                    <Badge v-else variant="secondary">Inactive</Badge>
                </CardContent>
            </Card>
             <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Max. Terms</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ session.max_terms ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">Maximum number of terms allowed</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Session Start</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ session.start_date ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">From first term start date</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Session End</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ session.end_date ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">From last term end date</p>
                </CardContent>
            </Card>
        </div>

        <!-- Description -->
        <Card v-if="session.description">
            <CardHeader>
                <CardTitle class="text-base">Description</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-muted-foreground">{{ session.description }}</p>
            </CardContent>
        </Card>

        <!-- Terms -->
        <Card>
            <CardHeader>
                <div class="flex items-center justify-between">
                    <div>
                        <CardTitle>Terms</CardTitle>
                        <CardDescription>All terms in this academic session</CardDescription>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <Button size="sm" :disabled="session.terms.length >= session.max_terms" @click="openCreate">
                            <Plus class="mr-2 h-4 w-4" />
                            Add Term
                        </Button>
                        <p v-if="session.terms.length >= session.max_terms" class="text-xs text-muted-foreground">
                            Maximum of {{ session.max_terms }} term(s) reached.
                        </p>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Position</TableHead>
                            <TableHead>Start Date</TableHead>
                            <TableHead>End Date</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="session.terms.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No terms yet. Add the first term to this session.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="term in session.terms" :key="term.uuid">
                            <TableCell class="font-medium">{{ term.name }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ term.position }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ term.start_date }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ term.end_date }}</TableCell>
                            <TableCell>
                                <div class="flex flex-wrap gap-1">
                                    <Badge v-if="term.status === 'upcoming'" class="bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-100">Upcoming</Badge>
                                    <Badge v-else-if="term.status === 'ongoing'" class="bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100">Ongoing</Badge>
                                    <Badge v-else-if="term.status === 'completed'" variant="secondary">Completed</Badge>
                                    <Badge v-else-if="term.status === 'cancelled'" class="bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-100">Cancelled</Badge>
                                    <Badge v-if="term.is_current" class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-100">
                                        <CheckCircle class="mr-1 h-3 w-3" />Current
                                    </Badge>
                                </div>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Button v-if="!term.is_current" variant="ghost" size="sm" title="Set as current" @click="makeTermCurrent(term)">
                                        <CheckCircle class="h-4 w-4 text-green-600" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Edit term" @click="openEdit(term)">
                                        <Edit class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete term" :disabled="term.is_current" @click="deleteTerm(term)">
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
        :session="{ id: session.id, uuid: session.uuid, name: session.name, max_terms: session.max_terms }"
        :term="editingTerm ?? undefined"
        :term-names="termNames"
    />
</template>

<script setup lang="ts">
import { index as sessionsIndex, edit, setCurrent } from '@/routes/school/session-management/sessions';
import { destroy as termDestroy, setCurrent as termSetCurrent } from '@/routes/school/session-management/terms';
import TermFormDialog from './partials/TermFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle, Edit, Plus, Trash2 } from 'lucide-vue-next';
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
    is_current: boolean;
}

interface AcademicSession {
    id: number;
    uuid: string;
    name: string;
    description?: string;
    is_current: boolean;
    max_terms: number;
    start_date?: string;
    end_date?: string;
    terms: Term[];
}

interface Props {
    session: AcademicSession;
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

const makeCurrent = () => {
    if (confirm(`Set "${props.session.name}" as the current academic session?`)) {
        router.patch(setCurrent.url({ session: props.session.uuid }));
    }
};

const makeTermCurrent = (term: Term) => {
    if (confirm(`Set "${term.name}" as the current term?`)) {
        router.patch(termSetCurrent.url({ term: term.uuid }));
    }
};

const deleteTerm = (term: Term) => {
    if (term.is_current) return;
    if (confirm(`Delete "${term.name}"? This cannot be undone.`)) {
        router.delete(termDestroy.url({ term: term.uuid }));
    }
};
</script>

<template>
    <SchoolLayout container :title="`${division.name} – Periods`" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ division.name }} – Periods</h2>
                <p class="text-muted-foreground">Bell schedule for this division.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Period
            </Button>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Start</TableHead>
                            <TableHead>End</TableHead>
                            <TableHead>Break?</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="periods.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">
                                No periods yet. Add one to define the bell schedule.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="period in periods" :key="period.uuid">
                            <TableCell class="font-medium">{{ period.name }}</TableCell>
                            <TableCell>{{ period.start_time }}</TableCell>
                            <TableCell>{{ period.end_time }}</TableCell>
                            <TableCell>
                                <Badge v-if="period.is_break" variant="secondary">Break</Badge>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(period)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Delete"
                                        class="text-destructive hover:text-destructive"
                                        @click="confirmDelete(period)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Create / Edit Dialog -->
        <Dialog v-model:open="formDialog.open">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ formDialog.period ? 'Edit Period' : 'Add Period' }}</DialogTitle>
                    <DialogDescription>
                        {{ formDialog.period ? 'Update this period.' : 'Add a new period to the bell schedule.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <!-- Name -->
                    <div class="space-y-1.5">
                        <Label for="p-name">Name <span class="text-destructive">*</span></Label>
                        <Input id="p-name" v-model="form.name" placeholder="e.g. Period 1" />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <!-- Start Time -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label for="p-start">Start <span class="text-destructive">*</span></Label>
                            <Input id="p-start" v-model="form.start_time" type="time" />
                            <p v-if="form.errors.start_time" class="text-xs text-destructive">{{ form.errors.start_time }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="p-end">End <span class="text-destructive">*</span></Label>
                            <Input id="p-end" v-model="form.end_time" type="time" />
                            <p v-if="form.errors.end_time" class="text-xs text-destructive">{{ form.errors.end_time }}</p>
                        </div>
                    </div>

                    <!-- Is Break -->
                    <div class="flex items-center gap-3">
                        <Switch id="p-break" v-model:model-value="form.is_break" />
                        <Label for="p-break" class="cursor-pointer">This is a break / recess period</Label>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="formDialog.open = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving…' : 'Save' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>

        <!-- Delete confirmation -->
        <AlertDialog v-model:open="deleteDialog.open">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Period?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Delete <strong>{{ deleteDialog.period?.name }}</strong>? Existing timetable entries using this period will also be affected.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="deletePeriod"
                    >
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import {
    index as periodsIndex,
    store as periodsStore,
    update as periodsUpdate,
    destroy as periodsDestroy,
} from '@/routes/school/class-management/divisions/periods';
import { index as divisionsRoute } from '@/routes/school/class-management/divisions';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

// ── Types ──────────────────────────────────────────────────────────────────────

interface PeriodItem {
    uuid: string;
    name: string;
    start_time: string;
    end_time: string;
    is_break: boolean;
}

interface Props {
    division: { uuid: string; name: string };
    periods: PeriodItem[];
}

const props = defineProps<Props>();

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Divisions', href: divisionsRoute.url() },
    { title: props.division.name, href: periodsIndex.url({ division: props.division.uuid }) },
];

// ── Form dialog ────────────────────────────────────────────────────────────────

const formDialog = reactive<{ open: boolean; period: PeriodItem | null }>({
    open: false,
    period: null,
});

const form = useForm({
    name: '',
    start_time: '',
    end_time: '',
    is_break: false,
});

function openCreate() {
    formDialog.period = null;
    form.reset();
    form.is_break = false;
    form.clearErrors();
    formDialog.open = true;
}

function openEdit(period: PeriodItem) {
    formDialog.period = period;
    form.name = period.name;
    form.start_time = period.start_time;
    form.end_time = period.end_time;
    form.is_break = period.is_break;
    form.clearErrors();
    formDialog.open = true;
}

function submitForm() {
    const options = {
        preserveScroll: true,
        onSuccess: () => { formDialog.open = false; },
    };

    if (formDialog.period) {
        form.put(
            periodsUpdate.url({ division: props.division.uuid, period: formDialog.period.uuid }),
            options,
        );
    } else {
        form.post(periodsStore.url({ division: props.division.uuid }), options);
    }
}

// ── Delete dialog ──────────────────────────────────────────────────────────────

const deleteDialog = reactive<{ open: boolean; period: PeriodItem | null }>({
    open: false,
    period: null,
});

function confirmDelete(period: PeriodItem) {
    deleteDialog.period = period;
    deleteDialog.open = true;
}

function deletePeriod() {
    if (!deleteDialog.period) return;
    router.delete(
        periodsDestroy.url({ division: props.division.uuid, period: deleteDialog.period.uuid }),
        { preserveScroll: true, onSuccess: () => { deleteDialog.open = false; } },
    );
}
</script>

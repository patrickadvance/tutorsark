<template>
    <SchoolLayout container title="Book Copies" class="space-y-4" :breadcrumbs="breadcrumbs">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-2xl">{{ book.title }}</h2>
                <p class="text-sm text-muted-foreground">{{ book.author }} · {{ book.total_copies }} copies · {{ book.available_copies }} available</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Copy
            </Button>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Barcode</TableHead>
                            <TableHead>Condition</TableHead>
                            <TableHead>Source</TableHead>
                            <TableHead>Acquired</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Notes</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="copies.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">No copies found. Add the first copy above.</TableCell>
                        </TableRow>
                        <TableRow v-for="copy in copies" :key="copy.uuid">
                            <TableCell><Badge variant="outline" class="font-mono text-xs">{{ copy.barcode }}</Badge></TableCell>
                            <TableCell>
                                <Badge :variant="(conditionVariant(copy.condition) as any)">{{ conditionLabel(copy.condition) }}</Badge>
                            </TableCell>
                            <TableCell class="capitalize">{{ copy.source }}</TableCell>
                            <TableCell>{{ copy.acquisition_date ? formatDate(copy.acquisition_date) : '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="(statusVariant(copy.status) as any)">{{ statusLabel(copy.status) }}</Badge>
                            </TableCell>
                            <TableCell class="max-w-40 truncate text-xs text-muted-foreground">{{ copy.notes || '—' }}</TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="icon" title="Edit" @click="openEdit(copy)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="icon" class="text-destructive hover:text-destructive" title="Delete" @click="confirmDelete(copy)">
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </SchoolLayout>

    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ editTarget ? 'Edit Copy' : 'Add Copy' }}</DialogTitle>
                <DialogDescription>{{ book.title }}</DialogDescription>
            </DialogHeader>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Barcode <span class="text-destructive">*</span></Label>
                    <Input v-model="form.barcode" placeholder="LIB-001-0001" />
                    <InputError :message="form.errors.barcode" />
                </div>
                <div class="space-y-1.5">
                    <Label>Condition <span class="text-destructive">*</span></Label>
                    <Select v-model="form.condition">
                        <SelectTrigger><SelectValue placeholder="Select condition" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="opt in conditions" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.condition" />
                </div>
                <div class="space-y-1.5">
                    <Label>Source <span class="text-destructive">*</span></Label>
                    <Select v-model="form.source">
                        <SelectTrigger><SelectValue placeholder="Select source" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="purchased">Purchased</SelectItem>
                            <SelectItem value="donated">Donated</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.source" />
                </div>
                <div class="space-y-1.5">
                    <Label>Status <span class="text-destructive">*</span></Label>
                    <Select v-model="form.status">
                        <SelectTrigger><SelectValue placeholder="Select status" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="opt in statuses" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.status" />
                </div>
                <div class="space-y-1.5">
                    <Label>Acquisition Date</Label>
                    <Input v-model="form.acquisition_date" type="date" />
                    <InputError :message="form.errors.acquisition_date" />
                </div>
                <div class="space-y-1.5">
                    <Label>Cost</Label>
                    <Input v-model="(form.cost as any)" type="number" min="0" step="0.01" placeholder="0.00" />
                    <InputError :message="form.errors.cost" />
                </div>
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Notes</Label>
                    <Textarea v-model="form.notes" placeholder="Any notes about this copy…" />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : editTarget ? 'Save Changes' : 'Add Copy' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Remove Copy</AlertDialogTitle>
                <AlertDialogDescription>Remove copy <strong>{{ deleteTarget?.barcode }}</strong>?</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive hover:bg-destructive/90" @click="deleteCopy">Remove</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Loader2, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface BookCopy { uuid: string; barcode: string; condition: string; source: string; acquisition_date: string | null; cost: number | null; status: string; notes: string | null; }
interface Book { uuid: string; title: string; author: string; total_copies: number; available_copies: number; }
interface Library { uuid: string; name: string; }
interface EnumOption { value: string; label: string; variant: string; }

const props = defineProps<{
    library: Library;
    book: Book;
    copies: BookCopy[];
    conditions: EnumOption[];
    statuses: EnumOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: props.library.name, href: `/library-management/libraries/${props.library.uuid}` },
    { title: 'Books', href: `/library-management/libraries/${props.library.uuid}/books` },
    { title: props.book.title, href: `/library-management/libraries/${props.library.uuid}/books/${props.book.uuid}` },
    { title: 'Copies', href: '#' },
];

const baseUrl = `/library-management/libraries/${props.library.uuid}/books/${props.book.uuid}/copies`;
const dialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const editTarget = ref<BookCopy | null>(null);
const deleteTarget = ref<BookCopy | null>(null);

const form = useForm({ barcode: '', condition: 'good', source: 'purchased', acquisition_date: '', cost: null as number | null, status: 'available', notes: '' });

function openCreate() { editTarget.value = null; form.reset(); form.condition = 'good'; form.source = 'purchased'; form.status = 'available'; dialogOpen.value = true; }

function openEdit(copy: BookCopy) {
    editTarget.value = copy;
    form.barcode = copy.barcode;
    form.condition = copy.condition;
    form.source = copy.source;
    form.acquisition_date = copy.acquisition_date ?? '';
    form.cost = copy.cost;
    form.status = copy.status;
    form.notes = copy.notes ?? '';
    dialogOpen.value = true;
}

function submit() {
    if (editTarget.value) {
        form.patch(`${baseUrl}/${editTarget.value.uuid}`, { onSuccess: () => { dialogOpen.value = false; } });
    } else {
        form.post(baseUrl, { onSuccess: () => { dialogOpen.value = false; form.reset(); } });
    }
}

function confirmDelete(copy: BookCopy) { deleteTarget.value = copy; deleteDialogOpen.value = true; }
function deleteCopy() {
    if (!deleteTarget.value) return;
    router.delete(`${baseUrl}/${deleteTarget.value.uuid}`, { onSuccess: () => { deleteDialogOpen.value = false; } });
}

function conditionVariant(c: string) { return ({ good: 'success', fair: 'warning', damaged: 'destructive', lost: 'secondary' } as Record<string, string>)[c] ?? 'outline'; }
function conditionLabel(c: string) { return props.conditions.find(x => x.value === c)?.label ?? c; }
function statusVariant(s: string) { return props.statuses.find(x => x.value === s)?.variant ?? 'outline'; }
function statusLabel(s: string) { return props.statuses.find(x => x.value === s)?.label ?? s; }
function formatDate(d: string) { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); }
</script>

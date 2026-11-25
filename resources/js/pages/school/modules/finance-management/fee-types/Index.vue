<template>
    <SchoolLayout container title="Fee Types" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Fee Types</h2>
                <p class="text-muted-foreground">Define the categories of fees charged at this school</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                New Fee Type
            </Button>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <Input
                v-model="filters.search"
                placeholder="Search fee types..."
                class="w-full sm:max-w-sm"
                @input="search"
            />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Filter by status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Code</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden md:table-cell">Description</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="feeTypes.data.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">
                                No fee types found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="ft in feeTypes.data" :key="ft.uuid">
                            <TableCell class="font-medium">
                                <div class="flex items-center gap-2">
                                    {{ ft.name }}
                                    <Badge v-if="ft.is_system" variant="secondary" class="text-[10px] py-0 px-1.5">
                                        System
                                    </Badge>
                                </div>
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ ft.code }}</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="ft.is_active ? 'default' : 'secondary'">
                                    {{ ft.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden max-w-xs truncate text-muted-foreground md:table-cell">
                                {{ ft.description || '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <template v-if="ft.is_system">
                                        <span class="text-muted-foreground px-2">—</span>
                                    </template>
                                    <template v-else>
                                        <Button variant="ghost" size="sm" title="Edit" @click="openEdit(ft)">
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <AlertDialog v-if="ft.fee_structures_count === 0">
                                            <AlertDialogTrigger as-child>
                                                <Button variant="ghost" size="sm" title="Delete" class="text-destructive hover:text-destructive">
                                                    <Trash2 class="h-4 w-4" />
                                                </Button>
                                            </AlertDialogTrigger>
                                            <AlertDialogContent>
                                                <AlertDialogHeader>
                                                    <AlertDialogTitle>Delete Fee Type?</AlertDialogTitle>
                                                    <AlertDialogDescription>
                                                        Delete <strong>{{ ft.name }}</strong>? This cannot be undone.
                                                    </AlertDialogDescription>
                                                </AlertDialogHeader>
                                                <AlertDialogFooter>
                                                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                                                    <AlertDialogAction
                                                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                                        @click="deleteFeeType(ft.uuid)"
                                                    >
                                                        Delete
                                                    </AlertDialogAction>
                                                </AlertDialogFooter>
                                            </AlertDialogContent>
                                        </AlertDialog>
                                    </template>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="feeTypes.total > feeTypes.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ feeTypes.from }}–{{ feeTypes.to }} of {{ feeTypes.total }}</span>
            <div class="flex gap-2">
                <Link v-if="feeTypes.prev_page_url" :href="feeTypes.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="feeTypes.next_page_url" :href="feeTypes.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>

        <!-- Create / Edit Dialog -->
        <Dialog v-model:open="dialog.open">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ dialog.editing ? 'Edit Fee Type' : 'New Fee Type' }}</DialogTitle>
                    <DialogDescription>
                        {{ dialog.editing ? 'Update the fee type details.' : 'Add a new fee category.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Name -->
                    <div class="space-y-1.5">
                        <Label for="ft-name">Name <span class="text-destructive">*</span></Label>
                        <Input
                            id="ft-name"
                            v-model="form.name"
                            placeholder="e.g. School Fees"
                            :class="{ 'border-destructive': form.errors.name }"
                        />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <!-- Code -->
                    <div class="space-y-1.5">
                        <Label for="ft-code">Code <span class="text-destructive">*</span></Label>
                        <Input
                            id="ft-code"
                            v-model="form.code"
                            placeholder="e.g. SCH_FEE"
                            class="uppercase"
                            :class="{ 'border-destructive': form.errors.code }"
                            @input="form.code = (form.code as string).toUpperCase()"
                        />
                        <p v-if="form.errors.code" class="text-xs text-destructive">{{ form.errors.code }}</p>
                        <p class="text-xs text-muted-foreground">Uppercase letters, numbers, hyphens and underscores only.</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-1.5">
                        <Label for="ft-desc">Description</Label>
                        <Textarea
                            id="ft-desc"
                            v-model="form.description"
                            placeholder="Optional description…"
                            :rows="2"
                            class="resize-none"
                        />
                    </div>

                    <!-- Is Active -->
                    <div class="flex items-center gap-3">
                        <Switch id="ft-active" v-model:model-value="form.is_active" />
                        <Label for="ft-active">Active</Label>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="dialog.open = false" :disabled="form.processing">
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving…' : (dialog.editing ? 'Save Changes' : 'Create') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, store, update, destroy } from '@/routes/school/finance-management/fee-types';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface FeeType {
    uuid: string;
    name: string;
    code: string;
    description: string | null;
    is_active: boolean;
    is_system: boolean;
    fee_structures_count: number;
}

interface PaginatedFeeTypes {
    data: FeeType[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    feeTypes: PaginatedFeeTypes;
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Finance Management', href: index.url() },
    { title: 'Fee Types', href: '' },
];

// ── Filters ───────────────────────────────────────────────────────────────────

const filters = reactive({
    search: props.filters?.search ?? '',
    status: props.filters?.status ?? 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 400);
};

const applyFilters = () => {
    router.get(index.url(), { ...filters }, { preserveState: true, replace: true });
};

// ── Create / Edit Dialog ──────────────────────────────────────────────────────

const dialog = reactive({ open: false, editing: false, uuid: '' });

const form = useForm({
    name:        '',
    code:        '',
    description: '',
    is_active:   true,
});

const openCreate = () => {
    form.reset();
    form.is_active = true;
    dialog.editing = false;
    dialog.uuid    = '';
    dialog.open    = true;
};

const openEdit = (ft: FeeType) => {
    form.name        = ft.name;
    form.code        = ft.code;
    form.description = ft.description ?? '';
    form.is_active   = ft.is_active;
    dialog.editing   = true;
    dialog.uuid      = ft.uuid;
    dialog.open      = true;
};

const submit = () => {
    if (dialog.editing) {
        form.put(update.url({ fee_type: dialog.uuid }), {
            preserveScroll: true,
            onSuccess: () => { dialog.open = false; },
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => { dialog.open = false; },
        });
    }
};

// ── Delete ────────────────────────────────────────────────────────────────────

const deleteFeeType = (uuid: string) => {
    router.delete(destroy.url({ fee_type: uuid }), { preserveScroll: true });
};
</script>

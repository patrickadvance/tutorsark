<template>
    <SchoolLayout container title="Hostels" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Hostels</h2>
                <p class="text-muted-foreground">Manage boarding houses and their capacity</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Hostel
            </Button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search name, code, or location..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Hostel</TableHead>
                            <TableHead>Gender</TableHead>
                            <TableHead>Capacity</TableHead>
                            <TableHead>Rooms</TableHead>
                            <TableHead>Location</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="hostels.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">No hostels found.</TableCell>
                        </TableRow>
                        <TableRow v-for="hostel in hostels.data" :key="hostel.uuid">
                            <TableCell>
                                <Link :href="show.url(hostel)" class="font-medium hover:underline">{{ hostel.name }}</Link>
                                <div class="text-sm text-muted-foreground">{{ hostel.code || 'No code' }}</div>
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs capitalize">{{ getGenderOption(hostel.gender)?.label ?? hostel.gender }}</Badge>
                            </TableCell>
                            <TableCell>{{ hostel.capacity }}</TableCell>
                            <TableCell>{{ hostel.rooms_count }}</TableCell>
                            <TableCell>{{ hostel.location || '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusOption(hostel.status)?.variant ?? 'secondary') as any">
                                    {{ getStatusOption(hostel.status)?.label ?? hostel.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="View" as-child>
                                        <Link :href="show.url(hostel)">
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(hostel)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Change Status" @click="openStatus(hostel)">
                                        <RefreshCw class="h-4 w-4 text-blue-600" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete" @click="confirmDelete(hostel)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="hostels.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ hostels.from }} to {{ hostels.to }} of {{ hostels.total }} hostels
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!hostels.prev_page_url" @click="goToPage(hostels.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!hostels.next_page_url" @click="goToPage(hostels.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Hostel' : 'Add Hostel' }}</DialogTitle>
                <DialogDescription>Manage boarding house details and capacity.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="hostel-name">Hostel Name <span class="text-destructive">*</span></Label>
                        <Input id="hostel-name" v-model="form.name" placeholder="Block A Hostel" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="hostel-code">Code</Label>
                        <Input id="hostel-code" v-model="form.code" placeholder="HST-A" />
                        <InputError :message="form.errors.code" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="hostel-gender">Gender <span class="text-destructive">*</span></Label>
                        <Select v-model="form.gender">
                            <SelectTrigger id="hostel-gender"><SelectValue placeholder="Select gender" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="g in genders" :key="g.value" :value="g.value">{{ g.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.gender" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="hostel-capacity">Capacity <span class="text-destructive">*</span></Label>
                        <Input id="hostel-capacity" v-model="form.capacity" type="number" min="0" />
                        <InputError :message="form.errors.capacity" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="hostel-location">Location</Label>
                        <Input id="hostel-location" v-model="form.location" placeholder="North Wing" />
                        <InputError :message="form.errors.location" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="hostel-description">Description</Label>
                        <Textarea id="hostel-description" v-model="form.description" placeholder="Optional notes about this hostel..." rows="2" />
                        <InputError :message="form.errors.description" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : editing ? 'Save Changes' : 'Create Hostel' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="statusHostel ? changeStatus.url({ hostel: statusHostel.uuid }) : ''"
        :current-status="statusHostel?.status ?? ''"
        :statuses="statuses"
        title="Change Hostel Status"
        :description="`Update the status for <strong>${statusHostel?.name ?? 'this hostel'}</strong>.`"
    />

    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Hostel</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to delete <strong>{{ deleteTarget?.name }}</strong>?
                    Existing rooms and allocation history will be preserved.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive text-destructive-foreground hover:bg-destructive/90" @click="executeDelete">
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import InputError from '@/components/InputError.vue';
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
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { changeStatus, destroy, index, show, store, update } from '@/routes/school/hostel-management/hostels';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Eye, Loader2, Pencil, Plus, RefreshCw, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface GenderOption { value: string; label: string }

interface HostelRow {
    uuid: string;
    name: string;
    code?: string | null;
    gender: string;
    capacity: number;
    location?: string | null;
    description?: string | null;
    status: string;
    rooms_count: number;
}

interface Paginated<T> {
    data: T[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    hostels: Paginated<HostelRow>;
    statuses: StatusOption[];
    genders: GenderOption[];
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Hostels', href: index.url() },
];

const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const applyFilters = () => {
    router.get(index.url(), filters, { preserveState: true, replace: true });
};

const goToPage = (page: number) => {
    router.get(index.url(), { ...filters, page }, { preserveState: true });
};

const dialogOpen = ref(false);
const editing = ref<HostelRow | null>(null);
const statusDialogOpen = ref(false);
const statusHostel = ref<HostelRow | null>(null);

const form = useForm({
    name: '',
    code: '',
    gender: '',
    capacity: '',
    location: '',
    description: '',
});

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.name = '';
    form.code = '';
    form.gender = '';
    form.capacity = '';
    form.location = '';
    form.description = '';
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (hostel: HostelRow) => {
    editing.value = hostel;
    form.name = hostel.name;
    form.code = hostel.code || '';
    form.gender = hostel.gender;
    form.capacity = String(hostel.capacity);
    form.location = hostel.location || '';
    form.description = hostel.description || '';
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            resetForm();
            editing.value = null;
        },
    };

    const data = {
        ...form.data(),
        capacity: form.capacity === '' ? 0 : Number(form.capacity),
        code: form.code || null,
        location: form.location || null,
        description: form.description || null,
    };

    if (editing.value) {
        form.transform(() => data).put(update.url({ hostel: editing.value!.uuid }), options);
        return;
    }

    form.transform(() => data).post(store.url(), options);
};

const openStatus = (hostel: HostelRow) => {
    statusHostel.value = hostel;
    statusDialogOpen.value = true;
};

const deleteDialogOpen = ref(false);
const deleteTarget = ref<HostelRow | null>(null);

const confirmDelete = (hostel: HostelRow) => {
    deleteTarget.value = hostel;
    deleteDialogOpen.value = true;
};

const executeDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(destroy.url({ hostel: deleteTarget.value.uuid }), {
        preserveScroll: true,
        onFinish: () => { deleteDialogOpen.value = false; },
    });
};

const getStatusOption = (value: string) => props.statuses.find((s) => s.value === value);
const getGenderOption = (value: string) => props.genders.find((g) => g.value === value);
</script>

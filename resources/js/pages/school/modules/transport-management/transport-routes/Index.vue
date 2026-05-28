<template>
    <SchoolLayout container title="Transport Routes" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Transport Routes</h2>
                <p class="text-muted-foreground">Define pickup and drop-off routes with assigned resources</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Route
            </Button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search route name, code, or locations..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
                    <SelectItem value="suspended">Suspended</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Route</TableHead>
                            <TableHead>Path</TableHead>
                            <TableHead>Distance (km)</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="transportRoutes.data.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">No transport routes found.</TableCell>
                        </TableRow>
                        <TableRow v-for="routeItem in transportRoutes.data" :key="routeItem.uuid">
                            <TableCell>
                                <div class="font-medium">{{ routeItem.name }}</div>
                                <div class="text-sm text-muted-foreground">{{ routeItem.code || 'No route code' }}</div>
                            </TableCell>
                            <TableCell>
                                <span class="text-sm">{{ routeItem.start_location }} → {{ routeItem.end_location }}</span>
                            </TableCell>
                            <TableCell>{{ routeItem.estimated_distance_km || '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="getStatusOption(routeItem.status)?.variant ?? 'secondary'">
                                    {{ getStatusOption(routeItem.status)?.label ?? routeItem.status }}
                                </Badge>
                                <div class="mt-1 text-xs text-muted-foreground" v-if="routeItem.status_at">
                                    {{ formatDateTime(routeItem.status_at) }}
                                </div>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(routeItem)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Change Status" @click="openStatus(routeItem)">
                                        <RefreshCw class="h-4 w-4 text-blue-600" />
                                    </Button>
                                    <Button variant="ghost" size="sm" title="Delete" @click="confirmDelete(routeItem)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="transportRoutes.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ transportRoutes.from }} to {{ transportRoutes.to }} of {{ transportRoutes.total }} routes
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!transportRoutes.prev_page_url" @click="goToPage(transportRoutes.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!transportRoutes.next_page_url" @click="goToPage(transportRoutes.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Transport Route' : 'Add Transport Route' }}</DialogTitle>
                <DialogDescription>Create and assign operational school transport routes.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="route-name">Route Name</Label>
                        <Input id="route-name" v-model="form.name" placeholder="Morning East Route" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="route-code">Route Code <span class="text-destructive">*</span></Label>
                        <Input id="route-code" v-model="form.code" placeholder="ER-01" />
                        <InputError :message="form.errors.code" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="route-distance">Estimated Distance (km)</Label>
                        <Input id="route-distance" v-model="form.estimated_distance_km" type="number" min="0" step="0.01" />
                        <InputError :message="form.errors.estimated_distance_km" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="route-start">Start Location</Label>
                        <Input id="route-start" v-model="form.start_location" placeholder="School Gate" />
                        <InputError :message="form.errors.start_location" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="route-end">End Location</Label>
                        <Input id="route-end" v-model="form.end_location" placeholder="City Junction" />
                        <InputError :message="form.errors.end_location" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : editing ? 'Save Changes' : 'Create Route' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="statusRoute ? `/transport-management/transport-routes/${statusRoute.uuid}/status` : ''"
        :current-status="statusRoute?.status ?? ''"
        :statuses="statuses"
        title="Change Route Status"
        :description="`Update the status for <strong>${statusRoute?.name ?? 'this route'}</strong>.`"
    />

    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Transport Route</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to delete route
                    <strong>{{ deleteTarget?.name }}</strong>?
                    Existing schedule history will be preserved.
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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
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
import {
    Dialog,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import InputError from '@/components/InputError.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Loader2, Pencil, Plus, RefreshCw, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface StatusOption {
    value: string;
    label: string;
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    destructive?: boolean;
}

interface TransportRouteRow {
    uuid: string;
    name: string;
    code?: string | null;
    start_location: string;
    end_location: string;
    estimated_distance_km?: string | number | null;
    is_active: boolean;
    status: string;
    status_at?: string | null;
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
    transportRoutes: Paginated<TransportRouteRow>;
    statuses: StatusOption[];
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transport Routes', href: '/transport-management/transport-routes' },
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
    router.get('/transport-management/transport-routes', filters, { preserveState: true, replace: true });
};

const goToPage = (page: number) => {
    router.get('/transport-management/transport-routes', { ...filters, page }, { preserveState: true });
};

const dialogOpen = ref(false);
const editing = ref<TransportRouteRow | null>(null);
const statusDialogOpen = ref(false);
const statusRoute = ref<TransportRouteRow | null>(null);

const form = useForm({
    name: '',
    code: '',
    start_location: '',
    end_location: '',
    estimated_distance_km: '',
    is_active: true,
});

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.name = '';
    form.code = '';
    form.start_location = '';
    form.end_location = '';
    form.estimated_distance_km = '';
    form.is_active = true;
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (routeItem: TransportRouteRow) => {
    editing.value = routeItem;
    form.name = routeItem.name;
    form.code = routeItem.code || '';
    form.start_location = routeItem.start_location;
    form.end_location = routeItem.end_location;
    form.estimated_distance_km = routeItem.estimated_distance_km ? String(routeItem.estimated_distance_km) : '';
    form.is_active = routeItem.is_active;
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

    if (editing.value) {
        form.put(`/transport-management/transport-routes/${editing.value.uuid}`, options);
        return;
    }

    form.post('/transport-management/transport-routes', options);
};

const openStatus = (routeItem: TransportRouteRow) => {
    statusRoute.value = routeItem;
    statusDialogOpen.value = true;
};

// ─── Delete ───────────────────────────────────────────────────────────────────
const deleteDialogOpen = ref(false);
const deleteTarget = ref<TransportRouteRow | null>(null);

const confirmDelete = (routeItem: TransportRouteRow) => {
    deleteTarget.value = routeItem;
    deleteDialogOpen.value = true;
};

const executeDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(`/transport-management/transport-routes/${deleteTarget.value.uuid}`, {
        preserveScroll: true,
        onFinish: () => { deleteDialogOpen.value = false; },
    });
};

const getStatusOption = (value: string) => props.statuses.find((s) => s.value === value);

const formatDateTime = (value?: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleString();
};
</script>

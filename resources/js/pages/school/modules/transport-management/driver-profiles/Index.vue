<template>
    <SchoolLayout container title="Driver Profiles" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Driver Profiles</h2>
                <p class="text-muted-foreground">Manage transport drivers and assign user accounts</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Driver
            </Button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search driver name, email, or license..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Driver</TableHead>
                            <TableHead>License</TableHead>                            <TableHead>License Class</TableHead>                            <TableHead>License Expiry</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="driverProfiles.data.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">No driver profiles found.</TableCell>
                        </TableRow>
                        <TableRow v-for="driver in driverProfiles.data" :key="driver.uuid">
                            <TableCell>
                                <div class="font-medium">{{ driver.user?.name ?? '—' }}</div>
                                <div class="text-sm text-muted-foreground">{{ driver.user?.email ?? '—' }}</div>
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="font-mono">{{ driver.license_number || '—' }}</Badge>
                            </TableCell>                            <TableCell>
                                <Badge variant="outline">{{ driver.license_class || '—' }}</Badge>
                            </TableCell>                            <TableCell class="text-sm text-muted-foreground">
                                {{ formatDate(driver.license_expires_at) }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="driver.is_active ? 'success' : 'secondary'">
                                    {{ driver.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(driver)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button v-if="driver.is_active" variant="ghost" size="sm" title="Deactivate" @click="deactivateDriver(driver)">
                                        <Power class="h-4 w-4 text-destructive" />
                                    </Button>
                                    <Button v-else variant="ghost" size="sm" title="Reactivate" @click="reactivateDriver(driver)">
                                        <Power class="h-4 w-4 text-green-600" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="driverProfiles.total > 0" class="flex items-center justify-between px-2">
            <div class="text-sm text-muted-foreground">
                Showing {{ driverProfiles.from }} to {{ driverProfiles.to }} of {{ driverProfiles.total }} driver profiles
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!driverProfiles.prev_page_url" @click="goToPage(driverProfiles.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!driverProfiles.next_page_url" @click="goToPage(driverProfiles.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>

    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ editing ? 'Edit Driver Profile' : 'Add Driver Profile' }}</DialogTitle>
                <DialogDescription>Link a user account to a driver record.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <SchoolUserSelect
                    v-model="form.user_id"
                    label="Driver (Staff Member)"
                    placeholder="Search staff member..."
                    id="driver-user"
                    has-relation="staffProfile"
                    required
                    :error="form.errors.user_id as string"
                />

                <div class="space-y-1.5">
                    <Label for="license-number">License Number <span class="text-destructive">*</span></Label>
                    <Input id="license-number" v-model="form.license_number" placeholder="e.g., DL-009876" required />
                    <InputError :message="form.errors.license_number" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="license-class">License Class <span class="text-destructive">*</span></Label>
                        <Input id="license-class" v-model="form.license_class" placeholder="e.g., A, B, C" required />
                        <InputError :message="form.errors.license_class" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="license-expiry">License Expires At <span class="text-destructive">*</span></Label>
                        <Input id="license-expiry" v-model="form.license_expires_at" type="date" required />
                        <InputError :message="form.errors.license_expires_at" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : editing ? 'Save Changes' : 'Create Driver' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <AlertDialog :open="confirmOpen" @update:open="confirmOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ confirmAction === 'deactivate' ? 'Deactivate Driver' : 'Activate Driver' }}</AlertDialogTitle>
                <AlertDialogDescription>
                    {{ confirmAction === 'deactivate'
                        ? `This will mark ${confirmTarget?.user?.name ?? 'this driver'} as inactive. They will no longer be assignable to trips.`
                        : `This will mark ${confirmTarget?.user?.name ?? 'this driver'} as active again.`
                    }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    :class="confirmAction === 'deactivate' ? 'bg-destructive text-white hover:bg-destructive/90' : ''"
                    @click="executeConfirm"
                >
                    {{ confirmAction === 'deactivate' ? 'Deactivate' : 'Activate' }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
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
import { Loader2, Pencil, Plus, Power } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface DriverRow {
    uuid: string;
    user_id: number;
    user?: { name: string; email: string };
    license_number?: string | null;
    license_class?: string | null;
    license_expires_at?: string | null;
    routes_count?: number;
    is_active: boolean;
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
    driverProfiles: Paginated<DriverRow>;
    filters: { search?: string; status?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Driver Profiles', href: '/transport-management/driver-profiles' },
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
    router.get('/transport-management/driver-profiles', filters, { preserveState: true, replace: true });
};

const goToPage = (page: number) => {
    router.get('/transport-management/driver-profiles', { ...filters, page }, { preserveState: true });
};

const dialogOpen = ref(false);
const editing = ref<DriverRow | null>(null);
const confirmOpen = ref(false);
const confirmTarget = ref<DriverRow | null>(null);
const confirmAction = ref<'activate' | 'deactivate'>('deactivate');

const form = useForm({
    user_id: undefined as number | undefined,
    license_number: '',
    license_class: '',
    license_expires_at: '',
});

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.user_id = undefined;
    form.license_number = '';
    form.license_class = '';
    form.license_expires_at = '';
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    dialogOpen.value = true;
};

const openEdit = (driver: DriverRow) => {
    editing.value = driver;
    form.user_id = driver.user_id;
    form.license_number = driver.license_number || '';
    form.license_class = driver.license_class || '';
    form.license_expires_at = driver.license_expires_at || '';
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
        form.put(`/transport-management/driver-profiles/${editing.value.uuid}`, options);
        return;
    }

    form.post('/transport-management/driver-profiles', options);
};

const deactivateDriver = (driver: DriverRow) => {
    confirmTarget.value = driver;
    confirmAction.value = 'deactivate';
    confirmOpen.value = true;
};

const reactivateDriver = (driver: DriverRow) => {
    confirmTarget.value = driver;
    confirmAction.value = 'activate';
    confirmOpen.value = true;
};

const executeConfirm = () => {
    if (!confirmTarget.value) return;

    if (confirmAction.value === 'deactivate') {
        router.delete(`/transport-management/driver-profiles/${confirmTarget.value.uuid}`, {
            preserveScroll: true,
            onFinish: () => { confirmOpen.value = false; confirmTarget.value = null; },
        });
    } else {
        router.patch(`/transport-management/driver-profiles/${confirmTarget.value.uuid}/activate`, {}, {
            preserveScroll: true,
            onFinish: () => { confirmOpen.value = false; confirmTarget.value = null; },
        });
    }
};

const formatDate = (value?: string | null) => {
    if (!value) return '—';
    return new Date(`${value}T00:00:00`).toLocaleDateString();
};
</script>

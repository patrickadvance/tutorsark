<template>
    <SchoolLayout container :title="staffProfile.user?.name ?? 'Staff Profile'" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Hero Card -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="flex flex-col gap-5 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
                <!-- Identity -->
                <div class="flex gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary/10 text-base font-bold uppercase text-primary ring-2 ring-primary/20">
                        {{ initials }}
                    </div>
                    <div class="min-w-0 space-y-1">
                        <h2 class="text-xl font-bold leading-tight tracking-tight">{{ staffProfile.user?.name ?? 'Staff Profile' }}</h2>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge :variant="statusVariant(staffProfile.status)" class="text-xs">{{ statusLabel(staffProfile.status) }}</Badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0 text-xs text-muted-foreground">
                            <span v-if="staffProfile.staff_number" class="font-mono font-medium">{{ staffProfile.staff_number }}</span>
                            <template v-if="staffProfile.user?.email">
                                <span v-if="staffProfile.staff_number" aria-hidden="true">·</span>
                                <span>{{ staffProfile.user.email }}</span>
                            </template>
                        </div>
                    </div>
                </div>
                <!-- Actions -->
                <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                    <Button variant="outline" @click="openEdit">
                        <Edit class="mr-2 h-4 w-4" />
                        Edit
                    </Button>
                    <Button variant="outline" @click="openStatusDialog">
                        <RefreshCw class="mr-2 h-4 w-4" />
                        Change Status
                    </Button>
                </div>
            </div>
        </div>

        <!-- Main grid -->
        <div class="grid gap-6 md:grid-cols-3">
            <!-- Left: Details -->
            <div class="space-y-6 md:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Staff Details</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Name</p>
                                <p class="text-sm">{{ staffProfile.user?.name ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Email</p>
                                <p class="text-sm">{{ staffProfile.user?.email ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Staff Number</p>
                                <Badge variant="outline" class="font-mono">{{ staffProfile.staff_number || '—' }}</Badge>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Employment Type</p>
                                <Badge variant="secondary">{{ employmentLabel(staffProfile.employment_type) }}</Badge>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Date Employed</p>
                                <p class="text-sm">{{ staffProfile.date_employed ? new Date(staffProfile.date_employed + 'T00:00:00').toLocaleDateString() : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Probation Ends</p>
                                <p class="text-sm">{{ staffProfile.probation_ends_at ? new Date(staffProfile.probation_ends_at + 'T00:00:00').toLocaleDateString() : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Primary Department</p>
                                <p class="text-sm">{{ staffProfile.primary_department?.name ?? '—' }}
                                    <span v-if="staffProfile.primary_department?.code" class="ml-1 font-mono text-xs text-muted-foreground">({{ staffProfile.primary_department.code }})</span>
                                </p>
                            </div>
                        </div>
                        <div v-if="staffProfile.notes">
                            <p class="text-sm font-medium text-muted-foreground">Notes</p>
                            <p class="text-sm whitespace-pre-line">{{ staffProfile.notes }}</p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Quick Info -->
                <Card>
                    <CardHeader>
                        <CardTitle>Quick Info</CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <ul class="divide-y">
                            <li class="flex items-center justify-between px-6 py-3">
                                <span class="text-sm text-muted-foreground">Status</span>
                                <Badge :variant="statusVariant(staffProfile.status)">{{ statusLabel(staffProfile.status) }}</Badge>
                            </li>
                            <li class="flex items-center justify-between px-6 py-3">
                                <span class="text-sm text-muted-foreground">Employment</span>
                                <Badge variant="secondary">{{ employmentLabel(staffProfile.employment_type) }}</Badge>
                            </li>
                            <li class="flex items-center justify-between px-6 py-3">
                                <span class="text-sm text-muted-foreground">Staff Number</span>
                                <span class="font-mono text-sm font-medium">{{ staffProfile.staff_number || '—' }}</span>
                            </li>
                            <li v-if="staffProfile.status_by_user" class="flex items-center justify-between px-6 py-3">
                                <span class="text-sm text-muted-foreground">Status Changed By</span>
                                <span class="text-sm font-medium">{{ staffProfile.status_by_user.name }}</span>
                            </li>
                            <li class="flex items-center justify-between px-6 py-3">
                                <span class="text-sm text-muted-foreground">Last Updated</span>
                                <span class="text-sm">{{ new Date(staffProfile.updated_at).toLocaleDateString() }}</span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- Departments -->
                <Card>
                    <CardHeader>
                        <CardTitle>Departments</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="staffProfile.user?.departments?.length" class="space-y-2">
                            <div v-for="dept in staffProfile.user.departments" :key="dept.id" class="flex items-center justify-between rounded-md border px-3 py-2">
                                <div>
                                    <p class="text-sm font-medium">{{ dept.name }}</p>
                                    <p v-if="dept.code" class="text-xs text-muted-foreground font-mono">{{ dept.code }}</p>
                                </div>
                                <Badge v-if="dept.id === staffProfile.primary_department_id" variant="secondary" class="text-xs">Primary</Badge>
                            </div>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">No departments assigned.</p>
                    </CardContent>
                </Card>

            </div>
        </div>
    </SchoolLayout>

    <!-- Edit dialog -->
    <StaffFormDialog
        v-model:open="dialogOpen"
        :employment-types="employmentTypes"
        :departments="departments"
        :staff-profile="staffProfile"
    />

    <!-- Status change dialog -->
    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="changeStatus.url({ staff: staffProfile.uuid })"
        :current-status="staffProfile.status"
        :statuses="statuses"
        title="Change Staff Status"
        :description="`Update the status for <strong>${staffProfile.user?.name ?? 'this staff member'}</strong>.`"
    />
</template>

<script setup lang="ts">
import { changeStatus } from '@/routes/school/staff-management/staff';
import StaffFormDialog from './partials/StaffFormDialog.vue';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Edit, RefreshCw } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface User {
    id: number;
    name: string;
    email: string;
    departments?: Department[];
}

interface Department {
    id: number;
    uuid: string;
    name: string;
    code?: string;
}


interface StaffProfile {
    id: number;
    uuid: string;
    user_id: number;
    staff_number?: string;
    employment_type: string;
    status: string;
    primary_department_id?: number;
    primary_department?: Department;
    date_employed?: string;
    probation_ends_at?: string;
    notes?: string;
    user?: User;
    status_by_user?: User;
    created_at: string;
    updated_at: string;
}

interface SelectOption {
    value: string;
    label: string;
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
}


interface Props {
    staffProfile: StaffProfile;
    statuses: SelectOption[];
    employmentTypes: SelectOption[];
    departments: Department[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff-management/staff' },
    { title: props.staffProfile.user?.name ?? 'Staff Profile', href: '#' },
]);

const initials = computed(() => {
    const name = props.staffProfile.user?.name ?? '';
    return name.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase() || '?';
});

const dialogOpen = ref(false);
const statusDialogOpen = ref(false);

const openEdit = () => {
    dialogOpen.value = true;
};

const openStatusDialog = () => {
    statusDialogOpen.value = true;
};

const statusVariant = (status: string) => {
    const s = props.statuses.find(opt => opt.value === status);
    return (s?.variant ?? 'outline') as 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
};

const statusLabel = (status: string) => {
    const s = props.statuses.find(opt => opt.value === status);
    return s?.label ?? status;
};

const employmentLabel = (type: string) => {
    const t = props.employmentTypes.find(opt => opt.value === type);
    return t?.label ?? type;
};
</script>

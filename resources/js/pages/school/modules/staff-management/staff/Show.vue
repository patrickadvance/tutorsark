<template>
    <SchoolLayout container :title="staffProfile.user?.name ?? 'Staff Profile'" class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-muted-foreground">
                    <Link :href="staffIndex.url()" class="hover:underline">Staff Profiles</Link>
                    <span class="mx-1">/</span>
                    <span>{{ staffProfile.user?.name ?? 'Staff' }}</span>
                </p>
                <h2 class="text-3xl font-bold tracking-tight">{{ staffProfile.user?.name ?? 'Staff Profile' }}</h2>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="openEdit">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit
                </Button>
                <Button variant="outline" @click="openStatusDialog">
                    <RefreshCw class="mr-2 h-4 w-4" />
                    Change Status
                </Button>
                <Link :href="staffIndex.url()">
                    <Button variant="ghost">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Details Card -->
        <div class="grid gap-6 md:grid-cols-3">
            <div class="md:col-span-2">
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
                                <p class="text-sm font-medium text-muted-foreground">Staff No</p>
                                <Badge variant="outline" class="font-mono">{{ staffProfile.staff_no || '—' }}</Badge>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Employment Type</p>
                                <Badge variant="secondary">{{ employmentLabel(staffProfile.employment_type) }}</Badge>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Status</p>
                                <Badge :variant="statusVariant(staffProfile.status)">
                                    {{ statusLabel(staffProfile.status) }}
                                </Badge>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Date Employed</p>
                                <p class="text-sm">{{ staffProfile.date_employed ? new Date(staffProfile.date_employed).toLocaleDateString() : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Probation Ends</p>
                                <p class="text-sm">{{ staffProfile.probation_ends_at ? new Date(staffProfile.probation_ends_at).toLocaleDateString() : '—' }}</p>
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
                    <CardContent class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted-foreground">Status</span>
                            <Badge :variant="statusVariant(staffProfile.status)">
                                {{ statusLabel(staffProfile.status) }}
                            </Badge>
                        </div>
                        <Separator />
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted-foreground">Staff No</span>
                            <span class="font-mono text-sm font-medium">{{ staffProfile.staff_no || '—' }}</span>
                        </div>
                        <Separator />
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted-foreground">Last Updated</span>
                            <span class="text-sm">{{ new Date(staffProfile.updated_at).toLocaleDateString() }}</span>
                        </div>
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
import { index as staffIndex } from '@/routes/school/staff-management/staff';
import { changeStatus } from '@/routes/school/staff-management/staff';
import StaffFormDialog from './partials/StaffFormDialog.vue';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Edit, RefreshCw } from 'lucide-vue-next';
import { ref } from 'vue';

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
    uuid: string;
    user_id: number;
    staff_no?: string;
    employment_type: string;
    status: string;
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
}

interface Props {
    staffProfile: StaffProfile;
    statuses: SelectOption[];
    employmentTypes: SelectOption[];
    departments: Department[];
}

const props = defineProps<Props>();

const dialogOpen = ref(false);
const statusDialogOpen = ref(false);

const openEdit = () => {
    dialogOpen.value = true;
};

const openStatusDialog = () => {
    statusDialogOpen.value = true;
};

const statusVariant = (status: string) => {
    const map: Record<string, string> = { active: 'default', 'on-leave': 'secondary', suspended: 'destructive', terminated: 'outline', resigned: 'outline' };
    return (map[status] ?? 'outline') as 'default' | 'secondary' | 'destructive' | 'outline';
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

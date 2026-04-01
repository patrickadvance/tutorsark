<template>
    <SchoolLayout container :title="staffProfile.user?.name ?? 'Staff Profile'" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                {{ staffProfile.user?.name ?? 'Staff Profile' }}
            </h2>
            <div class="flex flex-wrap items-center justify-end gap-2">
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

        <!-- Main grid -->
        <div class="grid gap-6 md:grid-cols-3">
            <!-- Left: Details + Documents -->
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

                <!-- Documents -->
                <EntityDocuments
                    :documents="documents"
                    :requirements="documentRequirements"
                    :documentable-type="'App\\Modules\\School\\StaffManagement\\Models\\StaffProfile'"
                    :documentable-id="staffProfile.id"
                    :can-manage="true"
                />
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
                            <span class="text-sm text-muted-foreground">Staff Number</span>
                            <span class="font-mono text-sm font-medium">{{ staffProfile.staff_number || '—' }}</span>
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
                                <Badge v-if="dept.id === staffProfile.primary_department_id" variant="secondary" class="text-xs">Primary</Badge>
                            </div>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">No departments assigned.</p>
                    </CardContent>
                </Card>

                <!-- ID Card -->
                <Card>
                    <CardHeader>
                        <CardTitle>ID Card</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <template v-if="staffProfile.id_card">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-muted-foreground">Card Number</span>
                                <span class="font-mono text-sm font-medium">{{ staffProfile.id_card.card_number }}</span>
                            </div>
                            <Separator />
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-muted-foreground">Status</span>
                                <Badge :variant="staffProfile.id_card.is_active ? 'default' : 'secondary'">{{ staffProfile.id_card.status }}</Badge>
                            </div>
                            <Separator />
                            <a :href="downloadIdCard.url({ idCard: staffProfile.id_card.uuid })" class="block w-full">
                                <Button variant="outline" class="w-full" size="sm">
                                    Download ID Card
                                </Button>
                            </a>
                        </template>
                        <template v-else>
                            <p class="text-sm text-muted-foreground">No ID card issued yet.</p>
                            <Button variant="outline" class="w-full" size="sm" :disabled="issuingCard" @click="issueCard">
                                <Loader2 v-if="issuingCard" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                                Issue ID Card
                            </Button>
                        </template>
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
import { issue as issueForStaff } from '@/routes/school/id-card-management/staff';
import { download as downloadIdCard } from '@/routes/school/id-card-management/id-cards';
import StaffFormDialog from './partials/StaffFormDialog.vue';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import EntityDocuments from '@/components/EntityDocuments.vue';
import { Edit, RefreshCw, Loader2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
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

interface IdCardSummary { uuid: string; card_number: string; is_active: boolean; status: string; }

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
    id_card?: IdCardSummary | null;
    user?: User;
    status_by_user?: User;
    created_at: string;
    updated_at: string;
}

interface SelectOption {
    value: string;
    label: string;
}

interface EntityDocument {
    id: number;
    uuid: string;
    name: string;
    original_name: string;
    mime_type: string;
    extension: string;
    size: number;
    human_size: string;
    document_requirement_id?: number;
    created_at: string;
    uploader?: { name: string };
}

interface DocumentRequirement {
    id: number;
    uuid: string;
    name: string;
    description?: string;
    is_required: boolean;
    allow_multiple: boolean;
    category: string;
}

interface Props {
    staffProfile: StaffProfile;
    statuses: SelectOption[];
    employmentTypes: SelectOption[];
    departments: Department[];
    documents: EntityDocument[];
    documentRequirements: DocumentRequirement[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff', href: '/staff-management/staff' },
    { title: props.staffProfile.user?.name ?? 'Staff Profile', href: '#' },
]);

const dialogOpen = ref(false);
const statusDialogOpen = ref(false);

const issuingCard = ref(false);

const openEdit = () => {
    dialogOpen.value = true;
};

const openStatusDialog = () => {
    statusDialogOpen.value = true;
};

function issueCard() {
    issuingCard.value = true;
    router.post(issueForStaff.url({ staff: props.staffProfile.uuid }), {}, {
        preserveScroll: true,
        onFinish: () => { issuingCard.value = false; },
    });
}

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

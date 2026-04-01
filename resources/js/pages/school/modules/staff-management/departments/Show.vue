<template>
    <SchoolLayout container :title="department.name" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                {{ department.name }}
            </h2>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <Button variant="outline" @click="openEdit">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit
                </Button>
            </div>
        </div>

        <!-- Details Card -->
        <div class="grid gap-6 md:grid-cols-3">
            <Card class="md:col-span-2">
                <CardHeader>
                    <CardTitle>Department Details</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Name</p>
                            <p class="text-sm">{{ department.name }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Code</p>
                            <Badge variant="outline" class="font-mono">{{ department.code || '—' }}</Badge>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Status</p>
                            <Badge :variant="statusVariant(department.status)">
                                {{ statusLabel(department.status) }}
                            </Badge>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Created</p>
                            <p class="text-sm">{{ new Date(department.created_at).toLocaleDateString() }}</p>
                        </div>
                    </div>
                    <div v-if="department.description">
                        <p class="text-sm font-medium text-muted-foreground">Description</p>
                        <p class="text-sm whitespace-pre-line">{{ department.description }}</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Quick Info Sidebar -->
            <Card>
                <CardHeader>
                    <CardTitle>Quick Info</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Status</span>
                        <Badge :variant="statusVariant(department.status)">
                            {{ statusLabel(department.status) }}
                        </Badge>
                    </div>
                    <Separator />
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Staff</span>
                        <Badge variant="secondary">{{ department.staff_count ?? 0 }}</Badge>
                    </div>
                    <Separator />
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Code</span>
                        <span class="font-mono text-sm font-medium">{{ department.code || '—' }}</span>
                    </div>
                    <Separator />
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Roles</span>
                        <Button variant="ghost" size="sm" class="h-auto p-0 text-primary" @click="roleDialogOpen = true">
                            <Shield class="mr-1 h-3.5 w-3.5" />
                            {{ activeRoleIds.length }} role{{ activeRoleIds.length !== 1 ? 's' : '' }}
                        </Button>
                    </div>
                    <Separator />
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Last Updated</span>
                        <span class="text-sm">{{ new Date(department.updated_at).toLocaleDateString() }}</span>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Navigation cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Link :href="deptStaffIndex.url({ department: department.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                    <Users class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle>Staff</CardTitle>
                                    <CardDescription>View department staff members</CardDescription>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ department.staff_count ?? 0 }}</p>
                        <p class="text-sm text-muted-foreground">
                            <span v-if="(department.staff_count ?? 0) === 0">No staff members assigned</span>
                            <span v-else>staff member{{ (department.staff_count ?? 0) !== 1 ? 's' : '' }} assigned</span>
                        </p>
                    </CardContent>
                </Card>
            </Link>

            <Link :href="deptAttendanceIndex.url({ department: department.uuid })" class="group block">
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                    <CalendarCheck class="h-5 w-5 text-primary" />
                                </div>
                                <div>
                                    <CardTitle>Attendance</CardTitle>
                                    <CardDescription>Take or view staff attendance</CardDescription>
                                </div>
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="text-sm text-muted-foreground">Mark daily attendance for staff in this department.</p>
                    </CardContent>
                </Card>
            </Link>
        </div>
    </SchoolLayout>

    <!-- Edit dialog -->
    <DepartmentFormDialog
        v-model:open="dialogOpen"
        :department="department"
    />

    <!-- Role selector dialog -->
    <RoleSelectorDialog
        v-model:open="roleDialogOpen"
        :submit-url="updateDeptRoles.url({ department: department.uuid })"
        :active-role-ids="activeRoleIds"
        :title="`Manage Roles — ${department.name}`"
        description="Select the roles available for assignment within this department."
    />
</template>

<script setup lang="ts">
import { update as updateDeptRoles } from '@/routes/school/staff-management/departments/roles';
import { index as deptStaffIndex } from '@/routes/school/staff-management/departments/staff';
import { index as deptAttendanceIndex } from '@/routes/school/attendance-management/departments/attendance';
import DepartmentFormDialog from './partials/DepartmentFormDialog.vue';
import RoleSelectorDialog from '@/components/RoleSelectorDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { CalendarCheck, ChevronRight, Edit, Shield, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Department {
    uuid: string;
    name: string;
    code?: string;
    description?: string;
    status: string;
    users_count?: number;
    staff_count?: number;
    created_at: string;
    updated_at: string;
}

interface StatusOption {
    value: string;
    label: string;
}

interface Props {
    department: Department;
    statuses: StatusOption[];
    activeRoleIds: number[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Departments', href: '/staff-management/departments' },
    { title: props.department.name, href: '#' },
]);

const dialogOpen = ref(false);
const roleDialogOpen = ref(false);

const openEdit = () => {
    dialogOpen.value = true;
};

const statusVariant = (status: string) => {
    const map: Record<string, string> = { active: 'default', inactive: 'secondary', archived: 'outline' };
    return (map[status] ?? 'outline') as 'default' | 'secondary' | 'outline';
};

const statusLabel = (status: string) => {
    const s = props.statuses.find(opt => opt.value === status);
    return s?.label ?? status;
};
</script>

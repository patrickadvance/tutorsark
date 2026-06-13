<template>
    <SchoolLayout container title="Role Assignments" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Role Assignments</h2>
                <p class="text-muted-foreground">Manage role assignments by department, division, class, subject and more</p>
            </div>
            <Link :href="index.url({ context_type: historyTab.value })">
                <Button variant="outline" size="sm">
                    <History class="mr-1.5 h-3.5 w-3.5" />
                    View History
                    <Badge variant="secondary" class="ml-1.5">{{ historyTab.count }}</Badge>
                </Button>
            </Link>
        </div>

        <!-- Search -->
        <Input v-model="search" placeholder="Search context types…" class="w-full sm:max-w-sm" />

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Context types table -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Context Types</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Context Type</TableHead>
                                <TableHead>Items</TableHead>
                                <TableHead>Active Assignments</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="w-px" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="filteredContextTypes.length === 0">
                                <TableCell colspan="5" class="py-12 text-center text-muted-foreground">
                                    No matching context types.
                                </TableCell>
                            </TableRow>
                            <TableRow
                                v-for="card in filteredContextTypes"
                                :key="card.value"
                                class="cursor-pointer"
                                @click="router.visit(index.url({ context_type: card.value }))"
                            >
                                <TableCell class="font-medium">
                                    <span class="flex items-center gap-2">
                                        <component :is="contextIcons[card.value] ?? Building2" class="h-4 w-4 text-muted-foreground" />
                                        {{ card.label }}
                                    </span>
                                </TableCell>
                                <TableCell class="text-muted-foreground">
                                    {{ card.item_count }} {{ card.item_count === 1 ? 'item' : 'items' }}
                                </TableCell>
                                <TableCell class="text-muted-foreground">
                                    {{ card.active_assignments }} active assignment{{ card.active_assignments === 1 ? '' : 's' }}
                                </TableCell>
                                <TableCell>
                                    <Badge v-if="card.vacant_roles > 0" variant="destructive">
                                        {{ card.vacant_roles }} vacant
                                    </Badge>
                                    <Badge v-else variant="success">All filled</Badge>
                                </TableCell>
                                <TableCell>
                                    <ChevronRight class="h-4 w-4 text-muted-foreground" />
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- School-wide roles -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">School-wide Roles</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Role</TableHead>
                                <TableHead>Holder</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="w-px" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="role in schoolRoles" :key="role.role">
                                <TableCell class="font-medium">{{ role.label }}</TableCell>
                                <TableCell class="text-muted-foreground">{{ role.holder?.user.name ?? '—' }}</TableCell>
                                <TableCell>
                                    <Badge :variant="role.holder ? 'success' : 'destructive'">
                                        {{ role.holder ? 'Filled' : 'Vacant' }}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <div class="flex items-center justify-end gap-1">
                                        <Button variant="outline" size="sm" @click="openAssign(schoolItem, role)">
                                            {{ role.holder ? 'Change' : 'Assign' }}
                                        </Button>
                                        <Button
                                            v-if="role.holder"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 text-muted-foreground hover:text-destructive"
                                            title="Revoke"
                                            @click="confirmRevoke(role.holder.assignment_uuid, role.label, role.holder.user.name)"
                                        >
                                            <X class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    </SchoolLayout>

    <!-- Assign Dialog -->
    <AssignDialog
        v-model:open="showAssignDialog"
        v-model:user-id="assignForm.user_id"
        :role-label="assignDialogContext.roleLabel"
        :item-name="assignDialogContext.itemName"
        :holder="assignDialogContext.holder"
        :error="assignForm.errors.user_id"
        :processing="assignForm.processing"
        @submit="submitAssign"
    />

    <!-- Revoke Confirmation -->
    <RevokeDialog v-model:open="showRevokeDialog" :target="revokeTarget" @confirm="submitRevoke" />
</template>

<script setup lang="ts">
import { index } from '@/routes/school/staff-management/role-assignments';
import AssignDialog from './partials/AssignDialog.vue';
import RevokeDialog from './partials/RevokeDialog.vue';
import { useRoleAssignmentActions } from './composables/useRoleAssignmentActions';
import { type RoleSlot } from './types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { BookOpen, Building2, ChevronRight, GraduationCap, History, Library, Network, School, X } from 'lucide-vue-next';
import { type Component, computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface ContextTypeCard {
    value: string;
    label: string;
    item_count: number;
    active_assignments: number;
    vacant_roles: number;
}

interface Tab {
    value: string;
    label: string;
    count: number;
}

const contextIcons: Record<string, Component> = {
    department: Building2,
    division: Network,
    academic_class: GraduationCap,
    subject: BookOpen,
    library: Library,
    school: School,
};

const props = defineProps<{
    contextTypes: ContextTypeCard[];
    historyTab: Tab;
    schoolRoles: RoleSlot[];
}>();

const schoolItem = { uuid: null, name: 'School' };

const {
    showAssignDialog,
    assignDialogContext,
    assignForm,
    openAssign,
    submitAssign,
    showRevokeDialog,
    revokeTarget,
    confirmRevoke,
    submitRevoke,
} = useRoleAssignmentActions();

const search = ref('');

const filteredContextTypes = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.contextTypes;
    }

    return props.contextTypes.filter((card) => card.label.toLowerCase().includes(term));
});

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff Management', href: '/staff-management/staff' },
    { title: 'Role Assignments', href: '/staff-management/role-assignments' },
];
</script>

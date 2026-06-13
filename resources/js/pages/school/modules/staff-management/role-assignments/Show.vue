<template>
    <SchoolLayout container :title="item.name" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div>
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ item.name }}</h2>
            <p class="text-muted-foreground">Manage role assignments for this {{ contextSingularLabel }}</p>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-muted">
                        <ListChecks class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ item.roles.length }}</p>
                        <p class="text-sm text-muted-foreground">Total roles</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/10">
                        <CheckCircle2 class="h-5 w-5 text-emerald-500" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ filledCount }}</p>
                        <p class="text-sm text-muted-foreground">Filled</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                        :class="vacantCount > 0 ? 'bg-destructive/10' : 'bg-muted'"
                    >
                        <AlertCircle class="h-5 w-5" :class="vacantCount > 0 ? 'text-destructive' : 'text-muted-foreground'" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ vacantCount }}</p>
                        <p class="text-sm text-muted-foreground">Vacant</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Tabs -->
        <Tabs default-value="roles">
            <TabsList>
                <TabsTrigger value="roles">Roles</TabsTrigger>
                <TabsTrigger value="history">History ({{ history.total }})</TabsTrigger>
            </TabsList>

            <!-- Roles -->
            <TabsContent value="roles" class="mt-4">
                <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                    <RoleCard
                        v-for="role in item.roles"
                        :key="role.role"
                        :role="role"
                        @assign="openAssign(item, role)"
                        @revoke="(uuid, name) => confirmRevoke(uuid, role.label, name)"
                    />
                </div>
            </TabsContent>

            <!-- History -->
            <TabsContent value="history" class="mt-4 space-y-4">
                <Card>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Assignee</TableHead>
                                    <TableHead>Role</TableHead>
                                    <TableHead>Period</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>By</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="history.data.length === 0">
                                    <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                                        No role assignment history found.
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="ra in history.data" :key="ra.uuid">
                                    <TableCell class="font-medium">{{ ra.user?.name ?? '—' }}</TableCell>
                                    <TableCell>
                                        <Badge variant="secondary">{{ ra.role?.name ?? '—' }}</Badge>
                                    </TableCell>
                                    <TableCell class="text-sm text-muted-foreground">
                                        {{ ra.start_at ?? '—' }} – {{ ra.is_active ? 'Present' : (ra.end_at ?? '—') }}
                                    </TableCell>
                                    <TableCell>
                                        <Badge :variant="ROLE_ASSIGNMENT_STATUS_VARIANTS[ra.status]">
                                            {{ ROLE_ASSIGNMENT_STATUS_LABELS[ra.status] }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell class="text-sm text-muted-foreground">
                                        {{ (ra.is_active ? ra.assigned_by?.name : ra.terminated_by?.name) ?? '—' }}
                                    </TableCell>
                                    <TableCell>
                                        <Button
                                            v-if="ra.is_active"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 text-muted-foreground hover:text-destructive"
                                            title="Revoke"
                                            @click="confirmRevoke(ra.uuid, ra.role?.name ?? 'Role', ra.user?.name ?? '')"
                                        >
                                            <X class="h-4 w-4" />
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <!-- Pagination -->
                <div v-if="history.total > 0" class="flex items-center justify-between px-2">
                    <div class="flex-1 text-sm text-muted-foreground">
                        Showing {{ history.from }} to {{ history.to }} of {{ history.total }}
                    </div>
                    <div class="flex items-center space-x-2">
                        <Button variant="outline" size="sm" :disabled="!history.prev_page_url" @click="goToPage(history.current_page - 1)">
                            Previous
                        </Button>
                        <Button variant="outline" size="sm" :disabled="!history.next_page_url" @click="goToPage(history.current_page + 1)">
                            Next
                        </Button>
                    </div>
                </div>
            </TabsContent>
        </Tabs>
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
import { index, show } from '@/routes/school/staff-management/role-assignments';
import AssignDialog from './partials/AssignDialog.vue';
import RevokeDialog from './partials/RevokeDialog.vue';
import RoleCard from './partials/RoleCard.vue';
import { useRoleAssignmentActions } from './composables/useRoleAssignmentActions';
import { ROLE_ASSIGNMENT_STATUS_LABELS, ROLE_ASSIGNMENT_STATUS_VARIANTS, type ContextItem, type PaginatedAssignments, type RoleSlot } from './types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, ListChecks, X } from 'lucide-vue-next';
import { computed } from 'vue';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{
    contextType: string;
    contextLabel: string;
    item: ContextItem;
    history: PaginatedAssignments;
}>();

const contextSingularLabel = computed(() => props.contextLabel.replace(/s$/, '').toLowerCase());

const isRoleFilled = (role: RoleSlot) => (role.single ? !!role.holder : (role.holders?.length ?? 0) > 0);

const filledCount = computed(() => props.item.roles.filter((role) => isRoleFilled(role)).length);

const vacantCount = computed(() => props.item.roles.filter((role) => !isRoleFilled(role)).length);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff Management', href: '/staff-management/staff' },
    { title: 'Role Assignments', href: '/staff-management/role-assignments' },
    { title: props.contextLabel, href: index.url({ context_type: props.contextType }) },
    { title: props.item.name, href: '#' },
]);

const goToPage = (page: number) => {
    router.get(show.url({ context_type: props.contextType, item: props.item.uuid! }), { page }, { preserveState: true });
};

// ─── Assign / Revoke ─────────────────────────────────────────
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
</script>

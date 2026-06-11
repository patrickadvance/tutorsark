<template>
    <SchoolLayout container :title="item.name" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ item.name }}</h2>
                <p class="text-muted-foreground">Manage role appointments for this {{ contextSingularLabel }}</p>
            </div>
            <Link :href="index.url({ context_type: contextType })">
                <Button variant="outline" size="sm">
                    <ArrowLeft class="mr-1.5 h-3.5 w-3.5" />
                    Back to {{ contextLabel }}
                </Button>
            </Link>
        </div>

        <!-- Roles -->
        <Card>
            <CardHeader>
                <CardTitle>Roles</CardTitle>
                <CardDescription>Appoint, change or revoke role holders for this {{ contextSingularLabel }}.</CardDescription>
            </CardHeader>
            <CardContent class="space-y-2">
                <RoleRow
                    v-for="role in item.roles"
                    :key="role.role"
                    :role="role"
                    @appoint="openAppoint(item, role)"
                    @revoke="(uuid, name) => confirmRevoke(uuid, role.label, name)"
                />
            </CardContent>
        </Card>

        <!-- History -->
        <Card>
            <CardHeader>
                <CardTitle>Appointment History</CardTitle>
                <CardDescription>All current and past role appointments for this {{ contextSingularLabel }}.</CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Assignee</TableHead>
                            <TableHead>Role</TableHead>
                            <TableHead>Start Date</TableHead>
                            <TableHead>End Date</TableHead>
                            <TableHead>State</TableHead>
                            <TableHead>Assigned By</TableHead>
                            <TableHead>Terminated By</TableHead>
                            <TableHead />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="history.data.length === 0">
                            <TableCell colspan="8" class="py-12 text-center text-muted-foreground">
                                No appointment history found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="ra in history.data" :key="ra.uuid">
                            <TableCell class="font-medium">{{ ra.user?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ ra.role?.name ?? '—' }}</Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ ra.start_at ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ ra.end_at ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="ra.is_active ? 'success' : 'outline'">
                                    {{ ra.is_active ? 'Active' : 'Terminated' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ ra.assigned_by?.name ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ ra.terminated_by?.name ?? '—' }}</TableCell>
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
    </SchoolLayout>

    <!-- Appoint Dialog -->
    <AppointDialog
        v-model:open="showAppointDialog"
        v-model:user-id="appointForm.user_id"
        :role-label="appointDialogContext.roleLabel"
        :item-name="appointDialogContext.itemName"
        :holder="appointDialogContext.holder"
        :error="appointForm.errors.user_id"
        :processing="appointForm.processing"
        @submit="submitAppoint"
    />

    <!-- Revoke Confirmation -->
    <RevokeDialog v-model:open="showRevokeDialog" :target="revokeTarget" @confirm="submitRevoke" />
</template>

<script setup lang="ts">
import { index, show } from '@/routes/school/staff-management/appointments';
import AppointDialog from './partials/AppointDialog.vue';
import RevokeDialog from './partials/RevokeDialog.vue';
import RoleRow from './partials/RoleRow.vue';
import { useAppointmentActions } from './composables/useAppointmentActions';
import { type ContextItem, type PaginatedAssignments } from './types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, X } from 'lucide-vue-next';
import { computed } from 'vue';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{
    contextType: string;
    contextLabel: string;
    item: ContextItem;
    history: PaginatedAssignments;
}>();

const contextSingularLabel = computed(() => props.contextLabel.replace(/s$/, '').toLowerCase());

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff Management', href: '/staff-management/staff' },
    { title: 'Appointments', href: '/staff-management/appointments' },
    { title: props.contextLabel, href: index.url({ context_type: props.contextType }) },
    { title: props.item.name, href: '#' },
]);

const goToPage = (page: number) => {
    router.get(show.url({ context_type: props.contextType, item: props.item.uuid! }), { page }, { preserveState: true });
};

// ─── Appoint / Revoke ─────────────────────────────────────────
const {
    showAppointDialog,
    appointDialogContext,
    appointForm,
    openAppoint,
    submitAppoint,
    showRevokeDialog,
    revokeTarget,
    confirmRevoke,
    submitRevoke,
} = useAppointmentActions();
</script>

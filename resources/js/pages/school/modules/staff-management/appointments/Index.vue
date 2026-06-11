<template>
    <SchoolLayout container title="Appointments" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Appointments</h2>
                <p class="text-muted-foreground">Manage staff appointments by department, division, class, subject and more</p>
            </div>
        </div>

        <!-- Tabs -->
        <Tabs :model-value="contextType" @update:model-value="goToTab">
            <TabsList class="h-11 w-full justify-start overflow-x-auto rounded-none border-b bg-transparent p-0">
                <TabsTrigger
                    v-for="tab in contextTypes"
                    :key="tab.value"
                    :value="tab.value"
                    class="relative h-full rounded-none border-b-2 border-transparent px-4 text-sm font-medium text-muted-foreground shadow-none transition-colors data-[state=active]:border-primary data-[state=active]:text-foreground data-[state=active]:shadow-none"
                >
                    {{ tab.label }}
                </TabsTrigger>
            </TabsList>

            <!-- School-wide: single synthetic item, render roles directly -->
            <TabsContent v-if="contextType === 'school'" value="school" class="mt-4 space-y-4">
                <Card>
                    <CardContent class="space-y-2 p-4">
                        <RoleRow
                            v-for="role in contextItems[0]?.roles ?? []"
                            :key="role.role"
                            :role="role"
                            @appoint="openAppoint(contextItems[0], role)"
                            @revoke="(uuid, name) => confirmRevoke(uuid, role.label, name)"
                        />
                    </CardContent>
                </Card>
            </TabsContent>

            <!-- Context-grouped tabs -->
            <TabsContent v-else-if="contextType !== 'history'" :value="contextType" class="mt-4 space-y-4">
                <Card>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Name</TableHead>
                                    <TableHead>Roles</TableHead>
                                    <TableHead class="w-px" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="contextItems.length === 0">
                                    <TableCell colspan="3" class="py-12 text-center text-muted-foreground">
                                        No records found.
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="item in contextItems" :key="item.id">
                                    <TableCell class="font-medium">{{ item.name }}</TableCell>
                                    <TableCell>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <Badge
                                                v-for="role in item.roles"
                                                :key="role.role"
                                                :variant="role.single ? (role.holder ? 'secondary' : 'outline') : 'secondary'"
                                            >
                                                <template v-if="role.single">
                                                    {{ role.label }}: {{ role.holder ? role.holder.user.name : 'Unassigned' }}
                                                </template>
                                                <template v-else>
                                                    {{ role.label }} ({{ role.holders?.length ?? 0 }})
                                                </template>
                                            </Badge>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <Link :href="show.url({ context_type: contextType, item: item.uuid! })">
                                            <Button variant="outline" size="sm">
                                                <SlidersHorizontal class="mr-1.5 h-3.5 w-3.5" />
                                                Manage
                                            </Button>
                                        </Link>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <!-- Pagination -->
                <div v-if="paginatedItems && paginatedItems.total > 0" class="flex items-center justify-between px-2">
                    <div class="flex-1 text-sm text-muted-foreground">
                        Showing {{ paginatedItems.from }} to {{ paginatedItems.to }} of {{ paginatedItems.total }}
                    </div>
                    <div class="flex items-center space-x-2">
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="!paginatedItems.prev_page_url"
                            @click="goToPage(paginatedItems.current_page - 1)"
                        >
                            Previous
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="!paginatedItems.next_page_url"
                            @click="goToPage(paginatedItems.current_page + 1)"
                        >
                            Next
                        </Button>
                    </div>
                </div>
            </TabsContent>

            <!-- History tab -->
            <TabsContent v-else value="history" class="mt-4 space-y-4">
                <!-- Filters -->
                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
                    <Input
                        v-model="historyFilters.search"
                        placeholder="Search by name or role…"
                        class="col-span-2 w-full sm:max-w-sm"
                        @input="search"
                    />
                    <Select v-model="historyFilters.is_active" @update:model-value="filter">
                        <SelectTrigger class="w-full sm:w-36">
                            <SelectValue placeholder="State" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All</SelectItem>
                            <SelectItem value="true">Active</SelectItem>
                            <SelectItem value="false">Terminated</SelectItem>
                        </SelectContent>
                    </Select>
                    <Select v-model="historyFilters.role" @update:model-value="filter">
                        <SelectTrigger class="w-full sm:w-48">
                            <SelectValue placeholder="Role" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Roles</SelectItem>
                            <SelectItem v-for="r in roles" :key="r.id" :value="String(r.id)">
                                {{ r.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <!-- Table -->
                <Card>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Assignee</TableHead>
                                    <TableHead>Role</TableHead>
                                    <TableHead>Context</TableHead>
                                    <TableHead>
                                        <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('start_at')">
                                            Start Date
                                            <ArrowUpDown class="ml-2 h-4 w-4" />
                                        </Button>
                                    </TableHead>
                                    <TableHead>End Date</TableHead>
                                    <TableHead>State</TableHead>
                                    <TableHead>Assigned By</TableHead>
                                    <TableHead>Terminated By</TableHead>
                                    <TableHead>
                                        <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('created_at')">
                                            Created
                                            <ArrowUpDown class="ml-2 h-4 w-4" />
                                        </Button>
                                    </TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="!assignments || assignments.data.length === 0">
                                    <TableCell colspan="10" class="py-12 text-center text-muted-foreground">
                                        No appointments found.
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="ra in assignments?.data ?? []" :key="ra.uuid">
                                    <TableCell class="font-medium">{{ ra.user?.name ?? '—' }}</TableCell>
                                    <TableCell>
                                        <Badge variant="secondary">{{ ra.role?.name ?? '—' }}</Badge>
                                    </TableCell>
                                    <TableCell class="text-muted-foreground">{{ ra.context?.name ?? '—' }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{ ra.start_at ?? '—' }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{ ra.end_at ?? '—' }}</TableCell>
                                    <TableCell>
                                        <Badge :variant="ra.is_active ? 'success' : 'outline'">
                                            {{ ra.is_active ? 'Active' : 'Terminated' }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{ ra.assigned_by?.name ?? '—' }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{ ra.terminated_by?.name ?? '—' }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{ ra.created_at }}</TableCell>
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
                <div v-if="assignments && assignments.total > 0" class="flex items-center justify-between px-2">
                    <div class="flex-1 text-sm text-muted-foreground">
                        Showing {{ assignments.from }} to {{ assignments.to }} of {{ assignments.total }} assignments
                    </div>
                    <div class="flex items-center space-x-2">
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="!assignments.prev_page_url"
                            @click="goToPage(assignments.current_page - 1)"
                        >
                            Previous
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="!assignments.next_page_url"
                            @click="goToPage(assignments.current_page + 1)"
                        >
                            Next
                        </Button>
                    </div>
                </div>
            </TabsContent>
        </Tabs>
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
import { type ContextItem, type PaginatedAssignments, type Role } from './types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, SlidersHorizontal, X } from 'lucide-vue-next';
import { computed, reactive } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface RoleColumn {
    role: string;
    label: string;
    single: boolean;
}

interface PaginatedItems {
    data: ContextItem[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface ContextTypeTab {
    value: string;
    label: string;
}

interface Props {
    contextType: string;
    contextTypes: ContextTypeTab[];
    items?: PaginatedItems | ContextItem[];
    roleColumns?: RoleColumn[];
    assignments?: PaginatedAssignments;
    roles?: Role[];
    filters?: Record<string, string>;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff Management', href: '/staff-management/staff' },
    { title: 'Appointments', href: '/staff-management/appointments' },
    { title: props.contextTypes.find((tab) => tab.value === props.contextType)?.label ?? '', href: '#' },
]);

const paginatedItems = computed<PaginatedItems | null>(() => {
    if (!props.items || Array.isArray(props.items)) {
        return null;
    }
    return props.items;
});

const contextItems = computed<ContextItem[]>(() => {
    if (!props.items) {
        return [];
    }
    return Array.isArray(props.items) ? props.items : props.items.data;
});

// ─── Tab navigation ───────────────────────────────────────────
const goToTab = (value: string | number) => {
    router.get(index.url({ context_type: String(value) }), {}, { preserveState: true });
};

const goToPage = (page: number) => {
    if (props.contextType === 'history') {
        router.get(index.url({ context_type: 'history' }), { ...historyFilters, page }, { preserveState: true });
    } else {
        router.get(index.url({ context_type: props.contextType }), { page }, { preserveState: true });
    }
};

// ─── History filters ─────────────────────────────────────────
const historyFilters = reactive({
    search: props.filters?.search || '',
    is_active: props.filters?.is_active || 'all',
    role: props.filters?.role || 'all',
    sort: props.filters?.sort || 'created_at',
    direction: props.filters?.direction || 'desc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(index.url({ context_type: 'history' }), { ...historyFilters }, { preserveState: true, replace: true });
    }, 300);
};
const filter = () => router.get(index.url({ context_type: 'history' }), { ...historyFilters }, { preserveState: true, replace: true });
const sort = (field: string) => {
    historyFilters.sort = field;
    historyFilters.direction = historyFilters.sort === field && historyFilters.direction === 'asc' ? 'desc' : 'asc';
    filter();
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

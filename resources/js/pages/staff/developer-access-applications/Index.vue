<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { dashboard } from '@/routes/staff';
import { index, show as showRoute, approve as approveRoute, reject as rejectRoute } from '@/routes/staff/developer-access-applications';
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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import {
    CheckCircle2,
    Clock,
    Eye,
    Search,
    ShieldCheck,
    ShieldX,
    X,
    XCircle,
} from 'lucide-vue-next';

interface Application {
    id: number;
    user: { id: number; name: string; email: string };
    status: 'pending' | 'approved' | 'rejected';
    is_active: boolean;
    reason: string | null;
    applied_at: string;
    status_at: string | null;
    status_changed_by: { id: number; name: string } | null;
}

interface PaginatedApplications {
    data: Application[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

interface Props {
    applications: PaginatedApplications;
    filters: { status?: string; search?: string };
    statusCounts: { pending: number; approved: number; rejected: number };
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard.url() },
    { title: 'Developer Access Applications', href: index.url() },
];

// ── Filters ────────────────────────────────────────────────────────────────

const search = ref(props.filters.search ?? '');
const activeStatus = ref(props.filters.status ?? 'all');

const applyFilters = () => {
    router.get(
        index.url(),
        { status: activeStatus.value !== 'all' ? activeStatus.value : undefined, search: search.value || undefined },
        { preserveState: true, replace: true },
    );
};

const clearSearch = () => {
    search.value = '';
    applyFilters();
};

const setStatus = (status: string) => {
    activeStatus.value = status;
    applyFilters();
};

let searchTimer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 400);
});

// ── Approve dialog ─────────────────────────────────────────────────────────

const approveTarget = ref<Application | null>(null);
const approveDialogOpen = ref(false);
const approving = ref(false);

const openApprove = (app: Application) => {
    approveTarget.value = app;
    approveDialogOpen.value = true;
};

const confirmApprove = () => {
    if (!approveTarget.value) return;
    approving.value = true;
    router.post(approveRoute.url({ application: approveTarget.value.id }), {}, {
        preserveScroll: true,
        onFinish: () => {
            approveDialogOpen.value = false;
            approveTarget.value = null;
            approving.value = false;
        },
    });
};

// ── Reject / revoke dialog ─────────────────────────────────────────────────

const rejectTarget = ref<Application | null>(null);
const rejectReason = ref('');
const rejectDialogOpen = ref(false);
const rejecting = ref(false);

const openReject = (app: Application) => {
    rejectTarget.value = app;
    rejectReason.value = '';
    rejectDialogOpen.value = true;
};

const confirmReject = () => {
    if (!rejectTarget.value) return;
    rejecting.value = true;
    router.post(rejectRoute.url({ application: rejectTarget.value.id }), { reason: rejectReason.value }, {
        preserveScroll: true,
        onFinish: () => {
            rejectDialogOpen.value = false;
            rejectTarget.value = null;
            rejectReason.value = '';
            rejecting.value = false;
        },
    });
};

// ── Tabs ───────────────────────────────────────────────────────────────────

const totalCount = computed(() =>
    props.statusCounts.pending + props.statusCounts.approved + props.statusCounts.rejected,
);

const statusTabs = computed(() => [
    { key: 'all',      label: 'All',      count: totalCount.value },
    { key: 'pending',  label: 'Pending',  count: props.statusCounts.pending },
    { key: 'approved', label: 'Approved', count: props.statusCounts.approved },
    { key: 'rejected', label: 'Rejected', count: props.statusCounts.rejected },
]);

// ── Helpers ────────────────────────────────────────────────────────────────

const badgeVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    if (status === 'approved') return 'default';
    if (status === 'rejected') return 'destructive';
    return 'secondary';
};

const formatDate = (iso: string | null) =>
    iso ? new Date(iso).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : '—';

const getInitials = (name: string) =>
    name.split(' ').map((n: string) => n[0]).join('').toUpperCase().slice(0, 2);
</script>

<template>
    <Head title="Developer Access Applications" />

    <StaffLayout :breadcrumbs="breadcrumbItems">
        <div class="flex flex-col gap-6 p-6">

            <!-- Page heading -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Developer Access Applications</h1>
                    <p class="text-sm text-muted-foreground">Review and manage user requests for developer tools access.</p>
                </div>
                <Badge variant="outline" class="px-3 py-1 text-sm">
                    {{ applications.total }} total
                </Badge>
            </div>

            <!-- Stats cards -->
            <div class="grid gap-4 sm:grid-cols-3">
                <Card
                    class="cursor-pointer transition-colors hover:bg-muted/30"
                    :class="{ 'ring-2 ring-amber-400/60': activeStatus === 'pending' }"
                    @click="setStatus('pending')"
                >
                    <CardContent class="flex items-center gap-4 p-5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/30">
                            <Clock class="h-5 w-5 text-amber-600 dark:text-amber-400" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ statusCounts.pending }}</p>
                            <p class="text-sm text-muted-foreground">Pending Review</p>
                        </div>
                    </CardContent>
                </Card>
                <Card
                    class="cursor-pointer transition-colors hover:bg-muted/30"
                    :class="{ 'ring-2 ring-green-400/60': activeStatus === 'approved' }"
                    @click="setStatus('approved')"
                >
                    <CardContent class="flex items-center gap-4 p-5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30">
                            <CheckCircle2 class="h-5 w-5 text-green-600 dark:text-green-400" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ statusCounts.approved }}</p>
                            <p class="text-sm text-muted-foreground">Approved</p>
                        </div>
                    </CardContent>
                </Card>
                <Card
                    class="cursor-pointer transition-colors hover:bg-muted/30"
                    :class="{ 'ring-2 ring-red-400/60': activeStatus === 'rejected' }"
                    @click="setStatus('rejected')"
                >
                    <CardContent class="flex items-center gap-4 p-5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                            <XCircle class="h-5 w-5 text-red-600 dark:text-red-400" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ statusCounts.rejected }}</p>
                            <p class="text-sm text-muted-foreground">Rejected</p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Status tabs + search -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex gap-1 border-b sm:border-0">
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.key"
                        class="flex items-center gap-2 border-b-2 px-4 py-2 text-sm font-medium transition-colors sm:rounded-md sm:border-0 sm:px-3"
                        :class="activeStatus === tab.key
                            ? 'border-primary text-primary sm:bg-primary/10'
                            : 'border-transparent text-muted-foreground hover:text-foreground'"
                        @click="setStatus(tab.key)"
                    >
                        {{ tab.label }}
                        <Badge variant="secondary" class="min-w-6 justify-center text-xs tabular-nums">{{ tab.count }}</Badge>
                    </button>
                </div>

                <div class="relative w-full max-w-xs">
                    <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="Search by name or email…"
                        class="pl-9 pr-9"
                    />
                    <button
                        v-if="search"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground transition-colors hover:text-foreground"
                        @click="clearSearch"
                    >
                        <X class="h-4 w-4" />
                        <span class="sr-only">Clear search</span>
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>User</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden sm:table-cell">Applied</TableHead>
                            <TableHead class="hidden md:table-cell">Reviewed</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="applications.data.length === 0">
                            <TableCell colspan="5" class="py-16 text-center">
                                <div class="flex flex-col items-center gap-2 text-muted-foreground">
                                    <ShieldCheck class="h-10 w-10 opacity-30" />
                                    <p class="text-sm font-medium">No applications found</p>
                                    <p class="text-xs">Try adjusting your filters or search query.</p>
                                    <Button
                                        v-if="activeStatus !== 'all' || search"
                                        variant="outline"
                                        size="sm"
                                        class="mt-2"
                                        @click="() => { activeStatus = 'all'; clearSearch(); }"
                                    >
                                        Clear filters
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="app in applications.data"
                            :key="app.id"
                            class="cursor-pointer hover:bg-muted/40"
                            @click="router.visit(showRoute.url({ application: app.id }))"
                        >
                            <TableCell>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                        {{ getInitials(app.user.name) }}
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium">{{ app.user.name }}</div>
                                        <div class="text-xs text-muted-foreground">{{ app.user.email }}</div>
                                    </div>
                                </div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="badgeVariant(app.status)" class="capitalize text-xs">
                                    <CheckCircle2 v-if="app.status === 'approved'" class="mr-1 h-3 w-3" />
                                    <Clock v-else-if="app.status === 'pending'" class="mr-1 h-3 w-3" />
                                    <XCircle v-else class="mr-1 h-3 w-3" />
                                    {{ app.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden text-sm text-muted-foreground sm:table-cell">
                                {{ formatDate(app.applied_at) }}
                            </TableCell>
                            <TableCell class="hidden md:table-cell">
                                <template v-if="app.status_at">
                                    <p class="text-sm text-muted-foreground">{{ formatDate(app.status_at) }}</p>
                                    <p v-if="app.status_changed_by" class="text-xs text-muted-foreground">by {{ app.status_changed_by.name }}</p>
                                </template>
                                <span v-else class="text-sm text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-right" @click.stop>
                                <div class="flex items-center justify-end gap-2">
                                    <Button size="sm" variant="ghost" as-child>
                                        <Link :href="showRoute.url({ application: app.id })">
                                            <Eye class="mr-1 h-3.5 w-3.5" />
                                            View
                                        </Link>
                                    </Button>
                                    <template v-if="app.status === 'pending'">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="border-green-300 text-green-700 hover:bg-green-50 dark:border-green-800 dark:text-green-400 dark:hover:bg-green-950/30"
                                            @click="openApprove(app)"
                                        >
                                            <ShieldCheck class="mr-1 h-3.5 w-3.5" />
                                            Approve
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="border-destructive/30 text-destructive hover:bg-destructive/10"
                                            @click="openReject(app)"
                                        >
                                            <ShieldX class="mr-1 h-3.5 w-3.5" />
                                            Reject
                                        </Button>
                                    </template>
                                    <template v-else-if="app.status === 'approved'">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="border-destructive/30 text-destructive hover:bg-destructive/10"
                                            @click="openReject(app)"
                                        >
                                            <ShieldX class="mr-1 h-3.5 w-3.5" />
                                            Revoke
                                        </Button>
                                    </template>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Pagination -->
            <div v-if="applications.last_page > 1" class="flex items-center justify-between gap-4">
                <p class="text-sm text-muted-foreground">
                    Showing {{ applications.from }}–{{ applications.to }} of {{ applications.total }}
                </p>
                <div class="flex gap-1">
                    <template v-for="link in applications.links" :key="link.label">
                        <Button
                            v-if="link.url"
                            size="sm"
                            :variant="link.active ? 'default' : 'outline'"
                            @click="router.visit(link.url)"
                        ><span v-html="link.label" /></Button>
                        <Button v-else size="sm" variant="ghost" disabled><span v-html="link.label" /></Button>
                    </template>
                </div>
            </div>
        </div>

        <!-- Approve confirmation dialog -->
        <AlertDialog :open="approveDialogOpen" @update:open="approveDialogOpen = $event">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Approve Developer Access</AlertDialogTitle>
                    <AlertDialogDescription>
                        Grant <strong>{{ approveTarget?.user.name }}</strong> full access to developer tools
                        (OAuth applications, personal tokens, and API integrations)?
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel :disabled="approving">Cancel</AlertDialogCancel>
                    <AlertDialogAction :disabled="approving" @click="confirmApprove">
                        {{ approving ? 'Approving…' : 'Approve' }}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <!-- Reject / revoke dialog -->
        <AlertDialog :open="rejectDialogOpen" @update:open="rejectDialogOpen = $event">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>
                        {{ rejectTarget?.status === 'approved' ? 'Revoke' : 'Reject' }} Developer Access
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        {{ rejectTarget?.status === 'approved' ? 'Revoke' : 'Reject' }}
                        developer access for <strong>{{ rejectTarget?.user.name }}</strong>.
                        You can optionally provide a reason.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <div class="px-6 pb-2">
                    <Label for="reject-reason" class="mb-1.5 block text-sm">Reason (optional)</Label>
                    <Textarea
                        id="reject-reason"
                        v-model="rejectReason"
                        placeholder="Explain why the application was rejected or access was revoked…"
                        class="resize-none"
                        rows="3"
                    />
                </div>
                <AlertDialogFooter>
                    <AlertDialogCancel :disabled="rejecting">Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        :disabled="rejecting"
                        @click="confirmReject"
                    >
                        {{ rejecting ? 'Processing…' : (rejectTarget?.status === 'approved' ? 'Revoke' : 'Reject') }}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </StaffLayout>
</template>

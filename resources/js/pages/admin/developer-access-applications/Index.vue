<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { index, show as showRoute, approve as approveRoute, reject as rejectRoute } from '@/routes/admin/developer-access-applications';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { CheckCircle2, Clock, Eye, Search, ShieldCheck, ShieldX, XCircle } from 'lucide-vue-next';

interface Application {
    id: number;
    user: { id: number; name: string; email: string };
    status: 'pending' | 'approved' | 'rejected';
    is_active: boolean;
    reason: string | null;
    applied_at: string;
    status_at: string | null;
}

interface PaginatedApplications {
    data: Application[];
    current_page: number;
    last_page: number;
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
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Developer Access Applications', href: index.url() },
];

// Filters
const search = ref(props.filters.search ?? '');
const activeStatus = ref(props.filters.status ?? 'all');

const applyFilters = () => {
    router.get(index.url(), { status: activeStatus.value, search: search.value }, { preserveState: true, replace: true });
};

const setStatus = (status: string) => {
    activeStatus.value = status;
    applyFilters();
};

// Approve dialog
const approveTarget = ref<Application | null>(null);
const approveDialogOpen = ref(false);

const openApprove = (app: Application) => {
    approveTarget.value = app;
    approveDialogOpen.value = true;
};

const confirmApprove = () => {
    if (!approveTarget.value) return;
    router.post(approveRoute.url({ application: approveTarget.value.id }), {}, {
        preserveScroll: true,
        onFinish: () => {
            approveDialogOpen.value = false;
            approveTarget.value = null;
        },
    });
};

// Reject dialog
const rejectTarget = ref<Application | null>(null);
const rejectReason = ref('');
const rejectDialogOpen = ref(false);

const openReject = (app: Application) => {
    rejectTarget.value = app;
    rejectReason.value = '';
    rejectDialogOpen.value = true;
};

const confirmReject = () => {
    if (!rejectTarget.value) return;
    router.post(rejectRoute.url({ application: rejectTarget.value.id }), { reason: rejectReason.value }, {
        preserveScroll: true,
        onFinish: () => {
            rejectDialogOpen.value = false;
            rejectTarget.value = null;
            rejectReason.value = '';
        },
    });
};

const statusTabs = computed(() => [
    { key: 'all', label: 'All', count: props.statusCounts.pending + props.statusCounts.approved + props.statusCounts.rejected },
    { key: 'pending', label: 'Pending', count: props.statusCounts.pending },
    { key: 'approved', label: 'Approved', count: props.statusCounts.approved },
    { key: 'rejected', label: 'Rejected', count: props.statusCounts.rejected },
]);

const badgeVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    if (status === 'approved') return 'default';
    if (status === 'rejected') return 'destructive';
    return 'secondary';
};

const formatDate = (iso: string | null) => {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
};
</script>

<template>
    <Head title="Developer Access Applications" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="flex flex-col gap-6 p-6">

            <!-- Page heading -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Developer Access Applications</h1>
                <p class="text-muted-foreground text-sm">Review and manage user requests for developer tools access.</p>
            </div>

            <!-- Stats cards -->
            <div class="grid gap-4 sm:grid-cols-3">
                <Card class="cursor-pointer transition-colors hover:bg-muted/30" @click="setStatus('pending')">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/30">
                            <Clock class="h-5 w-5 text-amber-600 dark:text-amber-400" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ statusCounts.pending }}</p>
                            <p class="text-sm text-muted-foreground">Pending Review</p>
                        </div>
                    </CardContent>
                </Card>
                <Card class="cursor-pointer transition-colors hover:bg-muted/30" @click="setStatus('approved')">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30">
                            <CheckCircle2 class="h-5 w-5 text-green-600 dark:text-green-400" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ statusCounts.approved }}</p>
                            <p class="text-sm text-muted-foreground">Approved</p>
                        </div>
                    </CardContent>
                </Card>
                <Card class="cursor-pointer transition-colors hover:bg-muted/30" @click="setStatus('rejected')">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                            <XCircle class="h-5 w-5 text-red-600 dark:text-red-400" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ statusCounts.rejected }}</p>
                            <p class="text-sm text-muted-foreground">Rejected</p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Status tabs + search row -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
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
                        <Badge variant="secondary" class="text-xs tabular-nums min-w-[1.5rem] justify-center">{{ tab.count }}</Badge>
                    </button>
                </div>

                <div class="relative w-full max-w-xs">
                    <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="Search by name or email…"
                        class="pl-9"
                        @keyup.enter="applyFilters"
                    />
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>User</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Applied</TableHead>
                            <TableHead>Reviewed</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="applications.data.length === 0">
                            <TableCell colspan="5" class="py-16 text-center">
                                <div class="flex flex-col items-center gap-2 text-muted-foreground">
                                    <ShieldCheck class="h-8 w-8 opacity-40" />
                                    <p class="text-sm font-medium">No applications found</p>
                                    <p class="text-xs">Try adjusting your filters or search query.</p>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="app in applications.data"
                            :key="app.id"
                            class="group"
                        >
                            <TableCell>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-semibold">
                                        {{ app.user.name.split(' ').map((n: string) => n[0]).join('').toUpperCase().slice(0, 2) }}
                                    </div>
                                    <div>
                                        <div class="font-medium text-sm">{{ app.user.name }}</div>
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
                            <TableCell class="text-sm text-muted-foreground">
                                {{ formatDate(app.applied_at) }}
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ formatDate(app.status_at) }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end items-center gap-2">
                                    <!-- View button always visible -->
                                    <Button size="sm" variant="ghost" as-child>
                                        <Link :href="showRoute.url({ application: app.id })">
                                            <Eye class="mr-1 h-3.5 w-3.5" />
                                            View
                                        </Link>
                                    </Button>

                                    <!-- Quick actions -->
                                    <template v-if="app.status === 'pending'">
                                        <Button size="sm" variant="outline" class="text-green-700 border-green-300 hover:bg-green-50 dark:text-green-400 dark:border-green-800 dark:hover:bg-green-950/30" @click="openApprove(app)">
                                            <ShieldCheck class="mr-1 h-3.5 w-3.5" />
                                            Approve
                                        </Button>
                                        <Button size="sm" variant="outline" class="text-destructive border-destructive/30 hover:bg-destructive/10" @click="openReject(app)">
                                            <ShieldX class="mr-1 h-3.5 w-3.5" />
                                            Reject
                                        </Button>
                                    </template>
                                    <template v-else-if="app.status === 'approved'">
                                        <Button size="sm" variant="outline" class="text-destructive border-destructive/30 hover:bg-destructive/10" @click="openReject(app)">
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
            <div v-if="applications.last_page > 1" class="flex justify-center gap-1">
                <template v-for="link in applications.links" :key="link.label">
                    <Button
                        v-if="link.url"
                        size="sm"
                        :variant="link.active ? 'default' : 'outline'"
                        @click="router.get(link.url)"
                        v-html="link.label"
                    />
                    <Button v-else size="sm" variant="ghost" disabled v-html="link.label" />
                </template>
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
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction @click="confirmApprove">Approve</AlertDialogAction>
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
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="confirmReject"
                    >
                        {{ rejectTarget?.status === 'approved' ? 'Revoke' : 'Reject' }}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppLayout>
</template>

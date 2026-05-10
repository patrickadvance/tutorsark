<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { dashboard } from '@/routes/staff';
import { index as indexRoute, approve as approveRoute, reject as rejectRoute } from '@/routes/staff/developer-access-applications';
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
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Clock,
    History,
    Mail,
    ShieldCheck,
    ShieldX,
    User,
    XCircle,
} from 'lucide-vue-next';

interface StatusChange {
    id: number;
    from_status: string | null;
    to_status: string;
    reason: string | null;
    changed_at: string;
    changed_by: { id: number; name: string; email: string } | null;
}

interface Application {
    id: number;
    user: { id: number; name: string; email: string };
    status: 'pending' | 'approved' | 'rejected';
    is_active: boolean;
    reason: string | null;
    applied_at: string;
    status_at: string | null;
    status_changed_by: { id: number; name: string; email: string } | null;
    status_changes: StatusChange[];
}

interface Props {
    application: Application;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard.url() },
    { title: 'Developer Access Applications', href: indexRoute.url() },
    { title: props.application.user.name, href: '#' },
];

// ── Approve dialog ─────────────────────────────────────────────────────────

const approveDialogOpen = ref(false);
const approving = ref(false);

const confirmApprove = () => {
    approving.value = true;
    router.post(approveRoute.url({ application: props.application.id }), {}, {
        preserveScroll: true,
        onFinish: () => {
            approveDialogOpen.value = false;
            approving.value = false;
        },
    });
};

// ── Reject / revoke dialog ─────────────────────────────────────────────────

const rejectDialogOpen = ref(false);
const rejectReason = ref('');
const rejecting = ref(false);

const openReject = () => {
    rejectReason.value = props.application.reason ?? '';
    rejectDialogOpen.value = true;
};

const confirmReject = () => {
    rejecting.value = true;
    router.post(rejectRoute.url({ application: props.application.id }), { reason: rejectReason.value }, {
        preserveScroll: true,
        onFinish: () => {
            rejectDialogOpen.value = false;
            rejectReason.value = '';
            rejecting.value = false;
        },
    });
};

// ── Helpers ────────────────────────────────────────────────────────────────

const badgeVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    if (status === 'approved') return 'default';
    if (status === 'rejected') return 'destructive';
    return 'secondary';
};

const formatDate = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleDateString(undefined, {
              year: 'numeric', month: 'short', day: 'numeric',
              hour: '2-digit', minute: '2-digit',
          })
        : '—';

const getInitials = (name: string) =>
    name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
</script>

<template>
    <Head :title="`${application.user.name} — Developer Access`" />

    <StaffLayout :breadcrumbs="breadcrumbItems">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 p-6">

            <!-- Back + header -->
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Button variant="outline" size="icon" as-child class="shrink-0">
                        <Link :href="indexRoute.url()">
                            <ArrowLeft class="h-4 w-4" />
                            <span class="sr-only">Back</span>
                        </Link>
                    </Button>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">Developer Access Application</h1>
                        <p class="text-sm text-muted-foreground">Review this application and take action.</p>
                    </div>
                </div>
                <Badge :variant="badgeVariant(application.status)" class="shrink-0 px-3 py-1 text-sm capitalize">
                    <CheckCircle2 v-if="application.status === 'approved'" class="mr-1.5 h-3.5 w-3.5" />
                    <Clock v-else-if="application.status === 'pending'" class="mr-1.5 h-3.5 w-3.5" />
                    <XCircle v-else class="mr-1.5 h-3.5 w-3.5" />
                    {{ application.status }}
                </Badge>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">

                <!-- ── Left column ──────────────────────────────────── -->
                <div class="flex flex-col gap-6 lg:col-span-2">

                    <!-- Applicant -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="flex items-center gap-2 text-base">
                                <User class="h-4 w-4 text-muted-foreground" />
                                Applicant
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="flex items-center gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary/10 text-lg font-semibold text-primary">
                                    {{ getInitials(application.user.name) }}
                                </div>
                                <div>
                                    <p class="text-base font-semibold">{{ application.user.name }}</p>
                                    <p class="flex items-center gap-1.5 text-sm text-muted-foreground">
                                        <Mail class="h-3.5 w-3.5" />
                                        {{ application.user.email }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Application Details -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="flex items-center gap-2 text-base">
                                <CalendarDays class="h-4 w-4 text-muted-foreground" />
                                Application Details
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Applied</p>
                                    <p class="text-sm font-medium">{{ formatDate(application.applied_at) }}</p>
                                </div>
                                <div>
                                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Last Reviewed</p>
                                    <p class="text-sm font-medium">{{ formatDate(application.status_at) }}</p>
                                </div>
                                <div v-if="application.status_changed_by">
                                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Reviewed By</p>
                                    <p class="text-sm font-medium">{{ application.status_changed_by.name }}</p>
                                    <p class="text-xs text-muted-foreground">{{ application.status_changed_by.email }}</p>
                                </div>
                                <div>
                                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Current Status</p>
                                    <Badge :variant="badgeVariant(application.status)" class="capitalize text-xs">
                                        {{ application.status }}
                                    </Badge>
                                </div>
                            </div>

                            <template v-if="application.reason">
                                <Separator />
                                <div>
                                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-muted-foreground">Rejection / Revocation Reason</p>
                                    <p class="rounded-md border bg-muted/50 px-3 py-2 text-sm text-muted-foreground">
                                        {{ application.reason }}
                                    </p>
                                </div>
                            </template>
                        </CardContent>
                    </Card>

                    <!-- Status History -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="flex items-center gap-2 text-base">
                                <History class="h-4 w-4 text-muted-foreground" />
                                Status History
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p v-if="application.status_changes.length === 0" class="py-2 text-sm text-muted-foreground">
                                No status changes recorded yet.
                            </p>
                            <ol v-else class="relative ml-3 space-y-6 border-l border-border">
                                <li
                                    v-for="change in application.status_changes"
                                    :key="change.id"
                                    class="ml-5"
                                >
                                    <span class="absolute -left-2.5 flex h-5 w-5 items-center justify-center rounded-full border bg-background">
                                        <CheckCircle2 v-if="change.to_status === 'approved'" class="h-3 w-3 text-green-600" />
                                        <XCircle v-else-if="change.to_status === 'rejected'" class="h-3 w-3 text-destructive" />
                                        <Clock v-else class="h-3 w-3 text-muted-foreground" />
                                    </span>
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-medium capitalize">
                                                <span v-if="change.from_status" class="capitalize text-muted-foreground">{{ change.from_status }} → </span>{{ change.to_status }}
                                            </p>
                                            <p v-if="change.changed_by" class="text-xs text-muted-foreground">
                                                by {{ change.changed_by.name }}
                                            </p>
                                            <p v-if="change.reason" class="mt-1 text-xs italic text-muted-foreground">
                                                "{{ change.reason }}"
                                            </p>
                                        </div>
                                        <time class="shrink-0 text-xs text-muted-foreground">{{ formatDate(change.changed_at) }}</time>
                                    </div>
                                </li>
                            </ol>
                        </CardContent>
                    </Card>
                </div>

                <!-- ── Right column: Actions ────────────────────────── -->
                <div class="flex flex-col gap-4">
                    <Card class="sticky top-6">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">Actions</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">

                            <!-- Pending -->
                            <template v-if="application.status === 'pending'">
                                <Button class="w-full" @click="approveDialogOpen = true">
                                    <ShieldCheck class="mr-2 h-4 w-4" />
                                    Approve Access
                                </Button>
                                <Button class="w-full" variant="destructive" @click="openReject">
                                    <ShieldX class="mr-2 h-4 w-4" />
                                    Reject Application
                                </Button>
                            </template>

                            <!-- Approved -->
                            <template v-else-if="application.status === 'approved'">
                                <Alert class="border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/30">
                                    <CheckCircle2 class="h-4 w-4 text-green-600" />
                                    <AlertDescription class="text-xs text-green-700 dark:text-green-400">
                                        Developer access is currently active for this user.
                                    </AlertDescription>
                                </Alert>
                                <Button class="w-full" variant="destructive" @click="openReject">
                                    <ShieldX class="mr-2 h-4 w-4" />
                                    Revoke Access
                                </Button>
                            </template>

                            <!-- Rejected -->
                            <template v-else>
                                <Alert class="border-destructive/30 bg-destructive/5">
                                    <XCircle class="h-4 w-4 text-destructive" />
                                    <AlertDescription class="text-xs text-destructive">
                                        This application was rejected.
                                    </AlertDescription>
                                </Alert>
                                <Button class="w-full" @click="approveDialogOpen = true">
                                    <ShieldCheck class="mr-2 h-4 w-4" />
                                    Approve Access
                                </Button>
                            </template>

                            <Separator />
                            <Button class="w-full" variant="outline" as-child>
                                <Link :href="indexRoute.url()">
                                    <ArrowLeft class="mr-2 h-4 w-4" />
                                    Back to Applications
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>

        <!-- Approve dialog -->
        <AlertDialog :open="approveDialogOpen" @update:open="approveDialogOpen = $event">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Approve Developer Access</AlertDialogTitle>
                    <AlertDialogDescription>
                        Grant <strong>{{ application.user.name }}</strong> full access to developer tools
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
                        {{ application.status === 'approved' ? 'Revoke' : 'Reject' }} Developer Access
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        {{ application.status === 'approved' ? 'Revoke' : 'Reject' }}
                        developer access for <strong>{{ application.user.name }}</strong>.
                        You can optionally provide a reason.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <div class="px-6 pb-2">
                    <Label for="reject-reason" class="mb-1.5 block text-sm">Reason (optional)</Label>
                    <Textarea
                        id="reject-reason"
                        v-model="rejectReason"
                        placeholder="Explain why access was rejected or revoked…"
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
                        {{ rejecting ? 'Processing…' : (application.status === 'approved' ? 'Revoke' : 'Reject') }}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </StaffLayout>
</template>

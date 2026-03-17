<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { index as indexRoute, approve as approveRoute, reject as rejectRoute } from '@/routes/admin/developer-access-applications';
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
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import {
    ArrowLeft,
    CheckCircle2,
    Clock,
    User,
    Mail,
    CalendarDays,
    ShieldCheck,
    ShieldX,
    History,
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
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Developer Access Applications', href: indexRoute.url() },
    { title: props.application.user.name, href: '#' },
];

// Approve dialog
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

// Reject / revoke dialog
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

const statusLabel: Record<string, string> = {
    pending: 'Pending',
    approved: 'Approved',
    rejected: 'Rejected',
};

const badgeVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    if (status === 'approved') return 'default';
    if (status === 'rejected') return 'destructive';
    return 'secondary';
};

const formatDate = (iso: string | null) => {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString(undefined, {
        year: 'numeric', month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit',
    });
};

const getInitials = (name: string) => name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
</script>

<template>
    <Head :title="`Application — ${application.user.name}`" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="flex flex-col gap-6 p-6 max-w-5xl mx-auto">

            <!-- Back + header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <Button variant="ghost" size="icon" as-child>
                        <Link :href="indexRoute.url()">
                            <ArrowLeft class="h-4 w-4" />
                        </Link>
                    </Button>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">Developer Access Application</h1>
                        <p class="text-sm text-muted-foreground">Review this application and take action.</p>
                    </div>
                </div>
                <Badge :variant="badgeVariant(application.status)" class="text-sm px-3 py-1 capitalize">
                    <CheckCircle2 v-if="application.status === 'approved'" class="mr-1.5 h-3.5 w-3.5" />
                    <Clock v-else-if="application.status === 'pending'" class="mr-1.5 h-3.5 w-3.5" />
                    <XCircle v-else class="mr-1.5 h-3.5 w-3.5" />
                    {{ statusLabel[application.status] }}
                </Badge>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">

                <!-- Left column: User + Application details -->
                <div class="lg:col-span-2 flex flex-col gap-6">

                    <!-- User Card -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base flex items-center gap-2">
                                <User class="h-4 w-4 text-muted-foreground" />
                                Applicant
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="flex items-center gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary font-semibold text-lg">
                                    {{ getInitials(application.user.name) }}
                                </div>
                                <div>
                                    <p class="font-semibold text-base">{{ application.user.name }}</p>
                                    <p class="text-sm text-muted-foreground flex items-center gap-1.5">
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
                            <CardTitle class="text-base flex items-center gap-2">
                                <CalendarDays class="h-4 w-4 text-muted-foreground" />
                                Application Details
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide mb-1">Applied</p>
                                    <p class="text-sm font-medium">{{ formatDate(application.applied_at) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide mb-1">Last Reviewed</p>
                                    <p class="text-sm font-medium">{{ formatDate(application.status_at) }}</p>
                                </div>
                                <div v-if="application.status_changed_by">
                                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide mb-1">Reviewed By</p>
                                    <p class="text-sm font-medium">{{ application.status_changed_by.name }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide mb-1">Current Status</p>
                                    <Badge :variant="badgeVariant(application.status)" class="capitalize text-xs">
                                        {{ statusLabel[application.status] }}
                                    </Badge>
                                </div>
                            </div>

                            <template v-if="application.reason">
                                <Separator />
                                <div>
                                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide mb-2">Rejection Reason</p>
                                    <p class="text-sm text-muted-foreground bg-muted/50 rounded-md px-3 py-2 border">
                                        {{ application.reason }}
                                    </p>
                                </div>
                            </template>
                        </CardContent>
                    </Card>

                    <!-- Status History -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base flex items-center gap-2">
                                <History class="h-4 w-4 text-muted-foreground" />
                                Status History
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div v-if="application.status_changes.length === 0" class="text-sm text-muted-foreground py-2">
                                No status changes recorded yet.
                            </div>
                            <ol v-else class="relative border-l border-border ml-3 space-y-6">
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
                                                <span v-if="change.from_status" class="text-muted-foreground capitalize">{{ change.from_status }} →</span>
                                                {{ change.to_status }}
                                            </p>
                                            <p v-if="change.changed_by" class="text-xs text-muted-foreground">
                                                by {{ change.changed_by.name }}
                                            </p>
                                            <p v-if="change.reason" class="text-xs text-muted-foreground mt-1 italic">
                                                "{{ change.reason }}"
                                            </p>
                                        </div>
                                        <time class="text-xs text-muted-foreground whitespace-nowrap">{{ formatDate(change.changed_at) }}</time>
                                    </div>
                                </li>
                            </ol>
                        </CardContent>
                    </Card>
                </div>

                <!-- Right column: Actions -->
                <div class="flex flex-col gap-4">
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">Actions</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <!-- Pending: Approve + Reject -->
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

                            <!-- Approved: Revoke only -->
                            <template v-else-if="application.status === 'approved'">
                                <Alert class="border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/30">
                                    <CheckCircle2 class="h-4 w-4 text-green-600" />
                                    <AlertDescription class="text-green-700 dark:text-green-400 text-xs">
                                        Developer access is currently active for this user.
                                    </AlertDescription>
                                </Alert>
                                <Button class="w-full" variant="destructive" @click="openReject">
                                    <ShieldX class="mr-2 h-4 w-4" />
                                    Revoke Access
                                </Button>
                            </template>

                            <!-- Rejected: Re-approve -->
                            <template v-else>
                                <Alert class="border-destructive/30 bg-destructive/5">
                                    <XCircle class="h-4 w-4 text-destructive" />
                                    <AlertDescription class="text-destructive text-xs">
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
    </AppLayout>
</template>

<template>
    <SchoolLayout container title="Invitations" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Invitations</h2>
                <p class="text-muted-foreground">Invite users to join this school by email</p>
            </div>
            <Dialog v-model:open="showDialog">
                <DialogTrigger asChild>
                    <Button>
                        <Mail class="mr-2 h-4 w-4" />
                        Invite User
                    </Button>
                </DialogTrigger>
                <DialogScrollContent class="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Invite a User</DialogTitle>
                        <DialogDescription>
                            An invitation email will be sent. The link expires in 7 days.
                        </DialogDescription>
                    </DialogHeader>
                    <form @submit.prevent="sendInvitation" class="space-y-4">
                        <div class="space-y-2">
                            <Label for="inv-email">
                                Email <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="inv-email"
                                v-model="form.email"
                                type="email"
                                placeholder="user@example.com"
                                :class="{ 'border-destructive': form.errors.email }"
                                required
                            />
                            <p v-if="form.errors.email" class="text-sm text-destructive">
                                {{ form.errors.email }}
                            </p>
                        </div>
                        <div class="space-y-2">
                            <Label for="inv-name">Name <span class="text-muted-foreground text-xs">(optional)</span></Label>
                            <Input
                                id="inv-name"
                                v-model="form.name"
                                type="text"
                                placeholder="Jane Doe"
                                :class="{ 'border-destructive': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="text-sm text-destructive">
                                {{ form.errors.name }}
                            </p>
                        </div>
                        <div class="space-y-2">
                            <Label for="inv-message">Personal Message <span class="text-muted-foreground text-xs">(optional)</span></Label>
                            <Textarea
                                id="inv-message"
                                v-model="form.message"
                                placeholder="Write a short message to include in the invitation email..."
                                rows="3"
                                :class="{ 'border-destructive': form.errors.message }"
                            />
                            <p v-if="form.errors.message" class="text-sm text-destructive">
                                {{ form.errors.message }}
                            </p>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" @click="showDialog = false" :disabled="form.processing">
                                Cancel
                            </Button>
                            <Button type="submit" :disabled="form.processing">
                                <span v-if="form.processing" class="mr-2">
                                    <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                                </span>
                                Send Invitation
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogScrollContent>
            </Dialog>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            
                <Input v-model="filters.search" placeholder="Search by email or name..." class="w-full sm:max-w-sm" @input="search" />
            
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Filter by status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="pending">Pending</SelectItem>
                    <SelectItem value="accepted">Accepted</SelectItem>
                    <SelectItem value="declined">Declined</SelectItem>
                    <SelectItem value="cancelled">Cancelled</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Email</TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Invited By</TableHead>
                            <TableHead>Expires</TableHead>
                            <TableHead>Sent</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="invitations.data.length === 0">
                            <TableCell colspan="7" class="py-12 text-center text-muted-foreground">
                                No invitations found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="invitation in invitations.data" :key="invitation.id">
                            <TableCell>{{ invitation.email }}</TableCell>
                            <TableCell>{{ invitation.name || '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(invitation.status)">
                                    {{ invitation.status }}
                                </Badge>
                            </TableCell>
                            <TableCell>{{ invitation.inviter?.name || '—' }}</TableCell>
                            <TableCell>
                                <span :class="{ 'text-destructive': isExpired(invitation) }">
                                    {{ invitation.expires_at ? formatDate(invitation.expires_at) : '—' }}
                                </span>
                            </TableCell>
                            <TableCell>
                                <span class="text-sm text-muted-foreground">
                                    {{ formatDate(invitation.created_at) }}
                                </span>
                            </TableCell>
                            <TableCell class="text-right">
                                <template v-if="invitation.status === 'pending'">
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="icon" class="h-8 w-8">
                                                <MoreHorizontal class="h-4 w-4" />
                                                <span class="sr-only">Actions</span>
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem @click="resendInvitation(invitation)">
                                                <RefreshCw class="mr-2 h-4 w-4" />
                                                Resend
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem
                                                class="text-destructive focus:text-destructive"
                                                @click="cancelInvitation(invitation)"
                                            >
                                                <Ban class="mr-2 h-4 w-4" />
                                                Cancel
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </template>
                                <span v-else class="text-muted-foreground text-sm">—</span>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">
                Showing {{ invitations.from ?? 0 }} to {{ invitations.to ?? 0 }} of {{ invitations.total }} invitations
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!invitations.prev_page_url" @click="goToPage(invitations.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!invitations.next_page_url" @click="goToPage(invitations.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue';
import { type BreadcrumbItem } from '@/types';
import { index, store, destroy, resend } from '@/routes/school/user-management/user-invitations';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Ban, Mail, MoreHorizontal, RefreshCw } from 'lucide-vue-next';

interface Inviter {
    id: number;
    name: string;
}

interface Invitation {
    id: number;
    email: string;
    name: string | null;
    status: 'pending' | 'accepted' | 'declined' | 'cancelled';
    invited_by: number;
    inviter: Inviter | null;
    message: string | null;
    expires_at: string | null;
    created_at: string;
}

interface PaginatedInvitations {
    data: Invitation[];
    from: number | null;
    to: number | null;
    total: number;
    current_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Filters {
    search?: string;
    status?: string;
}

interface Props {
    invitations: PaginatedInvitations;
    filters: Filters;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Invitations', href: '/user-management/user-invitations' },
];

const showDialog = ref(false);

const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
});

const form = useForm({
    email: '',
    name: '',
    message: '',
});

const sendInvitation = (): void => {
    form.post(store.url(), {
        onSuccess: () => {
            showDialog.value = false;
            form.reset();
        },
    });
};

const resendInvitation = (invitation: Invitation): void => {
    if (confirm(`Resend invitation to ${invitation.email}?`)) {
        router.post(resend.url({ userInvitation: invitation.id }), {}, { preserveState: false });
    }
};

const cancelInvitation = (invitation: Invitation): void => {
    if (confirm(`Cancel invitation to ${invitation.email}? This cannot be undone.`)) {
        router.delete(destroy.url({ user_invitation: invitation.id }));
    }
};

const search = (): void => {
    setTimeout(() => {
        router.get(index.url(), filters, { preserveState: true, replace: true });
    }, 300);
};

const filter = (): void => {
    router.get(index.url(), filters, { preserveState: true, replace: true });
};

const goToPage = (page: number): void => {
    router.get(index.url(), { ...filters, page }, { preserveState: true });
};

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    const map: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        pending:   'secondary',
        accepted:  'default',
        declined:  'destructive',
        cancelled: 'outline',
    };
    return map[status] ?? 'outline';
};

const formatDate = (dateStr: string): string => {
    return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};

const isExpired = (invitation: Invitation): boolean => {
    return invitation.status === 'pending' && !!invitation.expires_at && new Date(invitation.expires_at) < new Date();
};
</script>

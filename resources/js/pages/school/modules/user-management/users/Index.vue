<template>
    <SchoolLayout container title="Users Management" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Users Management</h2>
                <p class="text-muted-foreground">Manage system users and their access levels</p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <Dialog v-model:open="showInviteDialog">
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
                                    v-model="inviteForm.email"
                                    type="email"
                                    placeholder="user@example.com"
                                    :class="{ 'border-destructive': inviteForm.errors.email }"
                                    required
                                />
                                <p v-if="inviteForm.errors.email" class="text-sm text-destructive">
                                    {{ inviteForm.errors.email }}
                                </p>
                            </div>
                            <div class="space-y-2">
                                <Label for="inv-name">Name <span class="text-muted-foreground text-xs">(optional)</span></Label>
                                <Input
                                    id="inv-name"
                                    v-model="inviteForm.name"
                                    type="text"
                                    placeholder="Jane Doe"
                                    :class="{ 'border-destructive': inviteForm.errors.name }"
                                />
                                <p v-if="inviteForm.errors.name" class="text-sm text-destructive">
                                    {{ inviteForm.errors.name }}
                                </p>
                            </div>
                            <div class="space-y-2">
                                <Label for="inv-message">Personal Message <span class="text-muted-foreground text-xs">(optional)</span></Label>
                                <Textarea
                                    id="inv-message"
                                    v-model="inviteForm.message"
                                    placeholder="Write a short message to include in the invitation email..."
                                    rows="3"
                                    :class="{ 'border-destructive': inviteForm.errors.message }"
                                />
                                <p v-if="inviteForm.errors.message" class="text-sm text-destructive">
                                    {{ inviteForm.errors.message }}
                                </p>
                            </div>
                            <DialogFooter>
                                <Button type="button" variant="outline" @click="showInviteDialog = false" :disabled="inviteForm.processing">
                                    Cancel
                                </Button>
                                <Button type="submit" :disabled="inviteForm.processing">
                                    <span v-if="inviteForm.processing" class="mr-2">
                                        <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                                    </span>
                                    Send Invitation
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogScrollContent>
                </Dialog>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search users..." class="col-span-2 w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.role" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Filter by role" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Roles</SelectItem>
                    <SelectItem v-for="role in roles" :key="role.id" :value="role.name">
                        {{ role.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.verified" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Verification" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Users</SelectItem>
                    <SelectItem value="verified">Verified</SelectItem>
                    <SelectItem value="unverified">Unverified</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Active status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>
                                <Button variant="ghost" @click="sort('name')" class="h-auto p-0 font-semibold">
                                    Name
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('email')" class="h-auto p-0 font-semibold">
                                    Email
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Roles</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('created_at')" class="h-auto p-0 font-semibold">
                                    Created
                                    <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="user in users.data" :key="user.id">
                            <TableCell class="font-medium">
                                <div class="flex items-center space-x-3">
                                    <div class="h-10 w-10 shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-300">
                                            <span class="text-sm font-medium text-gray-700">
                                                {{ user.name.charAt(0).toUpperCase() }}
                                            </span>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="font-medium">{{ user.name }}</p>
                                    </div>
                                </div>
                            </TableCell>
                            <TableCell>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span>{{ user.email }}</span>
                                    <Badge v-if="user.email_verified_at" variant="secondary" class="text-xs">
                                        <CheckCircle class="mr-1 h-3 w-3" />
                                        Verified
                                    </Badge>
                                    <Badge v-else variant="outline" class="text-xs">
                                        <XCircle class="mr-1 h-3 w-3" />
                                        Unverified
                                    </Badge>
                                </div>
                            </TableCell>
                            <TableCell>
                                <div class="flex flex-wrap gap-1">
                                    <Badge v-for="role in user.roles" :key="role.id" variant="outline" class="text-xs">
                                        {{ role.name }}
                                    </Badge>
                                    <span v-if="user.roles.length === 0" class="text-sm text-muted-foreground">No roles assigned</span>
                                </div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="user.is_active ? 'default' : 'secondary'" class="text-xs">
                                    {{ user.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <span class="text-sm text-muted-foreground">
                                    {{ user.formatted_created_at }}
                                </span>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-2">
                                    <Link :href="show.url({ user: user.id })">
                                        <Button variant="ghost" size="sm">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="sm">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem @click="toggleActiveStatus(user)" v-if="user.id !== $page.props.auth.user.id">
                                                <component :is="user.is_active ? UserX : UserCheck" class="mr-2 h-4 w-4" />
                                                {{ user.is_active ? 'Deactivate' : 'Activate' }}
                                            </DropdownMenuItem>
                                            <DropdownMenuItem @click="impersonateUser(user)" v-if="user.id !== $page.props.auth.user.id">
                                                <UserCheck class="mr-2 h-4 w-4" />
                                                Impersonate
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div class="flex items-center justify-between px-2">
            <div class="flex-1 text-sm text-muted-foreground">Showing {{ users.from }} to {{ users.to }} of {{ users.total }} users</div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" size="sm" :disabled="!users.prev_page_url" @click="goToPage(users.current_page - 1)"> Previous </Button>
                <Button variant="outline" size="sm" :disabled="!users.next_page_url" @click="goToPage(users.current_page + 1)"> Next </Button>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, show, toggleActive, impersonate } from '@/routes/school/user-management/users';
import { store as storeInvitation } from '@/routes/school/user-management/user-invitations';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowUpDown, CheckCircle, Eye, Mail, MoreHorizontal, UserCheck, UserX, XCircle } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Role {
    id: number;
    name: string;
    description?: string;
}

interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    created_at: string;
    formatted_created_at: string;
    is_active: boolean;
    roles: Role[];
    roles_count: number;
}

interface PaginatedUsers {
    data: User[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Filters {
    search?: string;
    role?: string;
    verified?: string;
    status?: string;
    sort?: string;
    direction?: string;
}

interface Props {
    users: PaginatedUsers;
    roles: Role[];
    filters: Filters;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Users', href: '/user-management/users' },
];

const showInviteDialog = ref(false);

const inviteForm = useForm({
    email: '',
    name: '',
    message: '',
});

const sendInvitation = (): void => {
    inviteForm.post(storeInvitation.url(), {
        onSuccess: () => {
            showInviteDialog.value = false;
            inviteForm.reset();
        },
    });
};
const filters = reactive({
    search: props.filters?.search || '',
    role: props.filters?.role || 'all',
    verified: props.filters?.verified || 'all',
    status: props.filters?.status || 'all',
    sort: props.filters?.sort || 'created_at',
    direction: props.filters?.direction || 'desc',
});

const search = () => {
    setTimeout(() => {
        router.get(index.url(), filters, {
            preserveState: true,
            replace: true,
        });
    }, 300);
};

const filter = () => {
    router.get(index.url(), filters, {
        preserveState: true,
        replace: true,
    });
};

const sort = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'asc';
    }
    filter();
};

const goToPage = (page: number) => {
    router.get(
        index.url(),
        { ...filters, page },
        {
            preserveState: true,
        },
    );
};

const toggleActiveStatus = (user: User) => {
    const action = user.is_active ? 'deactivate' : 'activate';
    if (confirm(`Are you sure you want to ${action} ${user.name}?`)) {
        router.patch(toggleActive.url({ user: user.id }), {}, { preserveState: true });
    }
};

const impersonateUser = (user: User) => {
    if (confirm(`Are you sure you want to impersonate ${user.name}?`)) {
        router.post(impersonate.url({ user: user.id }));
    }
};
</script>


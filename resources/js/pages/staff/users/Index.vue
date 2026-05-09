<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import * as usersRoute from '@/routes/staff/staff/users';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { ExternalLink, Search, X, CheckCircle2, XCircle } from 'lucide-vue-next';

interface User {
    id: number;
    name: string;
    email: string;
    verified: boolean;
    schools_count: number;
    roles: string[];
    created_at: string;
}

interface PaginatedUsers {
    data: User[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    users: PaginatedUsers;
    roles: string[];
    filters: { search?: string; role?: string; verified?: string; sort?: string; direction?: string };
}>();

const ALL = 'all';

const filters = reactive({
    search:   props.filters.search   ?? '',
    role:     props.filters.role     || ALL,
    verified: props.filters.verified || ALL,
});

let searchTimer: ReturnType<typeof setTimeout>;

function applyFilters() {
    const params: Record<string, string> = {};
    if (filters.search) params.search = filters.search;
    if (filters.role !== ALL) params.role = filters.role;
    if (filters.verified !== ALL) params.verified = filters.verified;
    router.get(usersRoute.index.url(), params, { preserveState: true, replace: true });
}

function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 400);
}

function clearFilters() {
    filters.search   = '';
    filters.role     = ALL;
    filters.verified = ALL;
    router.get(usersRoute.index.url(), {}, { preserveState: false, replace: true });
}

function formatDate(iso: string) {
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

const hasFilters = () => filters.search !== '' || filters.role !== ALL || filters.verified !== ALL;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Users', href: '#' },
];
</script>

<template>
    <StaffLayout title="Platform Users" :breadcrumbs="breadcrumbs">
        <Head title="Platform Users" />

        <div class="space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Platform Users</h1>
                <p class="text-sm text-muted-foreground">All users registered on TutorsArk.</p>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-48">
                    <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="filters.search"
                        placeholder="Search by name or email..."
                        class="pl-9"
                        @input="onSearch"
                    />
                </div>

                <Select v-model="filters.role" @update:modelValue="applyFilters">
                    <SelectTrigger class="w-40">
                        <SelectValue placeholder="Role" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All Roles</SelectItem>
                        <SelectItem v-for="role in roles" :key="role" :value="role">
                            {{ role }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="filters.verified" @update:modelValue="applyFilters">
                    <SelectTrigger class="w-40">
                        <SelectValue placeholder="Verified" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All</SelectItem>
                        <SelectItem value="verified">Verified</SelectItem>
                        <SelectItem value="unverified">Unverified</SelectItem>
                    </SelectContent>
                </Select>

                <Button v-if="hasFilters()" variant="ghost" size="sm" @click="clearFilters">
                    <X class="mr-1 h-4 w-4" /> Clear
                </Button>
            </div>

            <!-- Table -->
            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>User</TableHead>
                                <TableHead>Roles</TableHead>
                                <TableHead>Schools</TableHead>
                                <TableHead>Verified</TableHead>
                                <TableHead>Joined</TableHead>
                                <TableHead class="w-16"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="user in users.data" :key="user.id">
                                <TableCell>
                                    <div>
                                        <p class="font-medium leading-none">{{ user.name }}</p>
                                        <p class="text-xs text-muted-foreground mt-0.5">{{ user.email }}</p>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="flex flex-wrap gap-1">
                                        <Badge
                                            v-for="role in user.roles"
                                            :key="role"
                                            variant="secondary"
                                            class="text-xs"
                                        >
                                            {{ role }}
                                        </Badge>
                                        <span v-if="!user.roles.length" class="text-sm text-muted-foreground">—</span>
                                    </div>
                                </TableCell>
                                <TableCell>{{ user.schools_count }}</TableCell>
                                <TableCell>
                                    <CheckCircle2 v-if="user.verified" class="h-4 w-4 text-emerald-500" />
                                    <XCircle v-else class="h-4 w-4 text-muted-foreground" />
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(user.created_at) }}</TableCell>
                                <TableCell>
                                    <Button as-child variant="ghost" size="icon" class="h-8 w-8">
                                        <Link :href="usersRoute.show.url({ user: user.id })">
                                            <ExternalLink class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="users.data.length === 0">
                                <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                                    No users found.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="users.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Page {{ users.current_page }} of {{ users.last_page }} — {{ users.total }} users</span>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!users.prev_page_url"
                        @click="users.prev_page_url && router.get(users.prev_page_url)"
                    >
                        Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!users.next_page_url"
                        @click="users.next_page_url && router.get(users.next_page_url)"
                    >
                        Next
                    </Button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>

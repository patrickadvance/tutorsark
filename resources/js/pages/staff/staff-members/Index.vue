<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import * as staffMembersRoute from '@/routes/staff/staff-members';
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
import {
    CheckCircle2,
    ExternalLink,
    Plus,
    Search,
    ShieldCheck,
    X,
} from 'lucide-vue-next';

interface StaffMember {
    id: number;
    name: string;
    email: string;
    verified: boolean;
    schools_count: number;
    roles: string[];
    created_at: string;
}

interface PaginatedMembers {
    data: StaffMember[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    members: PaginatedMembers;
    platformRoles: string[];
    filters: { search?: string; role?: string; sort?: string; direction?: string };
}>();

const ALL = 'all';

const filters = reactive({
    search: props.filters.search ?? '',
    role:   props.filters.role   || ALL,
});

let searchTimer: ReturnType<typeof setTimeout>;

function applyFilters() {
    const params: Record<string, string> = {};
    if (filters.search) params.search = filters.search;
    if (filters.role !== ALL) params.role = filters.role;
    router.get(staffMembersRoute.index.url(), params, { preserveState: true, replace: true });
}

function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 400);
}

function clearFilters() {
    filters.search = '';
    filters.role   = ALL;
    router.get(staffMembersRoute.index.url(), {}, { preserveState: false, replace: true });
}

function formatDate(iso: string) {
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

const hasFilters = () => filters.search !== '' || filters.role !== ALL;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Staff Members', href: '#' },
];
</script>

<template>
    <StaffLayout title="Staff Members" :breadcrumbs="breadcrumbs">
        <Head title="Staff Members" />

        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Staff Members</h1>
                    <p class="text-sm text-muted-foreground">Platform administrators and operators with system-level access.</p>
                </div>
                <Button as-child size="sm">
                    <Link :href="staffMembersRoute.create.url()">
                        <Plus class="mr-1.5 h-4 w-4" /> Invite Staff
                    </Link>
                </Button>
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
                    <SelectTrigger class="w-44">
                        <ShieldCheck class="mr-1.5 h-3.5 w-3.5 text-muted-foreground" />
                        <SelectValue placeholder="Role" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All Roles</SelectItem>
                        <SelectItem v-for="role in platformRoles" :key="role" :value="role">
                            {{ role }}
                        </SelectItem>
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
                                <TableHead>Member</TableHead>
                                <TableHead>Roles</TableHead>
                                <TableHead>Schools</TableHead>
                                <TableHead>Verified</TableHead>
                                <TableHead>Joined</TableHead>
                                <TableHead class="w-16"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="member in members.data" :key="member.id">
                                <TableCell>
                                    <div>
                                        <p class="font-medium leading-none">{{ member.name }}</p>
                                        <p class="text-xs text-muted-foreground mt-0.5">{{ member.email }}</p>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="flex flex-wrap gap-1">
                                        <Badge
                                            v-for="role in member.roles"
                                            :key="role"
                                            variant="secondary"
                                            class="text-xs"
                                        >
                                            {{ role }}
                                        </Badge>
                                        <span v-if="!member.roles.length" class="text-sm text-muted-foreground">—</span>
                                    </div>
                                </TableCell>
                                <TableCell>{{ member.schools_count }}</TableCell>
                                <TableCell>
                                    <CheckCircle2 v-if="member.verified" class="h-4 w-4 text-emerald-500" />
                                    <span v-else class="text-xs text-muted-foreground">—</span>
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(member.created_at) }}</TableCell>
                                <TableCell>
                                    <Button as-child variant="ghost" size="icon" class="h-8 w-8">
                                        <Link :href="staffMembersRoute.show.url({ staffMember: member.id })">
                                            <ExternalLink class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="members.data.length === 0">
                                <TableCell colspan="6" class="py-12 text-center text-muted-foreground">
                                    No staff members found.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="members.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Page {{ members.current_page }} of {{ members.last_page }} — {{ members.total }} members</span>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!members.prev_page_url"
                        @click="members.prev_page_url && router.visit(members.prev_page_url)"
                    >
                        Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!members.next_page_url"
                        @click="members.next_page_url && router.visit(members.next_page_url)"
                    >
                        Next
                    </Button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>

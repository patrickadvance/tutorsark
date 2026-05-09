<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import * as schoolsRoute from '@/routes/staff/staff/schools';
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
import { Building2, ExternalLink, Search, X, RotateCcw } from 'lucide-vue-next';

interface Subscription {
    status: string;
    status_label: string;
    status_variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
    plan: { id: number; name: string } | null;
    ends_at: string | null;
}

interface School {
    id: number;
    uuid: string;
    name: string;
    email: string | null;
    phone: string | null;
    address: string | null;
    logo: string | null;
    status: string;
    users_count: number;
    deleted_at: string | null;
    created_at: string;
    subscription: Subscription | null;
}

interface PaginatedSchools {
    data: School[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    schools: PaginatedSchools;
    filters: { search?: string; status?: string; plan_id?: string; sort?: string; direction?: string };
}>();

const ALL = 'all';

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status || ALL,
});

let searchTimer: ReturnType<typeof setTimeout>;

function applyFilters() {
    const params: Record<string, string> = {};
    if (filters.search) params.search = filters.search;
    if (filters.status !== ALL) params.status = filters.status;
    router.get(schoolsRoute.index.url(), params, { preserveState: true, replace: true });
}

function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 400);
}

function clearFilters() {
    filters.search = '';
    filters.status = ALL;
    router.get(schoolsRoute.index.url(), {}, { preserveState: false, replace: true });
}

function restoreSchool(school: School) {
    router.post(schoolsRoute.restore.url({ school: school.id }));
}

function formatDate(iso: string) {
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

const hasFilters = () => filters.search !== '' || filters.status !== ALL;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Schools', href: '#' },
];
</script>

<template>
    <StaffLayout title="Schools" :breadcrumbs="breadcrumbs">
        <Head title="Schools" />

        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Schools</h1>
                    <p class="text-sm text-muted-foreground">All schools registered on the platform.</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-48">
                    <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="filters.search"
                        placeholder="Search schools..."
                        class="pl-9"
                        @input="onSearch"
                    />
                </div>

                <Select v-model="filters.status" @update:modelValue="applyFilters">
                    <SelectTrigger class="w-36">
                        <SelectValue placeholder="Status" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All</SelectItem>
                        <SelectItem value="active">Active</SelectItem>
                        <SelectItem value="inactive">Inactive</SelectItem>
                        <SelectItem value="trashed">Deleted</SelectItem>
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
                                <TableHead>School</TableHead>
                                <TableHead>Contact</TableHead>
                                <TableHead>Users</TableHead>
                                <TableHead>Subscription</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Joined</TableHead>
                                <TableHead class="w-20"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="school in schools.data"
                                :key="school.id"
                                :class="{ 'opacity-60': school.deleted_at }"
                            >
                                <TableCell>
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-muted">
                                            <img v-if="school.logo" :src="school.logo" :alt="school.name" class="h-8 w-8 rounded object-cover" />
                                            <Building2 v-else class="h-4 w-4 text-muted-foreground" />
                                        </div>
                                        <div>
                                            <p class="font-medium leading-none">{{ school.name }}</p>
                                            <p v-if="school.address" class="text-xs text-muted-foreground mt-0.5 line-clamp-1">{{ school.address }}</p>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="text-sm">
                                        <p v-if="school.email" class="text-muted-foreground">{{ school.email }}</p>
                                        <p v-if="school.phone" class="text-muted-foreground">{{ school.phone }}</p>
                                        <span v-if="!school.email && !school.phone" class="text-muted-foreground">—</span>
                                    </div>
                                </TableCell>
                                <TableCell>{{ school.users_count }}</TableCell>
                                <TableCell>
                                    <div v-if="school.subscription" class="space-y-1">
                                        <Badge :variant="school.subscription.status_variant" class="text-xs">
                                            {{ school.subscription.status_label }}
                                        </Badge>
                                        <p v-if="school.subscription.plan" class="text-xs text-muted-foreground">
                                            {{ school.subscription.plan.name }}
                                        </p>
                                    </div>
                                    <span v-else class="text-muted-foreground text-sm">None</span>
                                </TableCell>
                                <TableCell>
                                    <Badge v-if="school.deleted_at" variant="destructive">Deleted</Badge>
                                    <Badge v-else-if="school.status === 'active'" variant="success">Active</Badge>
                                    <Badge v-else variant="secondary">{{ school.status }}</Badge>
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(school.created_at) }}</TableCell>
                                <TableCell>
                                    <div class="flex items-center gap-1">
                                        <Button
                                            v-if="school.deleted_at"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8"
                                            title="Restore"
                                            @click="restoreSchool(school)"
                                        >
                                            <RotateCcw class="h-4 w-4" />
                                        </Button>
                                        <Button v-else as-child variant="ghost" size="icon" class="h-8 w-8">
                                            <Link :href="schoolsRoute.show.url({ school: school.id })">
                                                <ExternalLink class="h-4 w-4" />
                                            </Link>
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="schools.data.length === 0">
                                <TableCell colspan="7" class="py-12 text-center text-muted-foreground">
                                    No schools found.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="schools.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Page {{ schools.current_page }} of {{ schools.last_page }} — {{ schools.total }} schools</span>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!schools.prev_page_url"
                        @click="schools.prev_page_url && router.get(schools.prev_page_url)"
                    >
                        Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!schools.next_page_url"
                        @click="schools.next_page_url && router.get(schools.next_page_url)"
                    >
                        Next
                    </Button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>

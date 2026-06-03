<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { ExternalLink, KeyRound, Search, X } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes/staff';
import * as platformRolesRoute from '@/routes/staff/platform-roles';

interface Role {
    value: string;
    label: string;
    description: string;
    grant_mode: 'direct' | 'appointment' | 'hybrid';
    permissions_count: number;
}

const props = defineProps<{
    roles: Role[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard.url() },
    { title: 'Platform Roles', href: platformRolesRoute.index.url() },
];

// ── Filters ───────────────────────────────────────────────────────────────

const search = ref('');

const filtered = computed(() =>
    props.roles.filter(
        role =>
            !search.value ||
            role.label.toLowerCase().includes(search.value.toLowerCase()) ||
            role.description.toLowerCase().includes(search.value.toLowerCase()),
    ),
);
</script>

<template>
    <StaffLayout title="Platform Roles" :breadcrumbs="breadcrumbs">
        <Head title="Platform Roles" />

        <div class="space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Platform Roles</h1>
                <p class="text-sm text-muted-foreground">
                    View and configure permissions for each platform staff role.
                </p>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-48">
                    <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="Search roles..."
                        class="pl-9"
                    />
                </div>
                <Button v-if="search" variant="ghost" size="sm" @click="search = ''">
                    <X class="mr-1 h-4 w-4" /> Clear
                </Button>
            </div>

            <!-- Table -->
            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Role</TableHead>
                                <TableHead class="hidden md:table-cell">Description</TableHead>
                                <TableHead class="hidden lg:table-cell">Grant Mode</TableHead>
                                <TableHead class="text-right">Permissions</TableHead>
                                <TableHead class="w-12"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="role in filtered" :key="role.value">
                                <TableCell>
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-primary/10">
                                            <KeyRound class="h-3.5 w-3.5 text-primary" />
                                        </div>
                                        <div>
                                            <p class="font-medium leading-none">{{ role.label }}</p>
                                            <p class="mt-0.5 font-mono text-[11px] text-muted-foreground">{{ role.value }}</p>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell class="hidden max-w-sm text-sm text-muted-foreground md:table-cell">
                                    {{ role.description }}
                                </TableCell>
                                <TableCell class="hidden lg:table-cell">
                                    <Badge :variant="role.grant_mode === 'appointment' ? 'secondary' : role.grant_mode === 'hybrid' ? 'outline' : 'default'" class="capitalize text-xs">
                                        {{ role.grant_mode }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-right">
                                    <Badge variant="secondary" class="text-xs">
                                        {{ role.permissions_count }}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <Button
                                        as-child
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                    >
                                        <Link :href="platformRolesRoute.show.url({ role: role.value })">
                                            <ExternalLink class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="filtered.length === 0">
                                <TableCell colspan="4" class="py-12 text-center text-muted-foreground">
                                    No roles found.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    </StaffLayout>
</template>


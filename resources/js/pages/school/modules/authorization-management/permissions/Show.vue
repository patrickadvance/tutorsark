<template>
    <SchoolLayout container :title="`Permission: ${permission.name}`" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- ── Page Header ──────────────────────────────────────────────── -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <KeyRound class="h-6 w-6" />
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <code class="rounded bg-muted px-2 py-0.5 font-mono text-base font-semibold">{{ permission.name }}</code>
                        <Badge v-if="permission.is_default" variant="secondary" class="text-xs">Default</Badge>
                        <Badge v-if="permission.is_platform" variant="outline" class="text-xs">Platform</Badge>
                    </div>
                    <p class="mt-1.5 text-sm text-muted-foreground">
                        {{ permission.description || 'No description provided.' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- ── Stats Row ────────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <Card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Roles Assigned</p>
                <p class="mt-1 text-3xl font-bold text-primary">{{ permission.roles.length }}</p>
            </Card>
            <Card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Created</p>
                <p class="mt-1 text-sm font-semibold leading-snug">
                    <DateTime :date="permission.created_at" format="detail" />
                </p>
            </Card>
            <Card class="col-span-2 p-4 sm:col-span-1">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Last Updated</p>
                <p class="mt-1 text-sm font-semibold leading-snug">
                    <DateTime :date="permission.updated_at" format="detail" />
                </p>
            </Card>
        </div>

        <!-- ── Assigned Roles ───────────────────────────────────────────── -->
        <Card>
            <CardHeader class="border-b pb-3">
                <div class="flex items-center justify-between">
                    <div>
                        <CardTitle>Assigned Roles</CardTitle>
                        <CardDescription>
                            {{ permission.roles.length === 0
                                ? 'No roles have this permission.'
                                : `${permission.roles.length} role${permission.roles.length !== 1 ? 's' : ''} carry this permission.` }}
                        </CardDescription>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted font-semibold text-sm">
                        {{ permission.roles.length }}
                    </div>
                </div>
            </CardHeader>
            <CardContent class="py-6">
                <!-- Empty state -->
                <div v-if="permission.roles.length === 0" class="flex flex-col items-center py-10 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                        <ShieldOff class="h-6 w-6 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-sm font-medium">No roles assigned</p>
                    <p class="mt-1 text-xs text-muted-foreground">Assign this permission to a role to see it here.</p>
                </div>

                <!-- Role chips -->
                <div v-else class="flex flex-wrap gap-2">
                    <Link
                        v-for="role in permission.roles"
                        :key="role.id"
                        :href="showRole.url({ role: role.id })"
                        class="group flex items-center gap-1.5 rounded-lg border bg-card px-3 py-1.5 text-sm transition-colors hover:border-primary/40 hover:bg-primary/5"
                    >
                        <Shield class="h-3.5 w-3.5 shrink-0 text-muted-foreground group-hover:text-primary" />
                        <span class="font-medium">{{ role.name }}</span>
                        <Badge v-if="role.is_system" variant="secondary" class="ml-0.5 px-1 py-0 text-[10px]">System</Badge>
                    </Link>
                </div>
            </CardContent>
        </Card>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { show as showRole } from '@/routes/school/authorization-management/roles';

import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import DateTime from '@/components/DateTime.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { KeyRound, Shield, ShieldOff } from 'lucide-vue-next';

interface Role {
    id: number;
    name: string;
    description: string | null;
    is_system?: boolean;
}

interface Permission {
    id: number;
    name: string;
    description: string | null;
    is_default: boolean;
    is_platform?: boolean;
    created_at: string;
    updated_at: string;
    roles: Role[];
}

interface Props {
    permission: Permission;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Permissions', href: '/authorization-management/permissions' },
    { title: props.permission.name, href: '#' },
]);
</script>

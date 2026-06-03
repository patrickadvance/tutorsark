<template>
    <SchoolLayout container :title="`Role: ${role.name}`" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- ── Page Header ──────────────────────────────────────────────── -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <Shield class="h-6 w-6" />
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight">{{ role.name }}</h1>
                        <Badge v-if="role.is_system" variant="secondary" class="text-xs">System</Badge>
                        <Badge v-if="role.grant_mode" :variant="role.grant_mode === 'appointment' ? 'secondary' : role.grant_mode === 'hybrid' ? 'outline' : 'default'" class="text-xs capitalize">
                            {{ role.grant_mode }}
                        </Badge>
                    </div>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        {{ role.description || 'No description provided' }}
                    </p>
                </div>
            </div>
            <div v-if="!role.is_system" class="flex shrink-0 gap-2">
                <Button size="sm" @click="editDialogOpen = true">
                    <Pencil class="mr-1.5 h-4 w-4" /> Edit Role
                </Button>
            </div>
        </div>

        <!-- ── Stats Row ────────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <Card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Total Permissions</p>
                <p class="mt-1 text-3xl font-bold text-primary">{{ role.permissions.length }}</p>
            </Card>
            <Card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Groups</p>
                <p class="mt-1 text-3xl font-bold">{{ groupCount }}</p>
            </Card>
            <Card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Grant Mode</p>
                <p class="mt-1 text-sm font-semibold capitalize leading-snug">{{ role.grant_mode ?? '—' }}</p>
            </Card>
            <Card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Created</p>
                <p class="mt-1 text-sm font-semibold leading-snug">
                    <DateTime :date="role.created_at" format="detail" />
                </p>
            </Card>
        </div>

        <!-- ── Permissions ──────────────────────────────────────────────── -->
        <Card>
            <CardHeader class="border-b flex flex-col gap-3 pb-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <CardTitle>Assigned Permissions</CardTitle>
                    <CardDescription>
                        {{ role.permissions.length }} permission{{ role.permissions.length !== 1 ? 's' : '' }} across
                        {{ groupCount }} group{{ groupCount !== 1 ? 's' : '' }}
                    </CardDescription>
                </div>
                <div class="flex items-center gap-2">
                    <template v-if="!editingPermissions">
                        <div class="relative w-full sm:max-w-xs">
                            <Search class="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input v-model="search" placeholder="Search permissions…" class="h-9 pl-8 text-sm" />
                        </div>
                        <Button size="sm" variant="outline" @click="startEditingPermissions">
                            <Pencil class="mr-1.5 h-4 w-4" /> Edit Permissions
                        </Button>
                    </template>
                    <template v-else>
                        <Button size="sm" variant="outline" :disabled="permissionsForm.processing" @click="cancelEditingPermissions">
                            Cancel
                        </Button>
                        <Button size="sm" :disabled="permissionsForm.processing" @click="savePermissions">
                            <Loader2 v-if="permissionsForm.processing" class="mr-1.5 h-4 w-4 animate-spin" />
                            Save Permissions
                        </Button>
                    </template>
                </div>
            </CardHeader>

            <!-- Edit mode: selector -->
            <CardContent v-if="editingPermissions" class="py-6">
                <ModuleItemsSelector
                    v-model="permissionsForm.permissions"
                    relationship="permissions"
                />
                <p v-if="permissionsForm.errors.permissions" class="mt-2 text-sm text-destructive">{{ permissionsForm.errors.permissions }}</p>
            </CardContent>

            <!-- View mode: chips -->
            <CardContent v-else class="max-h-[60vh] overflow-y-auto py-6">
                <!-- Empty: no permissions assigned -->
                <div v-if="role.permissions.length === 0" class="flex flex-col items-center py-12 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                        <ShieldOff class="h-6 w-6 text-muted-foreground" />
                    </div>
                    <p class="mt-3 text-sm font-medium">No permissions assigned</p>
                    <p class="mt-1 text-xs text-muted-foreground">Click "Edit Permissions" to add permissions.</p>
                    <Button size="sm" variant="outline" class="mt-4" @click="startEditingPermissions">
                        <Pencil class="mr-1.5 h-3.5 w-3.5" /> Add Permissions
                    </Button>
                </div>

                <!-- Empty: search returned nothing -->
                <div v-else-if="Object.keys(filteredGroups).length === 0" class="py-10 text-center text-sm text-muted-foreground">
                    No permissions match "<span class="font-medium">{{ search }}</span>".
                </div>

                <!-- Grouped permissions -->
                <div v-else class="space-y-6">
                    <div v-for="(perms, group) in filteredGroups" :key="group">
                        <!-- Group header -->
                        <div class="mb-2.5 flex items-center gap-2 border-b pb-1.5">
                            <span class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                {{ group }}
                            </span>
                            <span class="rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground">
                                {{ perms.length }}
                            </span>
                        </div>
                        <!-- Permission chips -->
                        <div class="flex flex-wrap gap-2">
                            <div
                                v-for="perm in perms"
                                :key="perm.id"
                                class="group flex items-center gap-1.5 rounded-lg border bg-card px-3 py-1.5 text-xs font-medium transition-colors hover:border-primary/40 hover:bg-primary/5"
                            >
                                <Check class="h-3.5 w-3.5 shrink-0 text-emerald-500" />
                                <span class="font-medium">{{ permLabel(perm.name) }}</span>
                                <TooltipProvider v-if="perm.description">
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Info class="ml-0.5 h-3 w-3 shrink-0 cursor-default text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100" />
                                        </TooltipTrigger>
                                        <TooltipContent>{{ perm.description }}</TooltipContent>
                                    </Tooltip>
                                </TooltipProvider>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Edit Role Dialog -->
        <RoleFormDialog v-model:open="editDialogOpen" :role="dialogRole" :grant-modes="grantModes" />

    </SchoolLayout>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { index, syncPermissions } from '@/routes/school/authorization-management/roles';

import ModuleItemsSelector from '@/components/ModuleItemsSelector.vue';
import RoleFormDialog from '@/components/roles/RoleFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import DateTime from '@/components/DateTime.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Check, Info, Loader2, Pencil, Search, Shield, ShieldOff } from 'lucide-vue-next';

interface Permission {
    id: number;
    name: string;
    description: string | null;
}

interface Role {
    id: number;
    name: string;
    description: string | null;
    is_system?: boolean;
    grant_mode?: 'direct' | 'appointment' | 'hybrid';
    created_at: string;
    updated_at: string;
    permissions: Permission[];
}

interface GrantModeOption {
    value: 'direct' | 'appointment' | 'hybrid';
    label: string;
    description: string;
}

const props = defineProps<{ role: Role; grantModes: GrantModeOption[] }>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Roles', href: index.url() },
    { title: props.role.name, href: '#' },
]);

// ── Edit Role dialog ─────────────────────────────────────────────────────────
const editDialogOpen = ref(false);
const dialogRole = computed(() => ({
    id: props.role.id,
    name: props.role.name,
    description: props.role.description,
    is_system: props.role.is_system ?? false,
    grant_mode: props.role.grant_mode ?? 'direct',
}));

// ── Permission editing ───────────────────────────────────────────────────────
const editingPermissions = ref(false);
const permissionsForm = useForm({
    permissions: props.role.permissions.map((p) => p.id),
});

const startEditingPermissions = () => {
    permissionsForm.permissions = props.role.permissions.map((p) => p.id);
    editingPermissions.value = true;
};

const cancelEditingPermissions = () => {
    permissionsForm.reset();
    permissionsForm.clearErrors();
    editingPermissions.value = false;
};

const savePermissions = () => {
    permissionsForm.put(syncPermissions.url({ role: props.role.id }), {
        onSuccess: () => {
            editingPermissions.value = false;
        },
    });
};

// ── Permission search ────────────────────────────────────────────────────────
const search = ref('');

// ── Grouping helpers ─────────────────────────────────────────────────────────
const CRUD_VERBS = ['force-delete', 'restore', 'manage', 'delete', 'update', 'create', 'edit', 'view'];

function permGroup(name: string): string {
    // "authorization-management.roles.create" → "Roles"
    if (name.includes('.')) {
        const parts = name.split('.');
        return formatLabel(parts.length >= 3 ? parts[parts.length - 2] : parts[0]);
    }
    // "create-roles" → "Roles"
    for (const verb of CRUD_VERBS) {
        if (name.startsWith(`${verb}-`) || name.startsWith(`${verb} `)) {
            return formatLabel(name.slice(verb.length + 1));
        }
    }
    return formatLabel(name);
}

function permLabel(name: string): string {
    if (name.includes('.')) {
        const parts = name.split('.');
        return formatLabel(parts[parts.length - 1]);
    }
    for (const verb of CRUD_VERBS) {
        if (name.startsWith(`${verb}-`) || name.startsWith(`${verb} `)) {
            return formatLabel(verb);
        }
    }
    return formatLabel(name);
}

function formatLabel(s: string): string {
    return s.replace(/[-_]/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()).trim();
}

// ── Computed groups ──────────────────────────────────────────────────────────
const groupedPermissions = computed(() => {
    const groups: Record<string, Permission[]> = {};
    for (const perm of props.role.permissions) {
        const group = permGroup(perm.name);
        (groups[group] ??= []).push(perm);
    }
    return Object.fromEntries(Object.entries(groups).sort(([a], [b]) => a.localeCompare(b)));
});

const filteredGroups = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return groupedPermissions.value;
    const result: Record<string, Permission[]> = {};
    for (const [group, perms] of Object.entries(groupedPermissions.value)) {
        const matched = perms.filter(
            (p) => p.name.toLowerCase().includes(q) || p.description?.toLowerCase().includes(q),
        );
        if (matched.length) result[group] = matched;
    }
    return result;
});

const groupCount = computed(() => Object.keys(groupedPermissions.value).length);
</script>

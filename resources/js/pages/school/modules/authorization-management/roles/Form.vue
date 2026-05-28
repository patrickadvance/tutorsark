<template>
    <SchoolLayout container :title="isEditing ? `Edit Role: ${role?.name}` : 'Create Role'" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- ── Page Header ──────────────────────────────────────────────── -->
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <ShieldCheck class="h-6 w-6" />
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ isEditing ? `Edit Role: ${role?.name}` : 'Create Role' }}
                    </h1>
                    <Badge v-if="isSystem" variant="secondary" class="text-xs">System</Badge>
                </div>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    {{ isEditing ? 'Update role details and assigned permissions.' : 'Define a new role and assign permissions to it.' }}
                </p>
            </div>
        </div>

        <!-- ── System Role Alert ────────────────────────────────────────── -->
        <Alert v-if="isSystem" variant="default" class="border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
            <AlertCircle class="h-4 w-4 text-amber-600! dark:text-amber-400!" />
            <AlertDescription>
                This is a <strong>system role</strong>. Its name and description are managed by the platform and cannot be changed. You can still modify assigned permissions.
            </AlertDescription>
        </Alert>

        <form @submit.prevent="handleSubmit" class="space-y-6">
            <!-- ── Role Details ──────────────────────────────────────────── -->
            <Card>
                <CardHeader>
                    <CardTitle>Role Details</CardTitle>
                    <CardDescription>Basic information about this role.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="space-y-1.5">
                        <Label for="name">Role Name</Label>
                        <Input
                            id="name"
                            v-model="localForm.name"
                            type="text"
                            placeholder="e.g. Department Head"
                            :readonly="isSystem"
                            :disabled="isSystem"
                            :class="{ 'border-destructive': localForm.errors.name }"
                        />
                        <p v-if="localForm.errors.name" class="text-sm text-destructive">{{ localForm.errors.name }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="description">Description <span class="text-muted-foreground font-normal">(optional)</span></Label>
                        <Textarea
                            id="description"
                            v-model="localForm.description"
                            placeholder="Briefly describe what this role is for…"
                            rows="3"
                            :readonly="isSystem"
                            :disabled="isSystem"
                            :class="{ 'border-destructive': localForm.errors.description }"
                        />
                        <p v-if="localForm.errors.description" class="text-sm text-destructive">{{ localForm.errors.description }}</p>
                    </div>
                </CardContent>
            </Card>

            <!-- ── Permissions ──────────────────────────────────────────── -->
            <Card>
                <CardHeader>
                    <CardTitle>Permissions</CardTitle>
                    <CardDescription>Choose which permissions this role grants. Browse by module and use search to find specific permissions quickly.</CardDescription>
                </CardHeader>
                <CardContent>
                    <ModuleItemsSelector
                        v-model="localForm.permissions"
                        relationship="permissions"
                        :school="props.school"
                    />
                    <p v-if="localForm.errors.permissions" class="mt-2 text-sm text-destructive">{{ localForm.errors.permissions }}</p>
                </CardContent>
            </Card>

            <!-- ── Form Actions ─────────────────────────────────────────── -->
            <div class="flex items-center justify-end gap-3">
                <Link :href="index.url()">
                    <Button type="button" variant="outline">Cancel</Button>
                </Link>
                <Button type="submit" :disabled="localForm.processing" class="min-w-[130px]">
                    <Loader2 v-if="localForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ isEditing ? 'Update Role' : 'Create Role' }}
                </Button>
            </div>
        </form>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { index, store, update } from '@/routes/school/authorization-management/roles';

import ModuleItemsSelector from '@/components/ModuleItemsSelector.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { AlertCircle, Loader2, ShieldCheck } from 'lucide-vue-next';

interface Permission {
    id: number;
    name: string;
    description: string | null;
}

interface Role {
    id: number;
    name: string;
    description: string | null;
    is_system: boolean;
    permissions: Permission[];
}

interface Props {
    role?: Role;
    school?: any;
}

const props = defineProps<Props>();

const isEditing = computed(() => !!props.role);
const isSystem = computed(() => !!props.role?.is_system);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Roles', href: '/authorization-management/roles' },
    { title: props.role ? `Edit: ${props.role.name}` : 'Create Role', href: '#' },
]);

const localForm = useForm({
    name: props.role?.name || '',
    description: props.role?.description || '',
    permissions: props.role?.permissions.map((p) => p.id) || ([] as number[])
});

// Watch for role changes (useful if component is reused)
watch(
    () => props.role,
    (newRole) => {
        if (newRole) {
            localForm.name = newRole.name;
            localForm.description = newRole.description || '';
            localForm.permissions = newRole.permissions.map((p) => p.id);
        } else {
            localForm.reset();
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    if (isEditing.value && props.role) {
        localForm.put(update.url({ role: props.role.id }));
    } else {
        localForm.post(store.url());
    }
};
</script>

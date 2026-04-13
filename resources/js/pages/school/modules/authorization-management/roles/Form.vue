<template>
    <SchoolLayout container :title="isEditing ? `Edit Role: ${role?.name}` : 'Create Role'" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                        {{ isEditing ? 'Edit Role' : 'Create Role' }}
                    </h2>
                    <Badge v-if="isSystem" variant="secondary">System Role</Badge>
                </div>
                <p class="text-muted-foreground">
                    {{ isEditing ? 'Update the role details and permissions' : 'Fill in the role details and select permissions' }}
                </p>
            </div>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Role Information</CardTitle>
                <CardDescription>
                    {{ isEditing ? 'Update the role details and permissions' : 'Fill in the role details and select permissions' }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form @submit.prevent="handleSubmit" class="space-y-6">
                    <div class="space-y-2">
                        <Label for="name">Role Name</Label>
                        <Input
                            id="name"
                            v-model="localForm.name"
                            type="text"
                            placeholder="Enter role name"
                            :readonly="isSystem"
                            :disabled="isSystem"
                            :class="{ 'border-red-500': localForm.errors.name }"
                        />
                        <p v-if="isSystem" class="text-muted-foreground text-xs">System role names cannot be changed.</p>
                        <div v-if="localForm.errors.name" class="text-sm text-red-500">
                            {{ localForm.errors.name }}
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="localForm.description"
                            placeholder="Enter role description (optional)"
                            :readonly="isSystem"
                            :disabled="isSystem"
                            :class="{ 'border-red-500': localForm.errors.description }"
                        />
                        <p v-if="isSystem" class="text-muted-foreground text-xs">System role descriptions cannot be changed.</p>
                        <div v-if="localForm.errors.description" class="text-sm text-red-500">
                            {{ localForm.errors.description }}
                        </div>
                    </div>

                    <ModuleItemsSelector
                        v-model="localForm.permissions"
                        relationship="permissions"
                        title="Permissions"
                        description="Select permissions to assign to this role"
                        :class="{ 'border-red-500': localForm.errors.permissions }"
                        :school="props.school"
                    />

                    <div v-if="localForm.errors.permissions" class="text-sm text-red-500">
                        {{ localForm.errors.permissions }}
                    </div>

                    <div class="flex items-center justify-end space-x-4">
                        <Link :href="index.url()">
                            <Button type="button" variant="outline">Cancel</Button>
                        </Link>
                        <Button type="submit" :disabled="localForm.processing">
                            <span v-if="localForm.processing" class="mr-2">
                                <span class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></span>
                            </span>
                            {{ isEditing ? 'Update Role' : 'Create Role' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { index, store, update } from '@/routes/school/authorization-management/roles';

import ModuleItemsSelector from '@/components/ModuleItemsSelector.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';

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

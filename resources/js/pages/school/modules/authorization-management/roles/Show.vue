<template>
    <SchoolLayout container :title="`Role: ${role.name}`" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Role Details</h2>
                <p class="text-muted-foreground">View role information and assigned permissions</p>
            </div>
            <div class="flex space-x-2">
                <Link :href="edit.url({ role: role.id })">
                    <Button>
                        <Edit class="mr-2 h-4 w-4" />
                        Edit Role
                    </Button>
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Role Information -->
            <div class="lg:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Role Information</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Role Name</Label>
                            <div class="mt-1">
                                <Badge variant="outline" class="px-3 py-1 text-base">
                                    {{ role.name }}
                                </Badge>
                            </div>
                        </div>

                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Description</Label>
                            <p class="mt-1 text-sm">
                                {{ role.description || 'No description provided' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Created</Label>
                                <p class="mt-1 text-sm">
                                    <DateTime :date="role.created_at" format="detail" />
                                </p>
                            </div>
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Last Updated</Label>
                                <p class="mt-1 text-sm">
                                    <DateTime :date="role.updated_at" format="detail" />
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Role Statistics -->
            <div>
                <Card>
                    <CardHeader>
                        <CardTitle>Statistics</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-4">
                            <div class="text-center">
                                <div class="text-3xl font-bold text-primary">
                                    {{ role.permissions.length }}
                                </div>
                                <div class="text-sm text-muted-foreground">Permissions Assigned</div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Permissions -->
        <Card>
            <CardHeader>
                <CardTitle>Assigned Permissions</CardTitle>
                <CardDescription> Permissions granted to this role </CardDescription>
            </CardHeader>
            <CardContent>
                <div v-if="role.permissions.length === 0" class="py-8 text-center text-muted-foreground">No permissions assigned to this role</div>
                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div v-for="permission in role.permissions" :key="permission.id" class="rounded-lg border p-4 transition-colors hover:bg-gray-50">
                        <div class="flex items-start space-x-3">
                            <div class="shrink-0">
                                <div class="mt-2 h-2 w-2 rounded-full bg-green-500"></div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm font-medium">
                                    {{ permission.name }}
                                </h4>
                                <p v-if="permission.description" class="mt-1 text-xs text-muted-foreground">
                                    {{ permission.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { index, edit } from '@/routes/school/authorization-management/roles';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import DateTime from '@/components/DateTime.vue';
import { Label } from '@/components/ui/label';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Edit } from 'lucide-vue-next';

interface Permission {
    id: number;
    name: string;
    description: string | null;
}

interface Role {
    id: number;
    name: string;
    description: string | null;
    created_at: string;
    updated_at: string;
    permissions: Permission[];
}

interface Props {
    role: Role;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Roles', href: '/authorization-management/roles' },
    { title: props.role.name, href: '#' },
]);
</script>

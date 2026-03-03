<template>
    <SchoolLayout container :title="`Permission: ${permission.name}`" class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">Permission Details</h2>
                <p class="text-muted-foreground">View permission information and assigned roles</p>
            </div>
            <div class="flex space-x-2">
                <Link :href="index.url()">
                    <Button variant="outline">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back to Permissions
                    </Button>
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Permission Information -->
            <div class="lg:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Permission Information</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Permission Name</Label>
                            <div class="mt-1">
                                <Badge variant="outline" class="px-3 py-1 text-base">
                                    {{ permission.name }}
                                </Badge>
                            </div>
                        </div>

                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Description</Label>
                            <p class="mt-1 text-sm">
                                {{ permission.description || 'No description provided' }}
                            </p>
                        </div>

                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Default Permission</Label>
                            <div class="mt-1">
                                <Badge v-if="permission.is_default" variant="default"> Yes </Badge>
                                <Badge v-else variant="secondary"> No </Badge>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Created</Label>
                                <p class="mt-1 text-sm">
                                    <DateTime :date="permission.created_at" format="detail" />
                                </p>
                            </div>
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Last Updated</Label>
                                <p class="mt-1 text-sm">
                                    <DateTime :date="permission.updated_at" format="detail" />
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Permission Statistics -->
            <div>
                <Card>
                    <CardHeader>
                        <CardTitle>Statistics</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-4">
                            <div class="text-center">
                                <div class="text-3xl font-bold text-primary">
                                    {{ permission.roles.length }}
                                </div>
                                <div class="text-sm text-muted-foreground">Roles Assigned</div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Assigned Roles -->
        <Card>
            <CardHeader>
                <CardTitle>Assigned Roles</CardTitle>
                <CardDescription> Roles that have this permission </CardDescription>
            </CardHeader>
            <CardContent>
                <div v-if="permission.roles.length === 0" class="py-8 text-center text-muted-foreground">No roles have this permission assigned</div>
                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div v-for="role in permission.roles" :key="role.id" class="rounded-lg border p-4 transition-colors hover:bg-gray-50">
                        <div class="flex items-start space-x-3">
                            <div class="shrink-0">
                                <div class="mt-2 h-2 w-2 rounded-full bg-blue-500"></div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm font-medium">
                                    {{ role.name }}
                                </h4>
                                <p v-if="role.description" class="mt-1 text-xs text-muted-foreground">
                                    {{ role.description }}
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
import { index } from '@/routes/school/authorization-management/permissions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import DateTime from '@/components/DateTime.vue';
import { Label } from '@/components/ui/label';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { ArrowLeft } from 'lucide-vue-next';

interface Role {
    id: number;
    name: string;
    description: string | null;
}

interface Permission {
    id: number;
    name: string;
    description: string | null;
    is_default: boolean;
    created_at: string;
    updated_at: string;
    roles: Role[];
}

interface Props {
    permission: Permission;
}

defineProps<Props>();
</script>

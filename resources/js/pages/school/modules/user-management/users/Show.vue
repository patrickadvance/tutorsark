<template>
    <SchoolLayout container :title="`User: ${user.name}`" class="space-y-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">User Details</h2>
                <p class="text-sm text-muted-foreground sm:text-base">View user information and activity</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <Link :href="edit.url({ user: user.id })" class="w-full sm:w-auto">
                    <Button class="w-full sm:w-auto">
                        <Edit class="mr-2 h-4 w-4" />
                        Edit User
                    </Button>
                </Link>
                <Link :href="index.url()" class="w-full sm:w-auto">
                    <Button variant="outline" class="w-full sm:w-auto">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back to Users
                    </Button>
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-3">
            <!-- User Information -->
            <div class="space-y-4 sm:space-y-6 lg:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>User Information</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 sm:space-y-6">
                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="h-12 w-12 shrink-0 sm:h-16 sm:w-16">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-300 sm:h-16 sm:w-16">
                                    <span class="text-lg font-medium text-gray-700 sm:text-xl">
                                        {{ user.name.charAt(0).toUpperCase() }}
                                    </span>
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-base font-semibold sm:text-lg">{{ user.name }}</h3>
                                <p class="truncate text-sm text-muted-foreground sm:text-base">{{ user.email }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Name</Label>
                                <p class="mt-1">{{ user.name }}</p>
                            </div>
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Email</Label>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <span class="break-all text-sm sm:text-base">{{ user.email }}</span>
                                    <Badge v-if="user.email_verified_at" variant="secondary" class="text-xs">
                                        <CheckCircle class="mr-1 h-3 w-3" />
                                        Verified
                                    </Badge>
                                    <Badge v-else variant="outline" class="text-xs">
                                        <XCircle class="mr-1 h-3 w-3" />
                                        Unverified
                                    </Badge>
                                </div>
                            </div>
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Email Verified</Label>
                                <p class="mt-1 text-sm sm:text-base">
                                    {{ user.email_verified_at ? formatDate(user.email_verified_at) : 'Not verified' }}
                                </p>
                            </div>
                            <div>
                                <Label class="text-sm font-medium text-muted-foreground">Member Since</Label>
                                <p class="mt-1 text-sm sm:text-base">{{ formatDate(user.created_at) }}</p>
                            </div>
                        </div>

                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Status</Label>
                            <div class="mt-1">
                                <Badge :variant="user.email_verified_at ? 'default' : 'secondary'" class="text-xs">
                                    {{ user.email_verified_at ? 'Active' : 'Inactive' }}
                                </Badge>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Profile Information -->
                <ProfileCard :profile="user.profile" :user-id="user.id" />
            </div>

            <!-- Roles & Permissions -->
            <div class="space-y-4 sm:space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Roles & Permissions</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Assigned Roles</Label>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <Badge v-for="role in user.roles" :key="role.id" variant="outline" class="text-xs sm:text-sm">
                                    {{ role.name }}
                                </Badge>
                                <p v-if="user.roles.length === 0" class="w-full text-sm text-muted-foreground">No roles assigned</p>
                            </div>
                        </div>

                        <div>
                            <Label class="text-sm font-medium text-muted-foreground">Direct Permissions</Label>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <Badge v-for="permission in user.permissions" :key="permission.id" variant="secondary" class="text-xs">
                                    {{ permission.name }}
                                </Badge>
                                <p v-if="user.permissions.length === 0" class="w-full text-sm text-muted-foreground">No direct permissions</p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Schools (if applicable) -->
                <Card v-if="user.schools && user.schools.length > 0">
                    <CardHeader>
                        <CardTitle>Schools</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="flex flex-wrap gap-2">
                            <Badge v-for="school in user.schools" :key="school.id" variant="outline" class="text-xs sm:text-sm">
                                {{ school.name }}
                            </Badge>
                        </div>
                    </CardContent>
                </Card>

                 <!-- Action Buttons -->
                <div class="flex flex-col gap-2 sm:gap-3">
                    
                    <Button v-if="user.id !== $page.props.auth.user.id" variant="outline" @click="impersonateUser" :disabled="processing" class="w-full justify-start">
                        <UserCheck class="mr-2 h-4 w-4" />
                        Impersonate
                    </Button>
                    <Button v-if="user.id !== $page.props.auth.user.id" variant="destructive" @click="deleteUser" :disabled="processing" class="w-full justify-start">
                        <Trash2 class="mr-2 h-4 w-4" />
                        Delete User
                    </Button>
                </div>
            </div>
        </div>

       
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, edit, impersonate, destroy } from '@/routes/school/user-management/users';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import ProfileCard from '@/components/school/ProfileCard.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Edit, Trash2, UserCheck, XCircle } from 'lucide-vue-next';
import { ref } from 'vue';

interface Role {
    id: number;
    name: string;
    description?: string;
}

interface Permission {
    id: number;
    name: string;
    description?: string;
}

interface School {
    id: number;
    name: string;
}

interface Profile {
    id?: number;
    bio?: string;
    phone?: string;
    address?: string;
    city?: string;
    state?: string;
    country?: string;
    postal_code?: string;
    date_of_birth?: string;
    avatar?: string;
}

interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    created_at: string;
    roles: Role[];
    permissions: Permission[];
    schools?: School[];
    profile?: Profile;
}

interface Props {
    user: User;
}

const props = defineProps<Props>();

const processing = ref(false);

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const impersonateUser = () => {
    if (confirm(`Are you sure you want to impersonate ${props.user.name}?`)) {
        processing.value = true;
        router.post(
            impersonate.url({ user: props.user.id }),
            {},
            {
                onFinish: () => {
                    processing.value = false;
                },
            },
        );
    }
};

const deleteUser = () => {
    if (confirm(`Are you sure you want to delete ${props.user.name}? This action cannot be undone.`)) {
        processing.value = true;
        router.delete(destroy.url({ user: props.user.id }), {
            onFinish: () => {
                processing.value = false;
            },
        });
    }
};
</script>

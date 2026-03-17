<template>
    <SchoolLayout container class="space-y-4" title="Edit User" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Edit User</h2>
                <p class="text-muted-foreground">Update user account information</p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- User Information Card -->
            <Card class="max-w-4xl">
                <CardHeader>
                    <CardTitle>User Information</CardTitle>
                    <CardDescription> Basic user account details </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <!-- Name Field -->
                        <div class="space-y-2">
                            <Label for="name"> Name <span class="text-destructive">*</span> </Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                type="text"
                                placeholder="Enter user name"
                                :class="{ 'border-destructive': form.errors.name }"
                                required
                            />
                            <p v-if="form.errors.name" class="text-sm text-destructive">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Email Field -->
                        <div class="space-y-2">
                            <Label for="email"> Email <span class="text-destructive">*</span> </Label>
                            <Input
                                id="email"
                                v-model="form.email"
                                type="email"
                                placeholder="Enter email address"
                                :class="{ 'border-destructive': form.errors.email }"
                                required
                            />
                            <p v-if="form.errors.email" class="text-sm text-destructive">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Password Field -->
                        <div class="space-y-2">
                            <Label for="password">
                                Password
                                <span class="text-sm text-muted-foreground">(leave blank to keep current)</span>
                            </Label>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                placeholder="New password"
                                :class="{ 'border-destructive': form.errors.password }"
                            />
                            <p v-if="form.errors.password" class="text-sm text-destructive">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <!-- Password Confirmation -->
                        <div class="space-y-2">
                            <Label for="password_confirmation">Confirm New Password</Label>
                            <Input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                placeholder="Confirm new password"
                                :class="{ 'border-destructive': form.errors.password_confirmation }"
                            />
                            <p v-if="form.errors.password_confirmation" class="text-sm text-destructive">
                                {{ form.errors.password_confirmation }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Submit Actions Card -->
            <Card>
                <CardContent class="pt-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-sm text-muted-foreground">
                            <span v-if="user">Last updated: {{ new Date(user.updated_at || '').toLocaleDateString() }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-2 order-first sm:order-last">
                            <Link :href="index.url()">
                                <Button variant="outline" type="button" :disabled="form.processing"> Cancel </Button>
                            </Link>
                            <Button type="submit" :disabled="form.processing">
                                <span v-if="form.processing" class="mr-2">
                                    <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                                </span>
                                Update User
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, update } from '@/routes/school/user-management/users';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';

interface User {
    id: number;
    name: string;
    email: string;
    updated_at?: string;
}

interface Props {
    user: User;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Users', href: '/user-management/users' },
    { title: 'Edit User', href: '#' },
];

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: ''
});

const submit = (): void => {
    form.put(update.url({ user: props.user.id }));
};
</script>

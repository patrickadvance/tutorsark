<template>
    <SchoolLayout container :title="`User: ${user.name}`" class="space-y-6" :breadcrumbs="breadcrumbs">

        <!-- Page heading -->
        <div>
            <h2 class="text-2xl font-bold tracking-tight">User Details</h2>
            <p class="text-sm text-muted-foreground">View account information and manage access</p>
        </div>

        <!-- Profile banner -->
        <div class="relative overflow-hidden rounded-xl border bg-linear-to-br from-card via-card to-muted/40 shadow-sm">
            <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
            </div>
            <div class="relative px-6 py-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <!-- Avatar -->
                        <div class="relative shrink-0">
                            <img
                                v-if="user.profile?.avatar"
                                :src="user.profile.avatar"
                                class="h-16 w-16 rounded-full object-cover ring-2 ring-muted"
                                :alt="user.name"
                            />
                            <div
                                v-else
                                class="flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 text-2xl font-bold text-primary ring-2 ring-muted"
                            >
                                {{ user.name.charAt(0).toUpperCase() }}
                            </div>
                            <span
                                :class="[
                                    'absolute bottom-0.5 right-0.5 h-3.5 w-3.5 rounded-full ring-2 ring-background',
                                    user.is_active ? 'bg-green-500' : 'bg-gray-400',
                                ]"
                            />
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-semibold leading-tight">{{ user.name }}</h3>
                                <Badge :variant="user.is_active ? 'success' : 'secondary'" class="text-xs">
                                    {{ user.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </div>
                            <p class="text-sm text-muted-foreground font-semibold">{{ user.email }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground font-medium">
                                Member since {{ formatDate(user.created_at) }}
                            </p>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div v-if="user.id !== $page.props.auth.user.id" class="flex flex-wrap gap-2">
                        <Button
                            :variant="user.is_active ? 'outline' : 'default'"
                            size="sm"
                            @click="toggleActiveStatus"
                            :disabled="processing"
                        >
                            <component :is="user.is_active ? UserX : UserCheck" class="mr-2 h-4 w-4" />
                            {{ user.is_active ? 'Deactivate for School' : 'Activate for School' }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left: Account details + Profile -->
            <div class="space-y-6 lg:col-span-2">

                <!-- Account Details -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <UserIcon class="h-4 w-4 text-muted-foreground" />
                            Account Details
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                            <div class="space-y-0.5">
                                <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Full Name</dt>
                                <dd class="font-medium">{{ user.name }}</dd>
                            </div>
                            <div class="space-y-0.5">
                                <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Email Address</dt>
                                <dd class="flex flex-wrap items-center gap-2">
                                    <span class="break-all text-sm">{{ user.email }}</span>
                                    <Badge v-if="user.email_verified_at" variant="secondary" class="text-xs">
                                        <CheckCircle2 class="mr-1 h-3 w-3 text-green-500" /> Verified
                                    </Badge>
                                    <Badge v-else variant="outline" class="text-xs">
                                        <XCircle class="mr-1 h-3 w-3 text-destructive" /> Unverified
                                    </Badge>
                                </dd>
                            </div>
                            <div class="space-y-0.5">
                                <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Email Verified At</dt>
                                <dd class="text-sm">{{ user.email_verified_at ? formatDate(user.email_verified_at, true) : '—' }}</dd>
                            </div>
                            <div class="space-y-0.5">
                                <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Account Created</dt>
                                <dd class="text-sm">{{ formatDate(user.created_at, true) }}</dd>
                            </div>
                            <div class="space-y-0.5">
                                <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Two-Factor Auth</dt>
                                <dd>
                                    <Badge v-if="user.two_factor_enabled" variant="success" class="text-xs">
                                        <ShieldCheck class="mr-1 h-3 w-3" /> Enabled
                                    </Badge>
                                    <Badge v-else variant="outline" class="text-xs">
                                        <Shield class="mr-1 h-3 w-3" /> Not enabled
                                    </Badge>
                                </dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <!-- Profile Details -->
                <ProfileCard :profile="user.profile ?? null" :user-id="user.id" readonly />
            </div>

            <!-- Right: Roles, Permissions, Schools -->
            <div class="space-y-6">

                <!-- Roles & Permissions -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <ShieldCheck class="h-4 w-4 text-muted-foreground" />
                            Roles
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="flex flex-wrap gap-2">
                            <Badge v-for="role in user.roles" :key="role.id" variant="outline">
                                <Shield class="mr-1 h-3 w-3" />{{ role.name }}
                            </Badge>
                            <p v-if="!user.roles.length" class="text-sm text-muted-foreground">No roles assigned</p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Schools -->
                <Card v-if="user.schools && user.schools.length > 0">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Building2 class="h-4 w-4 text-muted-foreground" />
                            Schools
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-for="(school, i) in user.schools" :key="school.id"
                            :class="['flex items-center gap-3 px-6 py-3', i < user.schools.length - 1 ? 'border-b' : '']"
                        >
                            <Building2 class="h-4 w-4 shrink-0 text-muted-foreground" />
                            <span class="text-sm font-medium">{{ school.name }}</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Departments -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <LayoutGrid class="h-4 w-4 text-muted-foreground" />
                            Departments
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-if="user.departments && user.departments.length > 0">
                            <div v-for="(dept, i) in user.departments" :key="dept.id"
                                :class="['flex items-center gap-3 px-6 py-3', i < user.departments.length - 1 ? 'border-b' : '']"
                            >
                                <LayoutGrid class="h-4 w-4 shrink-0 text-muted-foreground" />
                                <span class="text-sm font-medium">{{ dept.name }}</span>
                            </div>
                        </div>
                        <p v-else class="px-6 py-4 text-sm text-muted-foreground">Not assigned to any department</p>
                    </CardContent>
                </Card>

                <!-- Quick Actions -->
                <Card v-if="user.id !== $page.props.auth.user.id">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Zap class="h-4 w-4 text-muted-foreground" />
                            Quick Actions
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-2 p-3">
                        <Button
                            variant="outline"
                            size="sm"
                            class="w-full justify-start"
                            :disabled="processing"
                            @click="sendPasswordReset"
                        >
                            <KeyRound class="mr-2 h-4 w-4" /> Send Password Reset
                        </Button>
                        <Button
                            v-if="!user.email_verified_at"
                            variant="outline"
                            size="sm"
                            class="w-full justify-start"
                            :disabled="processing"
                            @click="resendVerification"
                        >
                            <MailCheck class="mr-2 h-4 w-4" /> Resend Verification Email
                        </Button>
                    </CardContent>
                </Card>

            </div>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { toggleActive } from '@/routes/school/user-management/users';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { router } from '@inertiajs/vue3';
import ProfileCard from '@/components/school/ProfileCard.vue';
import { Building2, CheckCircle2, KeyRound, LayoutGrid, MailCheck, Shield, ShieldCheck, UserCheck, UserIcon, UserX, XCircle, Zap } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Role {
    id: number;
    name: string;
    description?: string;
}

interface Department {
    id: number;
    name: string;
}

interface School {
    id: number;
    name: string;
}

interface Profile {
    id?: number;
    first_name?: string;
    last_name?: string;
    other_names?: string;
    bio?: string;
    phone?: string;
    gender?: string;
    religion?: string;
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
    is_active: boolean;
    two_factor_enabled: boolean;
    roles: Role[];
    schools?: School[];
    departments?: Department[];
    profile?: Profile;
}

interface Props {
    user: User;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Users', href: '/user-management/users' },
    { title: props.user.name, href: '#' },
]);

const processing = ref(false);

const formatDate = (date: string, includeTime = false) => {
    const options: Intl.DateTimeFormatOptions = includeTime
        ? { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }
        : { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(date).toLocaleDateString('en-US', options);
};

const toggleActiveStatus = () => {
    const action = props.user.is_active ? 'deactivate' : 'activate';
    if (confirm(`Are you sure you want to ${action} ${props.user.name} for this school?`)) {
        processing.value = true;
        router.patch(
            toggleActive.url({ user: props.user.id }),
            {},
            { onFinish: () => { processing.value = false; } },
        );
    }
};

const sendPasswordReset = () => {
    if (confirm(`Send a password reset link to ${props.user.email}?`)) {
        processing.value = true;
        router.post(
            `/user-management/users/${props.user.id}/send-password-reset`,
            {},
            { onFinish: () => { processing.value = false; } },
        );
    }
};

const resendVerification = () => {
    if (confirm(`Resend the verification email to ${props.user.email}?`)) {
        processing.value = true;
        router.post(
            `/user-management/users/${props.user.id}/resend-verification`,
            {},
            { onFinish: () => { processing.value = false; } },
        );
    }
};


</script>

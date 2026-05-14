<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import * as staffMembersRoute from '@/routes/staff/staff-members';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { ArrowLeft, UserPlus } from 'lucide-vue-next';

interface RoleOption {
    id: number;
    name: string;
}

interface RoleInfo {
    value: string;
    label: string;
    description: string;
}

interface MemberStub {
    id: number;
    name: string;
    email: string;
    roles: string[];
}

const props = defineProps<{
    member: MemberStub | null;
    platformRoles: RoleOption[];
    availableRoles: RoleInfo[];
}>();

const isEdit = props.member !== null;

const form = useForm({
    name:     props.member?.name     ?? '',
    email:    props.member?.email    ?? '',
    password: '',
    roles:    props.member?.roles    ?? [] as string[],
});

function toggleRole(name: string) {
    const idx = form.roles.indexOf(name);
    if (idx === -1) {
        form.roles.push(name);
    } else {
        form.roles.splice(idx, 1);
    }
}

function submit() {
    if (isEdit && props.member) {
        form.patch(staffMembersRoute.update.url({ staffMember: props.member.id }));
    } else {
        form.post(staffMembersRoute.store.url());
    }
}

function getRoleInfo(name: string): RoleInfo | undefined {
    return props.availableRoles.find(r => r.value === name);
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Staff Members', href: staffMembersRoute.index.url() },
    { title: isEdit ? 'Edit' : 'Invite Staff', href: '#' },
];
</script>

<template>
    <StaffLayout :title="isEdit ? 'Edit Staff Member' : 'Invite Staff Member'" :breadcrumbs="breadcrumbs">
        <Head :title="isEdit ? 'Edit Staff Member' : 'Invite Staff Member'" />

        <div class="mx-auto max-w-2xl space-y-6">
            <!-- Header -->
            <div class="flex items-center gap-3">
                <Button as-child variant="ghost" size="icon" class="h-8 w-8 shrink-0">
                    <Link :href="staffMembersRoute.index.url()">
                        <ArrowLeft class="h-4 w-4" />
                    </Link>
                </Button>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ isEdit ? 'Edit Staff Member' : 'Invite Staff Member' }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ isEdit ? 'Update roles and details for this staff member.' : 'Create a new platform staff account and assign roles.' }}
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <!-- Account details -->
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Account Details</CardTitle>
                        <CardDescription v-if="isEdit">Name and email are read-only. Manage roles below.</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Name -->
                        <div class="space-y-1.5">
                            <Label for="name">Full Name</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                :disabled="isEdit"
                                placeholder="Jane Doe"
                                autocomplete="off"
                            />
                            <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                        </div>

                        <!-- Email -->
                        <div class="space-y-1.5">
                            <Label for="email">Email Address</Label>
                            <Input
                                id="email"
                                v-model="form.email"
                                :disabled="isEdit"
                                type="email"
                                placeholder="jane@tutorsark.com"
                                autocomplete="off"
                            />
                            <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                        </div>

                        <!-- Password (create only) -->
                        <div v-if="!isEdit" class="space-y-1.5">
                            <Label for="password">Temporary Password</Label>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                placeholder="Min. 8 characters"
                                autocomplete="new-password"
                            />
                            <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Platform roles -->
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Platform Roles</CardTitle>
                        <CardDescription>At least one role is required. Roles control what the staff member can access.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p v-if="form.errors.roles" class="mb-3 text-xs text-destructive">{{ form.errors.roles }}</p>
                        <div class="divide-y rounded-lg border">
                            <label
                                v-for="role in platformRoles"
                                :key="role.id"
                                class="flex cursor-pointer items-start gap-3 px-4 py-3.5 hover:bg-muted/40 transition-colors"
                            >
                                <Checkbox
                                    :checked="form.roles.includes(role.name)"
                                    class="mt-0.5"
                                    @update:checked="toggleRole(role.name)"
                                />
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium leading-none">
                                        {{ getRoleInfo(role.name)?.label ?? role.name }}
                                    </p>
                                    <p v-if="getRoleInfo(role.name)?.description" class="mt-1 text-xs text-muted-foreground">
                                        {{ getRoleInfo(role.name)?.description }}
                                    </p>
                                </div>
                            </label>
                        </div>
                    </CardContent>
                </Card>

                <!-- Actions -->
                <div class="flex gap-3">
                    <Button type="submit" :disabled="form.processing" class="gap-1.5">
                        <UserPlus class="h-4 w-4" />
                        {{ isEdit ? 'Save Changes' : 'Invite Staff Member' }}
                    </Button>
                    <Button as-child variant="outline">
                        <Link :href="isEdit && member ? staffMembersRoute.show.url({ staffMember: member.id }) : staffMembersRoute.index.url()">
                            Cancel
                        </Link>
                    </Button>
                </div>
            </form>
        </div>
    </StaffLayout>
</template>

<template>
    <SchoolLayout container class="space-y-4" :title="user ? 'Edit User' : 'Create User'">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">
                    {{ user ? 'Edit User' : 'Create User' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ user ? 'Update user information and roles' : 'Create a new user account' }}
                </p>
            </div>
            <Link :href="index.url()">
                <Button variant="outline">
                    <ArrowLeft class="mr-2 h-4 w-4" />
                    Back to Users
                </Button>
            </Link>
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
                                <span v-if="!user" class="text-destructive">*</span>
                                <span v-else class="text-sm text-muted-foreground">(leave blank to keep current)</span>
                            </Label>
                            <div class="relative flex gap-2">
                                <Input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    placeholder="Enter password"
                                    :class="{ 'border-destructive': form.errors.password }"
                                    :required="!user"
                                    class="pr-10"
                                />
                                <Button
                                    v-if="!user"
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    @click="togglePasswordVisibility"
                                    class="shrink-0"
                                >
                                    <Eye v-if="!showPassword" class="h-4 w-4" />
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                </Button>
                                <Button
                                    v-if="!user"
                                    type="button"
                                    variant="outline"
                                    @click="generatePassword"
                                    class="shrink-0"
                                >
                                    <RefreshCw class="mr-2 h-4 w-4" />
                                    Generate
                                </Button>
                            </div>
                            <p v-if="form.errors.password" class="text-sm text-destructive">
                                {{ form.errors.password }}
                            </p>
                            <p v-if="!user" class="text-xs text-muted-foreground">
                                A secure password has been generated. You can regenerate or edit it.
                            </p>
                        </div>

                        <!-- Password Confirmation -->
                        <div v-if="user" class="space-y-2">
                            <Label for="password_confirmation">
                                Confirm Password
                                <span v-if="!user" class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                placeholder="Confirm password"
                                :class="{ 'border-destructive': form.errors.password_confirmation }"
                                :required="!user"
                            />
                            <p v-if="form.errors.password_confirmation" class="text-sm text-destructive">
                                {{ form.errors.password_confirmation }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Roles & Permissions Accordion -->
            <Accordion type="multiple" class="space-y-4" :default-value="['roles']">
                <!-- Roles Assignment -->
                <AccordionItem value="roles">
                    <Card>
                        <AccordionTrigger class="px-6 py-4 hover:no-underline">
                            <div class="flex items-center justify-between w-full pr-4">
                                <div class="text-left">
                                    <h3 class="text-lg font-semibold">Role Assignment</h3>
                                    <p class="text-sm text-muted-foreground">
                                        Assign roles to define user access levels
                                    </p>
                                </div>
                                <div v-if="form.roles.length > 0" class="flex items-center gap-2">
                                    <span class="rounded-full bg-primary px-2.5 py-0.5 text-xs font-medium text-primary-foreground">
                                        {{ form.roles.length }} selected
                                    </span>
                                </div>
                            </div>
                        </AccordionTrigger>
                        <AccordionContent>
                            <CardContent>
                                <RoleSelector
                                    v-model="form.roles"
                                    :error="form.errors.roles"
                                    title=""
                                    description=""
                                />
                                <p v-if="form.errors.roles" class="mt-2 text-sm text-destructive">
                                    {{ form.errors.roles }}
                                </p>
                            </CardContent>
                        </AccordionContent>
                    </Card>
                </AccordionItem>

                <!-- Direct Permissions -->
                <AccordionItem value="permissions">
                    <Card>
                        <AccordionTrigger class="px-6 py-4 hover:no-underline">
                            <div class="flex items-center justify-between w-full pr-4">
                                <div class="text-left">
                                    <h3 class="text-lg font-semibold">Direct Permissions</h3>
                                    <p class="text-sm text-muted-foreground">
                                        Grant specific permissions directly to this user
                                    </p>
                                </div>
                                <div v-if="form.permissions.length > 0" class="flex items-center gap-2">
                                    <span class="rounded-full bg-primary px-2.5 py-0.5 text-xs font-medium text-primary-foreground">
                                        {{ form.permissions.length }} selected
                                    </span>
                                </div>
                            </div>
                        </AccordionTrigger>
                        <AccordionContent>
                            <CardContent class="max-h-[60vh] overflow-y-auto">
                                <ModuleItemsSelector
                                    v-model="form.permissions"
                                    relationship="permissions"
                                    title=""
                                    description=""
                                />
                                <p v-if="form.errors.permissions" class="mt-2 text-sm text-destructive">
                                    {{ form.errors.permissions }}
                                </p>
                            </CardContent>
                        </AccordionContent>
                    </Card>
                </AccordionItem>
            </Accordion>

            <!-- Submit Actions Card -->
            <Card>
                <CardContent class="pt-6">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-muted-foreground">
                            <span v-if="user">Last updated: {{ new Date(user.updated_at || '').toLocaleDateString() }}</span>
                            <span v-else>All fields marked with * are required</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <Link :href="index.url()">
                                <Button variant="outline" type="button" :disabled="form.processing"> Cancel </Button>
                            </Link>
                            <Button type="submit" :disabled="form.processing">
                                <span v-if="form.processing" class="mr-2">
                                    <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                                </span>
                                {{ user ? 'Update User' : 'Create User' }}
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { index, store, update } from '@/routes/school/user-management/users';
import ModuleItemsSelector from '@/components/ModuleItemsSelector.vue';
import RoleSelector from '@/components/RoleSelector.vue';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Eye, EyeOff, RefreshCw } from 'lucide-vue-next';

interface Role {
    id: number;
    name: string;
    description?: string;
}

interface Permission {
    id: number;
    name: string;
}

interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    updated_at?: string;
    roles: Role[];
    permissions?: Permission[];
}

interface Props {
    user?: User;
    categories?: any[];
}

const props = defineProps<Props>();

const showPassword = ref(false);

// Generate a secure random password
const generateSecurePassword = (): string => {
    const length = 16;
    const lowercase = 'abcdefghijklmnopqrstuvwxyz';
    const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    const numbers = '0123456789';
    const symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
    const allChars = lowercase + uppercase + numbers + symbols;
    
    let password = '';
    // Ensure at least one character from each set
    password += lowercase[Math.floor(Math.random() * lowercase.length)];
    password += uppercase[Math.floor(Math.random() * uppercase.length)];
    password += numbers[Math.floor(Math.random() * numbers.length)];
    password += symbols[Math.floor(Math.random() * symbols.length)];
    
    // Fill the rest randomly
    for (let i = password.length; i < length; i++) {
        password += allChars[Math.floor(Math.random() * allChars.length)];
    }
    
    // Shuffle the password
    return password.split('').sort(() => Math.random() - 0.5).join('');
};

const form = useForm({
    name: props.user?.name || '',
    email: props.user?.email || '',
    password: '',
    password_confirmation: '',
    roles: props.user?.roles?.map((role) => role.id) || [],
    permissions: props.user?.permissions?.map((permission) => permission.id) || [],
});

// Auto-generate password for new users
if (!props.user) {
    const generatedPassword = generateSecurePassword();
    form.password = generatedPassword;
    form.password_confirmation = generatedPassword;
}

const generatePassword = (): void => {
    const newPassword = generateSecurePassword();
    form.password = newPassword;
    form.password_confirmation = newPassword;
};

const togglePasswordVisibility = (): void => {
    showPassword.value = !showPassword.value;
};

const submit = (): void => {
    if (props.user) {
        form.put(update.url({ user: props.user.id }));
    } else {
        form.post(store.url());
    }
};
</script>

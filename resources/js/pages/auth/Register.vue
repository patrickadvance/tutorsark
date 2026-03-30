<script setup lang="ts">
import { ref, computed } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { store } from '@/routes/register';
import { Form, Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';

// Get page props
const page = usePage();

// Multi-step state
const currentStep = ref(1);

// Form data
const formData = ref({
    school_name: '',
    subdomain: '',
    school_phone: '',
    school_email: '',
    school_address: '',
    school_motto: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

// Subdomain validation state
const subdomainChecking = ref(false);
const subdomainAvailable = ref<boolean | null>(null);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

// Validation computed
const isStep1Valid = computed(() => {
    return (
        formData.value.school_name.trim() !== '' &&
        formData.value.subdomain.trim().length >= 3 &&
        formData.value.school_phone.trim() !== '' &&
        formData.value.school_email.trim() !== '' &&
        formData.value.school_address.trim() !== '' &&
        subdomainAvailable.value === true
    );
});

const isStep2Valid = computed(() => {
    return (
        formData.value.name.trim() !== '' &&
        formData.value.email.trim() !== '' &&
        formData.value.password.length >= 8 &&
        formData.value.password === formData.value.password_confirmation
    );
});

// Check subdomain availability
const checkSubdomain = async (subdomain: string) => {
    if (!subdomain || subdomain.length < 3) {
        subdomainAvailable.value = null;
        return;
    }

    subdomainChecking.value = true;
    subdomainAvailable.value = null;

    try {
        await axios.post('/api/check-subdomain', { subdomain });
        subdomainAvailable.value = true;
    } catch (error: any) {
        console.error(error);
        subdomainAvailable.value = false;
    } finally {
        subdomainChecking.value = false;
    }
};

const debouncedCheckSubdomain = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const subdomain = input.value.toLowerCase().replace(/[^a-z0-9-]/g, '').replace(/^-+|-+$/g, '');
    input.value = subdomain;
    formData.value.subdomain = subdomain;

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    debounceTimer = setTimeout(() => {
        checkSubdomain(subdomain);
    }, 500);
};

// Step navigation
const goToStep2 = () => {
    if (isStep1Valid.value) {
        currentStep.value = 2;
    }
};

const goBackToStep1 = () => {
    currentStep.value = 1;
};
</script>

<template>
    <AuthBase
        :title="currentStep === 1 ? 'Create Your School' : 'Create Admin Account'"
        :description="
            currentStep === 1
                ? 'Enter your school details to get started'
                : 'Set up the administrator account for your school'
        "
    >
        <Head title="School Registration" />

        <!-- Progress Indicator -->
        <div class="mb-6 flex items-center justify-center gap-2">
            <div class="flex items-center">
                <div
                    :class="[
                        'flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold',
                        currentStep >= 1
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-muted-foreground',
                    ]"
                >
                    1
                </div>
                <span class="ml-2 text-sm font-medium">School Details</span>
            </div>
            <div class="mx-4 h-px w-12 bg-border"></div>
            <div class="flex items-center">
                <div
                    :class="[
                        'flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold',
                        currentStep >= 2
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-muted-foreground',
                    ]"
                >
                    2
                </div>
                <span class="ml-2 text-sm font-medium">Admin Account</span>
            </div>
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <!-- Step 1: School Details -->
            <div v-if="currentStep === 1" class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="school_name">School Name</Label>
                    <Input
                        id="school_name"
                        v-model="formData.school_name"
                        type="text"
                        required
                        autofocus
                        :tabindex="1"
                        name="school_name"
                        placeholder="e.g., Springfield Academy"
                    />
                    <InputError :message="errors.school_name" />
                </div>

                <div class="grid gap-2">
                    <Label for="subdomain">
                        School Subdomain
                        <span class="text-xs text-muted-foreground ml-1">
                            (Your school's unique URL)
                        </span>
                    </Label>
                    <div class="relative">
                        <Input
                            id="subdomain"
                            v-model="formData.subdomain"
                            type="text"
                            required
                            :tabindex="2"
                            name="subdomain"
                            placeholder="springfield"
                            @input="debouncedCheckSubdomain"
                            :class="[
                                'pr-10',
                                subdomainAvailable === true && 'border-green-500',
                                subdomainAvailable === false && 'border-red-500',
                            ]"
                        />
                        <div class="absolute right-3 top-1/2 -translate-y-1/2">
                            <Spinner v-if="subdomainChecking" class="h-4 w-4" />
                            <svg
                                v-else-if="subdomainAvailable === true"
                                class="h-5 w-5 text-green-600 dark:text-green-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5 13l4 4L19 7"
                                />
                            </svg>
                            <svg
                                v-else-if="subdomainAvailable === false"
                                class="h-5 w-5 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Your school will be accessible at:
                        <span class="font-medium">{{ formData.subdomain || 'subdomain' }}.{{
                            (page.props.app as any)?.domain || 'localhost'
                        }}</span>
                    </p>
                    <InputError :message="errors.subdomain" />
                    <p
                        v-if="subdomainAvailable === true"
                        class="text-xs text-green-600 dark:text-green-400"
                    >
                        ✓ This subdomain is available
                    </p>
                </div>

                <div class="grid gap-2">
                    <Label for="school_phone">School Phone Number</Label>
                    <Input
                        id="school_phone"
                        v-model="formData.school_phone"
                        type="tel"
                        required
                        :tabindex="3"
                        name="school_phone"
                        placeholder="+1 (555) 123-4567"
                    />
                    <InputError :message="errors.school_phone" />
                </div>

                <div class="grid gap-2">
                    <Label for="school_email">School Email</Label>
                    <Input
                        id="school_email"
                        v-model="formData.school_email"
                        type="email"
                        required
                        :tabindex="4"
                        name="school_email"
                        placeholder="contact@school.edu"
                    />
                    <InputError :message="errors.school_email" />
                </div>

                <div class="grid gap-2">
                    <Label for="school_address">School Address</Label>
                    <Input
                        id="school_address"
                        v-model="formData.school_address"
                        type="text"
                        required
                        :tabindex="5"
                        name="school_address"
                        placeholder="123 School Lane, City, State"
                    />
                    <InputError :message="errors.school_address" />
                </div>

                <div class="grid gap-2">
                    <Label for="school_motto">
                        School Motto
                        <span class="ml-1 text-xs text-muted-foreground">(Optional)</span>
                    </Label>
                    <Input
                        id="school_motto"
                        v-model="formData.school_motto"
                        type="text"
                        :tabindex="6"
                        name="school_motto"
                        placeholder="e.g., Excellence in Education"
                    />
                    <InputError :message="errors.school_motto" />
                </div>

                <Button
                    type="button"
                    class="mt-2 w-full"
                    :tabindex="7"
                    @click="goToStep2"
                    :disabled="!isStep1Valid"
                >
                    Continue to Admin Account
                </Button>
            </div>

            <!-- Step 2: Administrator Account -->
            <div v-if="currentStep === 2" class="grid gap-6">
                <!-- Hidden inputs to carry school data from step 1 -->
                <input type="hidden" name="school_name" :value="formData.school_name" />
                <input type="hidden" name="subdomain" :value="formData.subdomain" />
                <input type="hidden" name="school_phone" :value="formData.school_phone" />
                <input type="hidden" name="school_email" :value="formData.school_email" />
                <input type="hidden" name="school_address" :value="formData.school_address" />
                <input type="hidden" name="school_motto" :value="formData.school_motto" />

                <div class="grid gap-2">
                    <Label for="name">Administrator Name</Label>
                    <Input
                        id="name"
                        v-model="formData.name"
                        type="text"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="name"
                        name="name"
                        placeholder="Full name"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Administrator Email</Label>
                    <Input
                        id="email"
                        v-model="formData.email"
                        type="email"
                        required
                        :tabindex="2"
                        autocomplete="email"
                        name="email"
                        placeholder="admin@school.edu"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <Input
                        id="password"
                        v-model="formData.password"
                        type="password"
                        required
                        :tabindex="3"
                        autocomplete="new-password"
                        name="password"
                        placeholder="Password"
                    />
                    <p class="text-xs text-muted-foreground">
                        Password must be at least 8 characters
                    </p>
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirm Password</Label>
                    <Input
                        id="password_confirmation"
                        v-model="formData.password_confirmation"
                        type="password"
                        required
                        :tabindex="4"
                        autocomplete="new-password"
                        name="password_confirmation"
                        placeholder="Confirm password"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <div class="grid grid-cols-2 justify-end gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        class="w-full"
                        :tabindex="5"
                        @click="goBackToStep1"
                        :disabled="processing"
                    >
                        Back
                    </Button>
                    <Button
                        type="submit"
                        class="w-full"
                        :tabindex="6"
                        :disabled="processing || !isStep2Valid"
                        data-test="register-user-button"
                    >
                        <Spinner v-if="processing" />
                        <span v-else>Create School</span>
                    </Button>
                </div>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Already have an account?
                <TextLink
                    :href="login()"
                    class="underline underline-offset-4"
                    :tabindex="currentStep === 1 ? 6 : 7"
                    >Log in</TextLink
                >
            </div>
        </Form>
    </AuthBase>
</template>

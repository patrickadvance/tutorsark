<script setup lang="ts">
import { ref, computed } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordStrengthBar from '@/components/PasswordStrengthBar.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { store } from '@/routes/register';
import { Form, Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Building2, User, Globe, Phone, Mail, MapPin, MessageSquare,
    Eye, EyeOff, Check, ChevronRight, ChevronLeft, ArrowRight, GraduationCap,
} from 'lucide-vue-next';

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
    school_divisions: [] as string[],
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

// Subdomain validation state
const subdomainChecking = ref(false);
const subdomainAvailable = ref<boolean | null>(null);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

// Password visibility
const showPassword = ref(false);
const showConfirmPassword = ref(false);

// Per-step validation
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

const isStep2Valid = computed(() => formData.value.school_divisions.length > 0);

const isStep3Valid = computed(() => {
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

// School divisions available for selection
const schoolDivisions = [
    { value: 'nursery',           label: 'Nursery',           meta: 'Crèche, Nursery 1 & 2' },
    { value: 'primary',           label: 'Primary',           meta: 'Primary 1 – 6' },
    { value: 'junior_secondary',  label: 'Junior Secondary',  meta: 'JSS 1 – 3' },
    { value: 'senior_secondary',  label: 'Senior Secondary',  meta: 'SS 1 – 3' },
];

const toggleSchoolDivision = (value: string) => {
    const index = formData.value.school_divisions.indexOf(value);
    if (index === -1) {
        formData.value.school_divisions.push(value);
    } else {
        formData.value.school_divisions.splice(index, 1);
    }
};

// Step navigation
const goToStep2 = () => { if (isStep1Valid.value) currentStep.value = 2; };
const goToStep3 = () => { if (isStep2Valid.value) currentStep.value = 3; };
const goBackToStep1 = () => { currentStep.value = 1; };
const goBackToStep2 = () => { currentStep.value = 2; };
</script>

<template>
    <AuthBase
        :title="currentStep === 1 ? 'Create Your School' : currentStep === 2 ? 'School Division' : 'Admin Account Setup'"
        :description="
            currentStep === 1
                ? 'Enter your school details to get started'
                : currentStep === 2
                    ? 'Select the education levels your school offers'
                    : 'Set up the administrator account for your school'
        "
    >
        <Head title="School Registration" />

        <!-- ── Stepper ─────────────────────────────────────────── -->
        <div class="w-full mb-8">
            <div class="flex items-start">

                <!-- Step 1 -->
                <div class="flex flex-col items-center gap-2 shrink-0">
                    <div
                        :class="[
                            'flex h-9 w-9 items-center justify-center rounded-full transition-all duration-300 text-sm font-semibold',
                            currentStep === 1
                                ? 'bg-primary text-primary-foreground shadow-md shadow-primary/30'
                                : 'bg-primary text-primary-foreground',
                        ]"
                    >
                        <Check v-if="currentStep > 1" class="size-4" />
                        <Building2 v-else class="size-4" />
                    </div>
                    <span :class="['text-[11px] font-medium text-center leading-tight max-w-16', currentStep >= 1 ? 'text-foreground' : 'text-muted-foreground']">
                        School Details
                    </span>
                </div>

                <!-- Connector 1 → 2 -->
                <div class="flex-1 mt-[18px] mx-2 h-px relative overflow-hidden">
                    <div class="absolute inset-0 bg-border" />
                    <div
                        class="absolute inset-y-0 left-0 bg-primary transition-all duration-500 ease-in-out"
                        :style="{ width: currentStep > 1 ? '100%' : '0%' }"
                    />
                </div>

                <!-- Step 2 -->
                <div class="flex flex-col items-center gap-2 shrink-0">
                    <div
                        :class="[
                            'flex h-9 w-9 items-center justify-center rounded-full transition-all duration-300 text-sm font-semibold',
                            currentStep === 2
                                ? 'bg-primary text-primary-foreground shadow-md shadow-primary/30'
                                : currentStep > 2
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground border border-border',
                        ]"
                    >
                        <Check v-if="currentStep > 2" class="size-4" />
                        <GraduationCap v-else class="size-4" />
                    </div>
                    <span :class="['text-[11px] font-medium text-center leading-tight max-w-16', currentStep >= 2 ? 'text-foreground' : 'text-muted-foreground']">
                        School Division
                    </span>
                </div>

                <!-- Connector 2 → 3 -->
                <div class="flex-1 mt-[18px] mx-2 h-px relative overflow-hidden">
                    <div class="absolute inset-0 bg-border" />
                    <div
                        class="absolute inset-y-0 left-0 bg-primary transition-all duration-500 ease-in-out"
                        :style="{ width: currentStep > 2 ? '100%' : '0%' }"
                    />
                </div>

                <!-- Step 3 -->
                <div class="flex flex-col items-center gap-2 shrink-0">
                    <div
                        :class="[
                            'flex h-9 w-9 items-center justify-center rounded-full transition-all duration-300 text-sm font-semibold',
                            currentStep === 3
                                ? 'bg-primary text-primary-foreground shadow-md shadow-primary/30'
                                : 'bg-muted text-muted-foreground border border-border',
                        ]"
                    >
                        <User class="size-4" />
                    </div>
                    <span :class="['text-[11px] font-medium text-center leading-tight max-w-16', currentStep >= 3 ? 'text-foreground' : 'text-muted-foreground']">
                        Admin Account
                    </span>
                </div>

            </div>
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <!-- Step transition wrapper -->
            <Transition name="slide-step" mode="out-in">

                <!-- ══ STEP 1: School Details ══════════════════════════ -->
                <div v-if="currentStep === 1" key="step1" class="grid gap-5">

                    <!-- School Name -->
                    <div class="grid gap-1.5">
                        <Label for="school_name" class="flex items-center gap-1.5">
                            <Building2 class="size-3.5 text-muted-foreground" />
                            School Name
                        </Label>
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

                    <!-- Subdomain -->
                    <div class="grid gap-1.5">
                        <Label for="subdomain" class="flex items-center gap-1.5">
                            <Globe class="size-3.5 text-muted-foreground" />
                            School Subdomain
                            <span class="text-xs text-muted-foreground font-normal">(Unique URL)</span>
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
                                    subdomainAvailable === true && 'border-green-500 focus-visible:ring-green-500/20',
                                    subdomainAvailable === false && 'border-red-500 focus-visible:ring-red-500/20',
                                ]"
                            />
                            <div class="absolute right-3 top-1/2 -translate-y-1/2">
                                <Spinner v-if="subdomainChecking" class="h-4 w-4" />
                                <Check v-else-if="subdomainAvailable === true" class="h-4 w-4 text-green-600 dark:text-green-400" />
                                <svg v-else-if="subdomainAvailable === false" class="h-4 w-4 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </div>
                        </div>

                        <!-- URL preview chip -->
                        <div class="flex items-center gap-2 rounded-lg border border-dashed bg-muted/40 px-3 py-1.5 text-xs">
                            <Globe class="size-3 shrink-0 text-muted-foreground" />
                            <span class="font-mono text-foreground/80 break-all">
                                <span class="font-semibold text-foreground">{{ formData.subdomain || 'subdomain' }}</span>.{{ (page.props.app as any)?.domain || 'tutorsark.com' }}
                            </span>
                            <Badge
                                v-if="subdomainAvailable === true"
                                variant="outline"
                                class="ml-auto shrink-0 text-[10px] py-0 px-1.5 text-green-700 dark:text-green-400 border-green-300 dark:border-green-800 bg-green-50 dark:bg-green-950/50"
                            >Available</Badge>
                            <Badge
                                v-else-if="subdomainAvailable === false"
                                variant="outline"
                                class="ml-auto shrink-0 text-[10px] py-0 px-1.5 text-red-700 dark:text-red-400 border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/50"
                            >Taken</Badge>
                        </div>
                        <InputError :message="errors.subdomain" />
                    </div>

                    <!-- Phone & Email — 2-column -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-1.5">
                            <Label for="school_phone" class="flex items-center gap-1.5">
                                <Phone class="size-3.5 text-muted-foreground" />
                                Phone
                            </Label>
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
                        <div class="grid gap-1.5">
                            <Label for="school_email" class="flex items-center gap-1.5">
                                <Mail class="size-3.5 text-muted-foreground" />
                                Email
                            </Label>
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
                    </div>

                    <!-- Address -->
                    <div class="grid gap-1.5">
                        <Label for="school_address" class="flex items-center gap-1.5">
                            <MapPin class="size-3.5 text-muted-foreground" />
                            School Address
                        </Label>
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

                    <!-- Motto -->
                    <div class="grid gap-1.5">
                        <Label for="school_motto" class="flex items-center gap-1.5">
                            <MessageSquare class="size-3.5 text-muted-foreground" />
                            School Motto
                            <span class="text-xs text-muted-foreground font-normal">(Optional)</span>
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
                        class="w-full gap-2"
                        :tabindex="7"
                        @click="goToStep2"
                        :disabled="!isStep1Valid"
                    >
                        Continue
                        <ChevronRight class="size-4" />
                    </Button>
                </div>

                <!-- ══ STEP 2: School Division ══════════════════════════ -->
                <div v-else-if="currentStep === 2" key="step2" class="grid gap-5">

                    <!-- School summary card -->
                    <div class="flex items-start gap-3 rounded-xl border bg-muted/30 p-4">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <Building2 class="size-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Setting up</p>
                            <p class="mt-0.5 font-semibold text-foreground truncate">{{ formData.school_name }}</p>
                            <p class="text-xs text-muted-foreground font-mono truncate">
                                {{ formData.subdomain }}.{{ (page.props.app as any)?.domain || 'tutorsark.com' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="shrink-0 text-xs text-primary hover:underline underline-offset-2 mt-0.5"
                            @click="goBackToStep1"
                        >Edit</button>
                    </div>

                    <!-- Type selection -->
                    <div class="grid gap-2">
                        <Label class="flex items-center gap-1.5">
                            <GraduationCap class="size-3.5 text-muted-foreground" />
                            Which levels does your school offer?
                            <span class="text-xs text-muted-foreground font-normal">(Select all that apply)</span>
                        </Label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                v-for="type in schoolDivisions"
                                :key="type.value"
                                type="button"
                                @click="toggleSchoolDivision(type.value)"
                                :class="[
                                    'flex flex-col items-start gap-0.5 rounded-lg border px-3 py-3 text-left text-sm transition-all',
                                    formData.school_divisions.includes(type.value)
                                        ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                        : 'border-border bg-background text-muted-foreground hover:bg-muted/50 hover:text-foreground',
                                ]"
                            >
                                <span class="font-medium">{{ type.label }}</span>
                                <span class="text-xs opacity-70">{{ type.meta }}</span>
                            </button>
                        </div>
                        <InputError :message="errors.school_divisions" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            class="w-full gap-2"
                            :tabindex="1"
                            @click="goBackToStep1"
                        >
                            <ChevronLeft class="size-4" />
                            Back
                        </Button>
                        <Button
                            type="button"
                            class="w-full gap-2"
                            :tabindex="2"
                            @click="goToStep3"
                            :disabled="!isStep2Valid"
                        >
                            Continue
                            <ChevronRight class="size-4" />
                        </Button>
                    </div>
                </div>

                <!-- ══ STEP 3: Admin Account ════════════════════════════ -->
                <div v-else-if="currentStep === 3" key="step3" class="grid gap-5">

                    <!-- Hidden school fields -->
                    <input type="hidden" name="school_name"    :value="formData.school_name" />
                    <input type="hidden" name="subdomain"      :value="formData.subdomain" />
                    <input type="hidden" name="school_phone"   :value="formData.school_phone" />
                    <input type="hidden" name="school_email"   :value="formData.school_email" />
                    <input type="hidden" name="school_address" :value="formData.school_address" />
                    <input type="hidden" name="school_motto"   :value="formData.school_motto" />
                    <input
                        v-for="type in formData.school_divisions"
                        :key="type"
                        type="hidden"
                        name="school_divisions[]"
                        :value="type"
                    />

                    <!-- School summary card -->
                    <div class="flex items-start gap-3 rounded-xl border bg-muted/30 p-4">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <Building2 class="size-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Creating school for</p>
                            <p class="mt-0.5 font-semibold text-foreground truncate">{{ formData.school_name }}</p>
                            <p class="text-xs text-muted-foreground font-mono truncate">
                                {{ formData.subdomain }}.{{ (page.props.app as any)?.domain || 'tutorsark.com' }}
                            </p>
                            <div class="mt-1.5 flex flex-wrap gap-1">
                                <Badge
                                    v-for="type in formData.school_divisions"
                                    :key="type"
                                    variant="secondary"
                                    class="text-[10px] py-0 px-1.5 capitalize"
                                >{{ type.replace('_', ' ') }}</Badge>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="shrink-0 text-xs text-primary hover:underline underline-offset-2 mt-0.5"
                            @click="goBackToStep2"
                        >Edit</button>
                    </div>

                    <!-- Admin Name -->
                    <div class="grid gap-1.5">
                        <Label for="name" class="flex items-center gap-1.5">
                            <User class="size-3.5 text-muted-foreground" />
                            Administrator Name
                        </Label>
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

                    <!-- Admin Email -->
                    <div class="grid gap-1.5">
                        <Label for="email" class="flex items-center gap-1.5">
                            <Mail class="size-3.5 text-muted-foreground" />
                            Administrator Email
                        </Label>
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

                    <!-- Password -->
                    <div class="grid gap-1.5">
                        <Label for="password">Password</Label>
                        <div class="relative">
                            <Input
                                id="password"
                                v-model="formData.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                :tabindex="3"
                                autocomplete="new-password"
                                name="password"
                                placeholder="Create a strong password"
                                class="pr-10"
                            />
                            <button
                                type="button"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                                @click="showPassword = !showPassword"
                                tabindex="-1"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <PasswordStrengthBar :password="formData.password" />
                        <InputError :message="errors.password" />
                    </div>

                    <!-- Confirm Password -->
                    <div class="grid gap-1.5">
                        <Label for="password_confirmation">Confirm Password</Label>
                        <div class="relative">
                            <Input
                                id="password_confirmation"
                                v-model="formData.password_confirmation"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                required
                                :tabindex="4"
                                autocomplete="new-password"
                                name="password_confirmation"
                                placeholder="Re-enter your password"
                                class="pr-10"
                                :class="[
                                    formData.password_confirmation && formData.password === formData.password_confirmation
                                        ? 'border-green-500 focus-visible:ring-green-500/20'
                                        : '',
                                    formData.password_confirmation && formData.password !== formData.password_confirmation
                                        ? 'border-red-500 focus-visible:ring-red-500/20'
                                        : '',
                                ]"
                            />
                            <button
                                type="button"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                                @click="showConfirmPassword = !showConfirmPassword"
                                tabindex="-1"
                            >
                                <EyeOff v-if="showConfirmPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <p
                            v-if="formData.password_confirmation && formData.password !== formData.password_confirmation"
                            class="text-xs text-red-500"
                        >Passwords do not match</p>
                        <InputError :message="errors.password_confirmation" />
                    </div>

                    <!-- Action buttons -->
                    <div class="grid grid-cols-2 gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            class="w-full gap-2"
                            :tabindex="5"
                            @click="goBackToStep2"
                            :disabled="processing"
                        >
                            <ChevronLeft class="size-4" />
                            Back
                        </Button>
                        <Button
                            type="submit"
                            class="w-full gap-2"
                            :tabindex="6"
                            :disabled="processing || !isStep3Valid"
                            data-test="register-user-button"
                        >
                            <Spinner v-if="processing" />
                            <template v-else>
                                Create School
                                <ArrowRight class="size-4" />
                            </template>
                        </Button>
                    </div>
                </div>

            </Transition>

            <div class="text-center text-sm text-muted-foreground">
                Already have an account?
                <TextLink
                    :href="login()"
                    class="underline underline-offset-4"
                    :tabindex="currentStep === 1 ? 8 : currentStep === 2 ? 3 : 7"
                >Log in</TextLink>
            </div>
        </Form>
    </AuthBase>
</template>

<style scoped>
.slide-step-enter-active,
.slide-step-leave-active {
    transition: opacity 0.2s ease, transform 0.25s ease;
}
.slide-step-enter-from {
    opacity: 0;
    transform: translateX(18px);
}
.slide-step-leave-to {
    opacity: 0;
    transform: translateX(-18px);
}
</style>


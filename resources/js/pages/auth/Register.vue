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
import type { Plan } from '@/types';
import axios from 'axios';
import {
    Building2, User, Globe, Phone, Mail, MapPin, MessageSquare,
    Eye, EyeOff, Check, ChevronRight, ChevronLeft, ArrowRight, GraduationCap, Layers,
} from 'lucide-vue-next';

// Get page props
const page = usePage();

const props = defineProps<{
    plans?: Plan[];
}>();

// Multi-step state — step 0 = plan, 1 = school details, 2 = divisions, 3 = admin
const currentStep = ref(0);

// Form data
const formData = ref({
    plan_slug: new URLSearchParams(window.location.search).get('plan') ?? '',
    billing_cycle: new URLSearchParams(window.location.search).get('cycle') ?? 'monthly',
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

// Email existence check
const emailChecking = ref(false);
const emailExists = ref<boolean | null>(null);
let emailDebounceTimer: ReturnType<typeof setTimeout> | null = null;

const checkAdminEmail = async (email: string) => {
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        emailExists.value = null;
        return;
    }
    emailChecking.value = true;
    try {
        const res = await axios.get('/api/check-email', { params: { email } });
        emailExists.value = res.data.exists === true;
    } catch {
        emailExists.value = null;
    } finally {
        emailChecking.value = false;
    }
};

const debouncedCheckEmail = () => {
    if (emailDebounceTimer) clearTimeout(emailDebounceTimer);
    emailExists.value = null;
    formData.value.password = '';
    formData.value.password_confirmation = '';
    formData.value.name = '';
    emailDebounceTimer = setTimeout(() => checkAdminEmail(formData.value.email), 600);
};

// Password visibility
const showPassword = ref(false);
const showConfirmPassword = ref(false);

// Per-step validation
const isPlanStepValid = computed(() => formData.value.plan_slug !== '' && formData.value.billing_cycle !== '');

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
    if (!formData.value.email.trim() || emailExists.value === null || emailChecking.value) return false;
    if (emailExists.value) {
        // Existing user — just need a non-empty password to verify
        return formData.value.password.length >= 1;
    }
    // New user — full rules
    return (
        formData.value.name.trim() !== '' &&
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
const goToStep1 = () => { if (isPlanStepValid.value) currentStep.value = 1; };
const goToStep2 = () => { if (isStep1Valid.value) currentStep.value = 2; };
const goToStep3 = () => { if (isStep2Valid.value) currentStep.value = 3; };
const goBackToStep0 = () => { currentStep.value = 0; };
const goBackToStep1 = () => { currentStep.value = 1; };
const goBackToStep2 = () => { currentStep.value = 2; };
function priceForCycle(plan: Plan, cycle: string): string {
    const p = plan.prices?.find(pp => pp.billing_cycle === cycle);
    if (!p) return '—';
    return new Intl.NumberFormat('en-NG', {
        style:                 'currency',
        currency:              plan.currency || 'NGN',
        maximumFractionDigits: 0,
    }).format(Number(p.amount));
}
</script>

<template>
    <AuthBase
        :title="currentStep === 0 ? 'Choose Your Plan' : currentStep === 1 ? 'Create Your School' : currentStep === 2 ? 'School Division' : 'Admin Account Setup'"
        :description="
            currentStep === 0
                ? 'Select the plan that fits your school'
                : currentStep === 1
                    ? 'Enter your school details to get started'
                    : currentStep === 2
                        ? 'Select the education levels your school offers'
                        : 'Set up the administrator account for your school'
        "
    >
        <Head title="School Registration" />

        <!-- ── Stepper ─────────────────────────────────────────── -->
        <div class="w-full mb-8">
            <div class="w-full flex items-start">

                <!-- Step 0: Plan -->
                <div class="flex flex-col items-center gap-2">
                    <div
                        :class="[
                            'flex h-9 w-9 items-center justify-center rounded-full transition-all duration-300 text-sm font-semibold',
                            currentStep === 0
                                ? 'bg-primary text-primary-foreground shadow-md shadow-primary/30'
                                : 'bg-primary text-primary-foreground',
                        ]"
                    >
                        <Check v-if="currentStep > 0" class="size-4" />
                        <Layers v-else class="size-4" />
                    </div>
                    <span :class="['text-[11px] font-medium text-center leading-tight max-w-16', currentStep >= 0 ? 'text-foreground' : 'text-muted-foreground']">
                        Choose Plan
                    </span>
                </div>

                <!-- Connector 0 → 1 -->
                <div class="flex-1 mt-[18px] mx-2 h-px relative overflow-hidden">
                    <div class="absolute inset-0 bg-border" />
                    <div
                        class="absolute inset-y-0 left-0 bg-primary transition-all duration-500 ease-in-out"
                        :style="{ width: currentStep > 0 ? '100%' : '0%' }"
                    />
                </div>

                <!-- Step 1: School Details -->
                <div class="flex flex-col items-center gap-2">
                    <div
                        :class="[
                            'flex h-9 w-9 items-center justify-center rounded-full transition-all duration-300 text-sm font-semibold',
                            currentStep === 1
                                ? 'bg-primary text-primary-foreground shadow-md shadow-primary/30'
                                : currentStep > 1
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground border border-border',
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

                <!-- Step 2: School Division -->
                <div class="flex flex-col items-center gap-2">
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

                <!-- Step 3: Admin Account -->
                <div class="flex flex-col items-center gap-2">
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

                <!-- ══ STEP 0: Plan Selection ═══════════════════════ -->
                <div v-if="currentStep === 0" key="step0" class="grid gap-4">

                    <!-- Billing cycle — segmented pill control -->
                    <div class="flex w-full rounded-lg bg-muted p-1 gap-1">
                        <button
                            v-for="cycle in [
                                { value: 'monthly', label: 'Monthly' },
                                { value: 'termly',  label: 'Per Term' },
                                { value: 'annual',  label: 'Annual' },
                            ]"
                            :key="cycle.value"
                            type="button"
                            @click="formData.billing_cycle = cycle.value"
                            :class="[
                                'relative flex-1 rounded-md px-3 py-1.5 text-xs font-medium transition-all duration-200',
                                formData.billing_cycle === cycle.value
                                    ? 'bg-background text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground',
                            ]"
                        >
                            {{ cycle.label }}
                            <template v-if="cycle.value !== 'monthly' && (props.plans ?? []).length">
                                <span
                                    v-if="props.plans![0].prices.find(p => p.billing_cycle === cycle.value)?.percentage_saved"
                                    class="ml-1 rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-400"
                                >-{{ props.plans![0].prices.find(p => p.billing_cycle === cycle.value)?.percentage_saved }}%</span>
                            </template>
                        </button>
                    </div>

                    <!-- Plan cards -->
                    <div class="grid gap-2.5">
                        <button
                            v-for="plan in (props.plans ?? [])"
                            :key="plan.id"
                            type="button"
                            @click="formData.plan_slug = plan.slug"
                            :class="[
                                'relative flex w-full items-start gap-3 rounded-xl border px-4 py-4 text-left transition-all duration-200',
                                formData.plan_slug === plan.slug
                                    ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                    : 'border-border bg-background hover:border-muted-foreground/30 hover:bg-muted/30',
                            ]"
                        >
                            <!-- Selected indicator -->
                            <div
                                :class="[
                                    'mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 transition-all duration-200',
                                    formData.plan_slug === plan.slug
                                        ? 'border-primary bg-primary'
                                        : 'border-muted-foreground/40 bg-transparent',
                                ]"
                            >
                                <Check v-if="formData.plan_slug === plan.slug" class="size-2.5 text-primary-foreground" />
                            </div>

                            <!-- Plan info -->
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-sm text-foreground">{{ plan.name }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-muted-foreground leading-snug line-clamp-1">{{ plan.description }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-muted-foreground">
                                    <span>{{ plan.limits?.class_arms ?? '∞' }} class arms</span>
                                    <span class="text-border">·</span>
                                    <span>{{ plan.limits?.students ?? '∞' }} students</span>
                                    <span class="text-border">·</span>
                                    <span>{{ plan.trial_days }}-day trial</span>
                                </div>
                            </div>

                            <!-- Price -->
                            <div class="shrink-0 text-right">
                                <div class="text-base font-bold text-foreground leading-none">
                                    {{ priceForCycle(plan, formData.billing_cycle) }}
                                </div>
                                <div class="mt-0.5 text-[11px] text-muted-foreground">
                                    {{ formData.billing_cycle === 'monthly' ? '/ mo' : formData.billing_cycle === 'termly' ? '/ term' : '/ yr' }}
                                </div>
                            </div>
                        </button>
                    </div>

                    <Button
                        type="button"
                        class="w-full gap-2"
                        :disabled="!isPlanStepValid"
                        @click="goToStep1"
                    >
                        Continue
                        <ChevronRight class="size-4" />
                    </Button>
                </div>

                <!-- ══ STEP 1: School Details ═══════════════════════ -->
                <div v-else-if="currentStep === 1" key="step1" class="grid gap-5">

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

                    <div class="grid grid-cols-2 gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            class="w-full gap-2"
                            :tabindex="7"
                            @click="goBackToStep0"
                        >
                            <ChevronLeft class="size-4" />
                            Back
                        </Button>
                        <Button
                            type="button"
                            class="w-full gap-2"
                            :tabindex="8"
                            @click="goToStep2"
                            :disabled="!isStep1Valid"
                        >
                            Continue
                            <ChevronRight class="size-4" />
                        </Button>
                    </div>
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
                        <Label class="flex flex-col items-center gap-1.5">
                            <span class="flex items-center gap-2">
                                <GraduationCap class="size-3.5 text-muted-foreground" />
                                Which levels does your school offer?
                            </span>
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
                    <input type="hidden" name="plan_slug"      :value="formData.plan_slug" />
                    <input type="hidden" name="billing_cycle"  :value="formData.billing_cycle" />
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

                    <!-- Admin Email -->
                    <div class="grid gap-1.5">
                        <Label for="email" class="flex items-center gap-1.5">
                            <Mail class="size-3.5 text-muted-foreground" />
                            Administrator Email
                        </Label>
                        <div class="relative">
                            <Input
                                id="email"
                                v-model="formData.email"
                                type="email"
                                required
                                :tabindex="2"
                                autocomplete="email"
                                name="email"
                                placeholder="admin@school.edu"
                                class="pr-10"
                                @input="debouncedCheckEmail"
                            />
                            <div class="absolute right-3 top-1/2 -translate-y-1/2">
                                <Spinner v-if="emailChecking" class="h-4 w-4" />
                                <Check v-else-if="emailExists === false" class="h-4 w-4 text-green-600 dark:text-green-400" />
                                <User v-else-if="emailExists === true" class="h-4 w-4 text-blue-500" />
                            </div>
                        </div>
                        <!-- Existing-user notice -->
                        <div
                            v-if="emailExists === true"
                            class="flex items-start gap-2 rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 px-3 py-2 text-xs text-blue-700 dark:text-blue-300"
                        >
                            <User class="mt-0.5 size-3.5 shrink-0" />
                            <span>An account with this email already exists. Enter your existing password below to authorize this school registration.</span>
                        </div>
                        <!-- New-user indicator -->
                        <p v-else-if="emailExists === false" class="text-xs text-muted-foreground">New account will be created for this email.</p>
                        <InputError :message="errors.email" />
                        <!-- Pass email_exists flag to backend -->
                        <input type="hidden" name="email_exists" :value="emailExists === true ? 'true' : 'false'" />
                    </div>

                    <!-- Fields revealed only after email check resolves -->
                    <template v-if="emailExists !== null">

                    <!-- Admin Name — only for new accounts -->
                    <div v-if="emailExists === false" class="grid gap-1.5">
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
                            :tabindex="3"
                            autocomplete="name"
                            name="name"
                            placeholder="Full name"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <!-- Password -->
                    <div class="grid gap-1.5">
                        <Label for="password">
                            {{ emailExists === true ? 'Your Password' : 'Password' }}
                        </Label>
                        <div class="relative">
                            <Input
                                id="password"
                                v-model="formData.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                :tabindex="4"
                                :autocomplete="emailExists === true ? 'current-password' : 'new-password'"
                                name="password"
                                :placeholder="emailExists === true ? 'Enter your existing password to authorize' : 'Create a strong password'"
                                class="pr-10"
                                autofocus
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
                        <PasswordStrengthBar v-if="emailExists === false" :password="formData.password" />
                        <InputError :message="errors.password" />
                    </div>

                    <!-- Confirm Password — only for new accounts -->
                    <div v-if="emailExists === false" class="grid gap-1.5">
                        <Label for="password_confirmation">Confirm Password</Label>
                        <div class="relative">
                            <Input
                                id="password_confirmation"
                                v-model="formData.password_confirmation"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                required
                                :tabindex="5"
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

                    </template>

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
                    :tabindex="currentStep === 0 ? 2 : currentStep === 1 ? 9 : currentStep === 2 ? 3 : 7"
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


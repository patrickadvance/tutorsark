<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Card, CardContent } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Avatar, AvatarFallback} from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import { Info, Upload, Check } from 'lucide-vue-next';

interface Profile {
    first_name?: string;
    last_name?: string;
    phone?: string;
    gender?: string;
    date_of_birth?: string;
    religion?: string;
    address?: string;
    city?: string;
    state?: string;
    country?: string;
    postal_code?: string;
    avatar?: string | null;
}

interface Props {
    profile?: Profile | null;
}

const props = defineProps<Props>();
const page = usePage();
const user = page.props.auth.user as any;
const { getInitials } = useInitials();

const religionOptions = [
    { value: 'christianity', label: 'Christianity' },
    { value: 'islam',        label: 'Islam' },
    { value: 'hinduism',     label: 'Hinduism' },
    { value: 'judaism',      label: 'Judaism' },
    { value: 'buddhism',     label: 'Buddhism' },
    { value: 'traditional',  label: 'Traditional / Indigenous' },
    { value: 'other',        label: 'Other' },
    { value: 'none',         label: 'Prefer not to say' },
];

const form = useForm({
    avatar:        null as File | null,
    first_name:    props.profile?.first_name    ?? '',
    last_name:     props.profile?.last_name     ?? '',
    phone:         props.profile?.phone         ?? '',
    gender:        props.profile?.gender        ?? '',
    date_of_birth: props.profile?.date_of_birth
        ? (props.profile.date_of_birth as string).substring(0, 10)
        : '',
    religion:      props.profile?.religion      ?? '',
    address:       props.profile?.address       ?? '',
    city:          props.profile?.city          ?? '',
    state:         props.profile?.state         ?? '',
    country:       props.profile?.country       ?? '',
    postal_code:   props.profile?.postal_code   ?? '',
});

// ── Avatar ───────────────────────────────────────────────────────────────────
const avatarPreview = ref<string | null>(props.profile?.avatar ?? null);
const fileInput = ref<HTMLInputElement | null>(null);
const isDragging = ref(false);

function handleFile(file: File) {
    if (!file.type.startsWith('image/')) return;
    form.avatar = file;
    avatarPreview.value = URL.createObjectURL(file);
}

function onFileChange(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (file) handleFile(file);
}

function onDrop(event: DragEvent) {
    isDragging.value = false;
    const file = event.dataTransfer?.files?.[0];
    if (file) handleFile(file);
}

// ── Steps ────────────────────────────────────────────────────────────────────
const steps = [
    { id: 1, label: 'Photo' },
    { id: 2, label: 'Personal' },
    { id: 3, label: 'Address' },
];

const currentStep = ref(1);

const step1Valid = computed(() => true); // photo is optional — user can skip
const step2Valid = computed(() =>
    !!form.first_name.trim() &&
    !!form.last_name.trim() &&
    !!form.phone.trim() &&
    !!form.gender &&
    !!form.date_of_birth &&
    !!form.religion,
);

function canProceed() {
    if (currentStep.value === 1) return step1Valid.value;
    if (currentStep.value === 2) return step2Valid.value;
    return true;
}

function next() {
    if (canProceed()) currentStep.value++;
}

function prev() {
    if (currentStep.value > 1) currentStep.value--;
}

const submit = () => {
    form.post('/profile/complete', {
        forceFormData: true,
        preserveScroll: true,
        onError: () => {
            // Jump to the first step that has errors
            if (form.errors.avatar) { currentStep.value = 1; return; }
            const step2Fields = ['first_name','last_name','phone','gender','date_of_birth','religion'] as const;
            if (step2Fields.some((f) => form.errors[f])) { currentStep.value = 2; return; }
            currentStep.value = 3;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
};
</script>

<template>
    <Head title="Complete Your Profile" />

    <div class="min-h-screen bg-muted/40 py-10 px-4">
        <div class="mx-auto w-full max-w-xl">

            <!-- ── Page heading ────────────────────────────────────────── -->
            <div class="mb-8 text-center">
                <h1 class="text-2xl font-bold tracking-tight">
                    Welcome, {{ user.name ?? user.email }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Complete your profile in {{ steps.length }} quick steps before continuing.
                </p>
            </div>

            <!-- ── Step indicator ─────────────────────────────────────── -->
            <div class="mb-8 flex items-start justify-center">
                <template v-for="(step, i) in steps" :key="step.id">
                    <div class="flex flex-col items-center gap-1.5">
                        <!-- Circle -->
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-full border-2 text-sm font-semibold transition-all duration-200"
                            :class="{
                                'border-primary bg-primary text-primary-foreground': currentStep > step.id,
                                'border-primary bg-background text-primary ring-4 ring-primary/15': currentStep === step.id,
                                'border-muted-foreground/30 bg-background text-muted-foreground/40': currentStep < step.id,
                            }"
                        >
                            <Check v-if="currentStep > step.id" class="h-4 w-4" />
                            <span v-else>{{ step.id }}</span>
                        </div>
                        <!-- Label -->
                        <span
                            class="text-xs font-medium transition-colors"
                            :class="currentStep >= step.id ? 'text-foreground' : 'text-muted-foreground/50'"
                        >
                            {{ step.label }}
                        </span>
                    </div>
                    <!-- Connector line -->
                    <div
                        v-if="i < steps.length - 1"
                        class="mx-2 mt-4 h-px w-20 shrink-0 transition-colors duration-200"
                        :class="currentStep > step.id ? 'bg-primary' : 'bg-muted-foreground/20'"
                    />
                </template>
            </div>

            <Card>
                <CardContent class="pt-6">
                    <form @submit.prevent="submit" class="flex flex-col gap-6">

                        <!-- ════════════════════════════════════════════════ -->
                        <!-- Step 1 — Passport / Profile Photo               -->
                        <!-- ════════════════════════════════════════════════ -->
                        <div v-if="currentStep === 1" class="flex flex-col items-center gap-6">
                            <div class="text-center">
                                <p class="text-base font-semibold">Passport / Profile Photo</p>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    Upload a clear, recent photo of your face (passport-style).
                                </p>
                            </div>

                            <!-- Drop / tap zone -->
                            <div
                                class="relative flex w-full flex-col items-center justify-center gap-4 rounded-xl border-2 border-dashed p-8 transition-colors"
                                :class="isDragging
                                    ? 'border-primary bg-primary/5'
                                    : 'border-muted-foreground/25 hover:border-primary/60 hover:bg-muted/30'"
                                @dragover.prevent="isDragging = true"
                                @dragleave.prevent="isDragging = false"
                                @drop.prevent="onDrop"
                            >
                                <!-- With preview -->
                                <template v-if="avatarPreview">
                                    <img
                                        :src="avatarPreview"
                                        alt="Preview"
                                        class="h-36 w-36 rounded-full object-cover ring-4 ring-primary/20"
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="mt-1"
                                        @click="fileInput?.click()"
                                    >
                                        <Upload class="mr-2 h-4 w-4" />
                                        Change photo
                                    </Button>
                                </template>

                                <!-- Without preview -->
                                <template v-else>
                                    <Avatar class="h-24 w-24 text-2xl">
                                        <AvatarFallback class="bg-muted text-2xl font-semibold">
                                            {{ getInitials(user.name ?? user.email) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div class="text-center text-muted-foreground">
                                        <p class="hidden text-xs sm:block">JPG, PNG or WEBP · max 2 MB · drag &amp; drop or tap below</p>
                                        <p class="text-xs sm:hidden">JPG, PNG or WEBP · max 2 MB</p>
                                    </div>
                                    <!-- Explicit upload button — best for mobile touch -->
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="fileInput?.click()"
                                    >
                                        <Upload class="mr-2 h-4 w-4" />
                                        Select photo
                                    </Button>
                                </template>

                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="hidden"
                                    @change="onFileChange"
                                />
                            </div>

                            <p class="text-center text-xs text-muted-foreground">
                                Photo is optional — you can add it later from your profile settings.
                            </p>

                            <InputError :message="form.errors.avatar" />
                        </div>

                        <!-- ════════════════════════════════════════════════ -->
                        <!-- Step 2 — Personal details                       -->
                        <!-- ════════════════════════════════════════════════ -->
                        <div v-if="currentStep === 2" class="flex flex-col gap-5">
                            <p class="text-xs text-muted-foreground">
                                Fields marked <span class="text-destructive font-medium">*</span> are required.
                            </p>

                            <!-- Full name -->
                            <div>
                                <p class="mb-3 text-sm font-semibold">Full name</p>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="first_name">
                                            First name <span class="text-destructive">*</span>
                                        </Label>
                                        <Input
                                            id="first_name"
                                            v-model="form.first_name"
                                            required
                                            placeholder="First name"
                                            autocomplete="given-name"
                                        />
                                        <InputError :message="form.errors.first_name" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="last_name">
                                            Last name <span class="text-destructive">*</span>
                                        </Label>
                                        <Input
                                            id="last_name"
                                            v-model="form.last_name"
                                            required
                                            placeholder="Last name"
                                            autocomplete="family-name"
                                        />
                                        <InputError :message="form.errors.last_name" />
                                    </div>
                                </div>
                            </div>

                            <!-- Contact & identity -->
                            <div>
                                <p class="mb-3 text-sm font-semibold">Contact &amp; identity</p>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="phone">
                                            Phone number <span class="text-destructive">*</span>
                                        </Label>
                                        <Input
                                            id="phone"
                                            v-model="form.phone"
                                            type="tel"
                                            required
                                            placeholder="+1 (555) 123-4567"
                                            autocomplete="tel"
                                        />
                                        <InputError :message="form.errors.phone" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="gender">
                                            Gender <span class="text-destructive">*</span>
                                        </Label>
                                        <Select
                                            :model-value="form.gender"
                                            @update:model-value="(v) => (form.gender = String(v ?? ''))"
                                        >
                                            <SelectTrigger id="gender">
                                                <SelectValue placeholder="Select gender" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="male">Male</SelectItem>
                                                <SelectItem value="female">Female</SelectItem>
                                                <SelectItem value="other">Other</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <InputError :message="form.errors.gender" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="date_of_birth">
                                            Date of birth <span class="text-destructive">*</span>
                                        </Label>
                                        <Input
                                            id="date_of_birth"
                                            v-model="form.date_of_birth"
                                            type="date"
                                            required
                                        />
                                        <InputError :message="form.errors.date_of_birth" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="religion">
                                            Religion <span class="text-destructive">*</span>
                                        </Label>
                                        <Select
                                            :model-value="form.religion"
                                            @update:model-value="(v) => (form.religion = String(v ?? ''))"
                                        >
                                            <SelectTrigger id="religion">
                                                <SelectValue placeholder="Select religion" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="opt in religionOptions"
                                                    :key="opt.value"
                                                    :value="opt.value"
                                                >
                                                    {{ opt.label }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <InputError :message="form.errors.religion" />
                                    </div>
                                </div>
                            </div>

                            <Alert>
                                <Info class="h-4 w-4" />
                                <AlertDescription>
                                    The <span class="font-medium">full date of birth</span> of active staff and students
                                    is visible to school administrators. For all other users, only the
                                    <span class="font-medium">day and month</span> of birth are shown — the
                                    <span class="font-medium">year</span> is kept strictly confidential.
                                </AlertDescription>
                            </Alert>
                        </div>

                        <!-- ════════════════════════════════════════════════ -->
                        <!-- Step 3 — Address                                -->
                        <!-- ════════════════════════════════════════════════ -->
                        <div v-if="currentStep === 3" class="flex flex-col gap-4">
                            <p class="text-xs text-muted-foreground">
                                Fields marked <span class="text-destructive font-medium">*</span> are required.
                            </p>

                            <div class="grid gap-2">
                                <Label for="address">
                                    Street address <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="address"
                                    v-model="form.address"
                                    required
                                    placeholder="123 Main St"
                                    autocomplete="street-address"
                                />
                                <InputError :message="form.errors.address" />
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="city">
                                        City <span class="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="city"
                                        v-model="form.city"
                                        required
                                        placeholder="City"
                                        autocomplete="address-level2"
                                    />
                                    <InputError :message="form.errors.city" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="state">
                                        State / Province <span class="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="state"
                                        v-model="form.state"
                                        required
                                        placeholder="State"
                                        autocomplete="address-level1"
                                    />
                                    <InputError :message="form.errors.state" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="country">
                                        Country <span class="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="country"
                                        v-model="form.country"
                                        required
                                        placeholder="Country"
                                        autocomplete="country-name"
                                    />
                                    <InputError :message="form.errors.country" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="postal_code">Postal code</Label>
                                    <Input
                                        id="postal_code"
                                        v-model="form.postal_code"
                                        placeholder="Postal / ZIP code (optional)"
                                        autocomplete="postal-code"
                                    />
                                    <InputError :message="form.errors.postal_code" />
                                </div>
                            </div>
                        </div>

                        <!-- ── Navigation ─────────────────────────────────── -->
                        <div
                            class="flex items-center gap-3 pt-2"
                            :class="currentStep > 1 ? 'justify-between' : 'justify-end'"
                        >
                            <Button
                                v-if="currentStep > 1"
                                type="button"
                                variant="outline"
                                @click="prev"
                            >
                                Back
                            </Button>

                            <Button
                                v-if="currentStep < steps.length"
                                type="button"
                                class="min-w-24"
                                :disabled="!canProceed()"
                                @click="next"
                            >
                                Next
                            </Button>

                            <Button
                                v-if="currentStep === steps.length"
                                type="submit"
                                class="min-w-36"
                                :disabled="form.processing"
                            >
                                {{ form.processing ? 'Saving…' : 'Complete profile' }}
                            </Button>
                        </div>

                    </form>
                </CardContent>
            </Card>

        </div>
    </div>
</template>

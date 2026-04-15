<script setup lang="ts">
import { watch } from 'vue';
import { update } from '@/routes/school/profile';
import { send } from '@/routes/verification';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Separator } from '@/components/ui/separator';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/SchoolLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface Profile {
    id?: number;
    first_name?: string;
    last_name?: string;
    other_names?: string;
    bio?: string;
    phone?: string;
    address?: string;
    city?: string;
    state?: string;
    country?: string;
    postal_code?: string;
    date_of_birth?: string;
    gender?: string;
    religion?: string;
}

interface Props {
    mustVerifyEmail: boolean;
    status?: string;
    profile?: Profile | null;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Profile settings', href: update.url() },
];

const page = usePage();
const user = page.props.auth.user as any;

const form = useForm({
    name:           user.name ?? '',
    first_name:     props.profile?.first_name ?? '',
    last_name:      props.profile?.last_name ?? '',
    other_names:    props.profile?.other_names ?? '',
    bio:            props.profile?.bio ?? '',
    phone:          props.profile?.phone ?? '',
    address:        props.profile?.address ?? '',
    city:           props.profile?.city ?? '',
    state:          props.profile?.state ?? '',
    country:        props.profile?.country ?? '',
    postal_code:    props.profile?.postal_code ?? '',
    date_of_birth:  props.profile?.date_of_birth ? (props.profile.date_of_birth as string).substring(0, 10) : '',
    gender:         props.profile?.gender ?? '',
    religion:       props.profile?.religion ?? '',
});

watch(
    () => [form.first_name, form.last_name],
    ([first, last]) => {
        form.name = [first, last].filter(Boolean).join(' ');
    },
);

const submit = () => {
    form.patch(update.url(), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Profile settings" />

        <SettingsLayout>
            <form @submit.prevent="submit" class="flex flex-col space-y-6 max-w-xl">

                <!-- Account info -->
                <HeadingSmall
                    title="Account information"
                    description="Update your display name"
                />

                <div class="grid gap-2">
                    <Label for="name">Display name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        required
                        autocomplete="name"
                        placeholder="Full name"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        :model-value="user.email"
                        type="email"
                        disabled
                        class="cursor-not-allowed opacity-60"
                    />
                    <p class="text-xs text-muted-foreground">Your email address cannot be changed here.</p>
                </div>

                <Separator />

                <!-- Name details -->
                <HeadingSmall
                    title="Name details"
                    description="Your legal name as it appears on official documents"
                />

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="first_name">First name</Label>
                        <Input
                            id="first_name"
                            v-model="form.first_name"
                            placeholder="First name"
                        />
                        <InputError :message="form.errors.first_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="last_name">Last name</Label>
                        <Input
                            id="last_name"
                            v-model="form.last_name"
                            placeholder="Last name"
                        />
                        <InputError :message="form.errors.last_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="other_names">Other names</Label>
                        <Input
                            id="other_names"
                            v-model="form.other_names"
                            placeholder="Middle / other names"
                        />
                        <InputError :message="form.errors.other_names" />
                    </div>
                </div>

                <Separator />

                <!-- Extended profile -->
                <HeadingSmall
                    title="Extended profile"
                    description="Additional contact and personal details"
                />

                <div class="grid gap-2">
                    <Label for="bio">Bio</Label>
                    <Textarea
                        id="bio"
                        v-model="form.bio"
                        placeholder="Tell us about yourself..."
                        class="min-h-24"
                    />
                    <InputError :message="form.errors.bio" />
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="phone">Phone number</Label>
                        <Input
                            id="phone"
                            v-model="form.phone"
                            type="tel"
                            placeholder="+1 (555) 123-4567"
                        />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="date_of_birth">Date of birth</Label>
                        <Input
                            id="date_of_birth"
                            v-model="form.date_of_birth"
                            type="date"
                        />
                        <InputError :message="form.errors.date_of_birth" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="gender">Gender</Label>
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
                                <SelectItem value="prefer_not_to_say">Prefer not to say</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.gender" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="religion">Religion</Label>
                        <Input
                            id="religion"
                            v-model="form.religion"
                            placeholder="e.g. Christianity, Islam…"
                        />
                        <InputError :message="form.errors.religion" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="address">Address</Label>
                    <Input
                        id="address"
                        v-model="form.address"
                        placeholder="123 Main St"
                    />
                    <InputError :message="form.errors.address" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="city">City</Label>
                        <Input id="city" v-model="form.city" placeholder="New York" />
                        <InputError :message="form.errors.city" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="state">State / Province</Label>
                        <Input id="state" v-model="form.state" placeholder="NY" />
                        <InputError :message="form.errors.state" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="country">Country</Label>
                        <Input id="country" v-model="form.country" placeholder="United States" />
                        <InputError :message="form.errors.country" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="postal_code">Postal code</Label>
                        <Input id="postal_code" v-model="form.postal_code" placeholder="10001" />
                        <InputError :message="form.errors.postal_code" />
                    </div>
                </div>

                <!-- Email verification notice (read-only) -->
                <div v-if="mustVerifyEmail && !user.email_verified_at">
                    <p class="text-sm text-muted-foreground">
                        Your email address is unverified.
                        <Link
                            :href="send()"
                            as="button"
                            class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                        >
                            Click here to resend the verification email.
                        </Link>
                    </p>
                    <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                        A new verification link has been sent to your email address.
                    </div>
                </div>

                <!-- Single save button -->
                <div class="flex items-center justify-end gap-4">
                    <Transition
                        enter-active-class="transition ease-in-out"
                        enter-from-class="opacity-0"
                        leave-active-class="transition ease-in-out"
                        leave-to-class="opacity-0"
                    >
                        <p v-show="form.recentlySuccessful" class="text-sm text-neutral-600">Saved.</p>
                    </Transition>
                    <Button type="submit" class="px-8" :disabled="form.processing" data-test="update-profile-button">
                        Save
                    </Button>
                </div>
            </form>

        </SettingsLayout>
    </AppLayout>
</template>

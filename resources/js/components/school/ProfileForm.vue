<script setup lang="ts">
import { ref } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { useToast } from '@/composables/useToast';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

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

interface Props {
    profile?: Profile | null;
    userId: number;
    open: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const toast = useToast();
const isSubmitting = ref(false);

const profileData = ref({
    bio: props.profile?.bio || '',
    phone: props.profile?.phone || '',
    address: props.profile?.address || '',
    city: props.profile?.city || '',
    state: props.profile?.state || '',
    country: props.profile?.country || '',
    postal_code: props.profile?.postal_code || '',
    date_of_birth: props.profile?.date_of_birth || '',
    avatar: props.profile?.avatar || '',
});

const errors = ref<Record<string, string>>({});

const resetForm = () => {
    profileData.value = {
        bio: props.profile?.bio || '',
        phone: props.profile?.phone || '',
        address: props.profile?.address || '',
        city: props.profile?.city || '',
        state: props.profile?.state || '',
        country: props.profile?.country || '',
        postal_code: props.profile?.postal_code || '',
        date_of_birth: props.profile?.date_of_birth || '',
        avatar: props.profile?.avatar || '',
    };
    errors.value = {};
};

const closeDialog = () => {
    emit('update:open', false);
};

const submitProfile = async () => {
    isSubmitting.value = true;
    errors.value = {};

    const url = props.profile?.id
        ? `/api/users/${props.userId}/profiles/${props.profile.id}`
        : `/api/users/${props.userId}/profiles`;

    const method = props.profile?.id ? 'put' : 'post';

    try {
        await axios[method](url, profileData.value);
        closeDialog();
        toast.success('Profile updated successfully');
        // Reload the current page to refresh the profile data
        router.reload({ only: ['user'] });
    } catch (error: any) {
        if (error.response?.data?.errors) {
            errors.value = error.response.data.errors;
        }
        toast.error('Failed to update profile. Please check the form.');
    } finally {
        isSubmitting.value = false;
    }
};
</script>

<template>
    <Dialog :open="open" @update:open="(val) => { emit('update:open', val); if (!val) resetForm(); }">
        <DialogScrollContent class="max-h-[90vh] max-w-2xl overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Edit Profile</DialogTitle>
                <DialogDescription>
                    Update your profile information
                </DialogDescription>
            </DialogHeader>
            <div class="space-y-6 py-4">
                <!-- Bio -->
                <div class="space-y-2">
                    <Label for="bio">Bio</Label>
                    <Textarea
                        id="bio"
                        v-model="profileData.bio"
                        placeholder="Tell us about yourself..."
                        class="min-h-24"
                        :class="{ 'border-destructive': errors?.bio }"
                    />
                    <p v-if="errors?.bio" class="text-sm text-destructive">
                        {{ errors.bio }}
                    </p>
                </div>

                <!-- Phone -->
                <div class="space-y-2">
                    <Label for="phone">Phone Number</Label>
                    <Input
                        id="phone"
                        v-model="profileData.phone"
                        type="tel"
                        placeholder="+1 (555) 123-4567"
                        :class="{ 'border-destructive': errors?.phone }"
                    />
                    <p v-if="errors?.phone" class="text-sm text-destructive">
                        {{ errors.phone }}
                    </p>
                </div>

                <!-- Date of Birth -->
                <div class="space-y-2">
                    <Label for="date_of_birth">Date of Birth</Label>
                    <Input
                        id="date_of_birth"
                        v-model="profileData.date_of_birth"
                        type="date"
                        :class="{ 'border-destructive': errors?.date_of_birth }"
                    />
                    <p v-if="errors?.date_of_birth" class="text-sm text-destructive">
                        {{ errors.date_of_birth }}
                    </p>
                </div>

                <!-- Address -->
                <div class="space-y-2">
                    <Label for="address">Address</Label>
                    <Input
                        id="address"
                        v-model="profileData.address"
                        type="text"
                        placeholder="123 Main St"
                        :class="{ 'border-destructive': errors?.address }"
                    />
                    <p v-if="errors?.address" class="text-sm text-destructive">
                        {{ errors.address }}
                    </p>
                </div>

                <!-- City, State -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="city">City</Label>
                        <Input
                            id="city"
                            v-model="profileData.city"
                            type="text"
                            placeholder="New York"
                            :class="{ 'border-destructive': errors?.city }"
                        />
                        <p v-if="errors?.city" class="text-sm text-destructive">
                            {{ errors.city }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="state">State / Province</Label>
                        <Input
                            id="state"
                            v-model="profileData.state"
                            type="text"
                            placeholder="NY"
                            :class="{ 'border-destructive': errors?.state }"
                        />
                        <p v-if="errors?.state" class="text-sm text-destructive">
                            {{ errors.state }}
                        </p>
                    </div>
                </div>

                <!-- Country, Postal Code -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="country">Country</Label>
                        <Input
                            id="country"
                            v-model="profileData.country"
                            type="text"
                            placeholder="United States"
                            :class="{ 'border-destructive': errors?.country }"
                        />
                        <p v-if="errors?.country" class="text-sm text-destructive">
                            {{ errors.country }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="postal_code">Postal Code</Label>
                        <Input
                            id="postal_code"
                            v-model="profileData.postal_code"
                            type="text"
                            placeholder="10001"
                            :class="{ 'border-destructive': errors?.postal_code }"
                        />
                        <p v-if="errors?.postal_code" class="text-sm text-destructive">
                            {{ errors.postal_code }}
                        </p>
                    </div>
                </div>

                <!-- Avatar URL -->
                <div class="space-y-2">
                    <Label for="avatar">Avatar URL</Label>
                    <Input
                        id="avatar"
                        v-model="profileData.avatar"
                        type="url"
                        placeholder="https://example.com/avatar.jpg"
                        :class="{ 'border-destructive': errors?.avatar }"
                    />
                    <p v-if="errors?.avatar" class="text-sm text-destructive">
                        {{ errors.avatar }}
                    </p>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <Button variant="outline" @click="closeDialog" :disabled="isSubmitting">
                    Cancel
                </Button>
                <Button @click="submitProfile" :disabled="isSubmitting">
                    <span v-if="isSubmitting" class="mr-2">
                        <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                    </span>
                    Save Changes
                </Button>
            </div>
        </DialogScrollContent>
    </Dialog>
</template>

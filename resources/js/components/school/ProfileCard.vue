<script setup lang="ts">
import { computed, ref } from 'vue';
import { CalendarIcon, EditIcon, MapPinIcon, PhoneIcon, UserIcon } from 'lucide-vue-next';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import ProfileForm from '@/components/school/ProfileForm.vue';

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
    readonly?: boolean;
}

const props = defineProps<Props>();

const isDialogOpen = ref(false);

const formatDate = (date?: string) => {
    if (!date) return null;
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

const fullAddress = computed(() => {
    if (!props.profile) return null;
    const parts = [
        props.profile.address,
        props.profile.city,
        props.profile.state,
        props.profile.postal_code,
        props.profile.country,
    ].filter(Boolean);
    return parts.length > 0 ? parts.join(', ') : null;
});

const hasProfileData = computed(() => {
    return props.profile && (
        props.profile.bio ||
        props.profile.phone ||
        fullAddress.value ||
        props.profile.date_of_birth
    );
});

const openDialog = () => {
    isDialogOpen.value = true;
};
</script>

<template>
    <Card v-if="hasProfileData">
        <CardHeader>
            <div class="flex items-center justify-between">
                <div>
                    <CardTitle>Profile Information</CardTitle>
                    <CardDescription>Additional user details</CardDescription>
                </div>
                <Button v-if="!readonly" variant="ghost" size="icon" @click="openDialog">
                    <EditIcon class="h-4 w-4" />
                </Button>
            </div>
        </CardHeader>
        <CardContent class="space-y-4">
            <div v-if="profile?.bio">
                <div class="flex items-start gap-2">
                    <UserIcon class="mt-1 h-4 w-4 text-muted-foreground" />
                    <div class="flex-1">
                        <Label class="text-sm font-medium text-muted-foreground">Bio</Label>
                        <p class="mt-1 text-sm">{{ profile.bio }}</p>
                    </div>
                </div>
            </div>

            <div v-if="profile?.phone" class="flex items-start gap-2">
                <PhoneIcon class="mt-1 h-4 w-4 text-muted-foreground" />
                <div class="flex-1">
                    <Label class="text-sm font-medium text-muted-foreground">Phone</Label>
                    <p class="mt-1 text-sm">{{ profile.phone }}</p>
                </div>
            </div>

            <div v-if="fullAddress" class="flex items-start gap-2">
                <MapPinIcon class="mt-1 h-4 w-4 text-muted-foreground" />
                <div class="flex-1">
                    <Label class="text-sm font-medium text-muted-foreground">Address</Label>
                    <p class="mt-1 text-sm">{{ fullAddress }}</p>
                </div>
            </div>

            <div v-if="profile?.date_of_birth" class="flex items-start gap-2">
                <CalendarIcon class="mt-1 h-4 w-4 text-muted-foreground" />
                <div class="flex-1">
                    <Label class="text-sm font-medium text-muted-foreground">Date of Birth</Label>
                    <p class="mt-1 text-sm">{{ formatDate(profile.date_of_birth) }}</p>
                </div>
            </div>
        </CardContent>
    </Card>

    <Card v-else>
        <CardHeader>
            <div class="flex items-center justify-between">
                <div>
                    <CardTitle>Profile Information</CardTitle>
                    <CardDescription>Additional user details</CardDescription>
                </div>
                <Button v-if="!readonly" variant="ghost" size="icon" @click="openDialog">
                    <EditIcon class="h-4 w-4" />
                </Button>
            </div>
        </CardHeader>
        <CardContent>
            <div class="py-8 text-center">
                <UserIcon class="mx-auto h-12 w-12 text-muted-foreground/50" />
                <p class="mt-2 text-sm text-muted-foreground">
                    No additional profile information available
                </p>
                <Button v-if="!readonly" variant="outline" size="sm" class="mt-4" @click="openDialog">
                    Add Profile Information
                </Button>
            </div>
        </CardContent>
    </Card>

    <!-- Profile Form Dialog -->
    <ProfileForm 
        v-if="!readonly"
        v-model:open="isDialogOpen" 
        :profile="profile" 
        :user-id="userId" 
    />
</template>
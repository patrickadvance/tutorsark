<template>
    <PublicLayout title="School Invitation" max-width="max-w-md">
        <div class="flex justify-center">
        <Card class="w-full max-w-md">
            <CardHeader class="text-center">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
                    <Mail class="h-8 w-8 text-primary" />
                </div>
                <CardTitle class="text-2xl">School Invitation</CardTitle>
                <CardDescription>
                    You have been invited to join <strong>{{ schoolName }}</strong>.
                </CardDescription>
            </CardHeader>

            <CardContent class="space-y-4">
                <!-- Invitation info -->
                <div v-if="invitation" class="rounded-lg border bg-muted/30 p-4 space-y-2 text-sm">
                    <div class="flex items-center gap-2">
                        <span class="text-muted-foreground w-16 shrink-0">To:</span>
                        <span class="font-medium">{{ invitation.email }}</span>
                    </div>
                    <div v-if="invitation.name" class="flex items-center gap-2">
                        <span class="text-muted-foreground w-16 shrink-0">Name:</span>
                        <span>{{ invitation.name }}</span>
                    </div>
                    <div v-if="invitation.expires_at" class="flex items-center gap-2">
                        <span class="text-muted-foreground w-16 shrink-0">Expires:</span>
                        <span :class="{ 'text-destructive font-medium': expired }">
                            {{ formatDate(invitation.expires_at) }}
                        </span>
                    </div>
                    <div v-if="invitation.message" class="pt-2 border-t">
                        <p class="text-muted-foreground text-xs mb-1">Personal message:</p>
                        <p class="italic">{{ invitation.message }}</p>
                    </div>
                </div>

                <!-- Already handled statuses -->
                <template v-if="invitation?.status === 'accepted'">
                    <div class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 dark:bg-green-950/20 p-4">
                        <CheckCircle class="h-5 w-5 text-green-600 shrink-0" />
                        <p class="text-sm text-green-700 dark:text-green-400">This invitation has already been accepted.</p>
                    </div>
                </template>

                <template v-else-if="invitation?.status === 'declined'">
                    <div class="flex items-center gap-3 rounded-lg border border-muted p-4 bg-muted/30">
                        <XCircle class="h-5 w-5 text-muted-foreground shrink-0" />
                        <p class="text-sm text-muted-foreground">This invitation has been declined.</p>
                    </div>
                </template>

                <template v-else-if="invitation?.status === 'cancelled'">
                    <div class="flex items-start gap-3 rounded-lg border border-orange-200 bg-orange-50 dark:bg-orange-950/20 p-4">
                        <Ban class="h-5 w-5 text-orange-600 shrink-0 mt-0.5" />
                        <div>
                            <p class="text-sm font-medium text-orange-700 dark:text-orange-400">This invitation has been cancelled.</p>
                            <p v-if="invitation.status_at" class="text-xs text-orange-600/80 dark:text-orange-500 mt-1">
                                Cancelled on {{ formatDate(invitation.status_at) }}
                            </p>
                        </div>
                    </div>
                </template>

                <template v-else-if="!invitation">
                    <div class="flex items-center gap-3 rounded-lg border border-muted p-4 bg-muted/30">
                        <XCircle class="h-5 w-5 text-muted-foreground shrink-0" />
                        <p class="text-sm text-muted-foreground">This invitation is no longer valid.</p>
                    </div>
                </template>

                <!-- Expired -->
                <template v-else-if="expired">
                    <div class="flex items-center gap-3 rounded-lg border border-orange-200 bg-orange-50 dark:bg-orange-950/20 p-4">
                        <Clock class="h-5 w-5 text-orange-600 shrink-0" />
                        <p class="text-sm text-orange-700 dark:text-orange-400">This invitation has expired. Please ask the school administrator to send a new invitation.</p>
                    </div>
                </template>

                <!-- Pending invitation actions -->
                <template v-else-if="invitation?.status === 'pending'">
                    <!-- Not logged in -->
                    <template v-if="!auth">
                        <!-- New user: show registration form -->
                        <template v-if="!isRegistered">
                            <div class="flex items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 dark:bg-blue-950/20 p-4">
                                <UserPlus class="h-5 w-5 text-blue-600 shrink-0" />
                                <p class="text-sm text-blue-700 dark:text-blue-400">
                                    Create a free account to join <strong>{{ schoolName }}</strong>.
                                </p>
                            </div>

                            <div v-if="flash.error" class="flex items-center gap-3 rounded-lg border border-destructive/20 bg-destructive/5 p-3">
                                <AlertCircle class="h-4 w-4 text-destructive shrink-0" />
                                <p class="text-sm text-destructive">{{ flash.error }}</p>
                            </div>

                            <form @submit.prevent="createAccount" class="space-y-3">
                                <div>
                                    <label class="text-sm font-medium" for="reg-name">Full Name</label>
                                    <Input
                                        id="reg-name"
                                        v-model="regForm.name"
                                        type="text"
                                        placeholder="Your full name"
                                        required
                                        class="mt-1"
                                    />
                                    <p v-if="regErrors.name" class="text-xs text-destructive mt-1">{{ regErrors.name }}</p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium" for="reg-password">Password</label>
                                    <Input
                                        id="reg-password"
                                        v-model="regForm.password"
                                        type="password"
                                        placeholder="Choose a password (min. 8 characters)"
                                        required
                                        class="mt-1"
                                    />
                                    <p v-if="regErrors.password" class="text-xs text-destructive mt-1">{{ regErrors.password }}</p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium" for="reg-confirm">Confirm Password</label>
                                    <Input
                                        id="reg-confirm"
                                        v-model="regForm.password_confirmation"
                                        type="password"
                                        placeholder="Repeat password"
                                        required
                                        class="mt-1"
                                    />
                                </div>
                                <Button type="submit" class="w-full" :disabled="registering">
                                    <span v-if="registering" class="mr-2">
                                        <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                                    </span>
                                    <UserPlus v-else class="mr-2 h-4 w-4" />
                                    Create Account &amp; Join School
                                </Button>
                            </form>

                            <p class="text-xs text-center text-muted-foreground">
                                Already have an account?
                                <a :href="`/login?redirect=${currentUrl}`" class="underline">Log in instead</a>
                            </p>
                        </template>

                        <!-- Existing user: show login button -->
                        <template v-else>
                            <div class="flex items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 dark:bg-blue-950/20 p-4">
                                <LogIn class="h-5 w-5 text-blue-600 shrink-0" />
                                <p class="text-sm text-blue-700 dark:text-blue-400">
                                    Please log in with <strong>{{ invitation.email }}</strong> to accept this invitation.
                                </p>
                            </div>
                            <Button class="w-full" as="a" :href="`/login?redirect=${currentUrl}`">
                                <LogIn class="mr-2 h-4 w-4" />
                                Log In to Accept
                            </Button>
                        </template>
                    </template>

                    <!-- Logged in with wrong email -->
                    <template v-else-if="auth.email.toLowerCase() !== invitation.email.toLowerCase()">
                        <div class="flex items-center gap-3 rounded-lg border border-orange-200 bg-orange-50 dark:bg-orange-950/20 p-4">
                            <AlertCircle class="h-5 w-5 text-orange-600 shrink-0" />
                            <div class="text-sm text-orange-700 dark:text-orange-400">
                                <p>You are logged in as <strong>{{ auth.email }}</strong>.</p>
                                <p class="mt-1">This invitation was sent to <strong>{{ invitation.email }}</strong>. Please log in with the correct account.</p>
                            </div>
                        </div>
                    </template>

                    <!-- Logged in with correct email — show accept/decline -->
                    <template v-else>
                        <p class="text-sm text-center text-muted-foreground">
                            Logged in as <strong>{{ auth.name }}</strong> ({{ auth.email }})
                        </p>

                        <!-- Flash messages -->
                        <div v-if="flash.success" class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 dark:bg-green-950/20 p-3">
                            <CheckCircle class="h-4 w-4 text-green-600 shrink-0" />
                            <p class="text-sm text-green-700 dark:text-green-400">{{ flash.success }}</p>
                        </div>
                        <div v-if="flash.error" class="flex items-center gap-3 rounded-lg border border-destructive/20 bg-destructive/5 p-3">
                            <AlertCircle class="h-4 w-4 text-destructive shrink-0" />
                            <p class="text-sm text-destructive">{{ flash.error }}</p>
                        </div>

                        <div class="flex gap-3">
                            <Button class="flex-1" @click="acceptInvitation" :disabled="accepting || declining">
                                <span v-if="accepting" class="mr-2">
                                    <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                                </span>
                                <CheckCircle v-else class="mr-2 h-4 w-4" />
                                Accept
                            </Button>
                            <Button variant="outline" class="flex-1" @click="declineInvitation" :disabled="accepting || declining">
                                <span v-if="declining" class="mr-2">
                                    <div class="h-4 w-4 animate-spin rounded-full border-b-2 border-current"></div>
                                </span>
                                <XCircle v-else class="mr-2 h-4 w-4" />
                                Decline
                            </Button>
                        </div>
                    </template>
                </template>
            </CardContent>
        </Card>
        </div>
    </PublicLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { accept, decline, register } from '@/routes/school/invitations';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { router, usePage } from '@inertiajs/vue3';
import { AlertCircle, Ban, CheckCircle, Clock, LogIn, Mail, UserPlus, XCircle } from 'lucide-vue-next';

interface FlashMessages {
    success?: string;
    error?: string;
    message?: string;
    status?: string;
}

interface Invitation {
    id: number;
    email: string;
    name: string | null;
    message: string | null;
    status: string;
    expires_at: string | null;
    status_at: string | null;
}

interface AuthUser {
    id: number;
    email: string;
    name: string;
}

interface Props {
    invitation: Invitation | null;
    expired: boolean;
    auth: AuthUser | null;
    schoolName: string;
    isRegistered: boolean;
}

const props = defineProps<Props>();

const flash = computed(() => (usePage().props.flash as FlashMessages) ?? {});

const accepting  = ref(false);
const declining  = ref(false);
const registering = ref(false);

const regForm = ref({
    name: props.invitation?.name ?? '',
    password: '',
    password_confirmation: '',
});

const regErrors = ref<Record<string, string>>({});

const token = computed(() => {
    const path = window.location.pathname;
    const parts = path.split('/');
    return parts[parts.indexOf('invitations') + 1] ?? '';
});

const currentUrl = computed(() => encodeURIComponent(window.location.href));

const acceptInvitation = (): void => {
    accepting.value = true;
    router.post(accept.url({ token: token.value }), {}, {
        onFinish: () => { accepting.value = false; },
    });
};

const declineInvitation = (): void => {
    declining.value = true;
    router.post(decline.url({ token: token.value }), {}, {
        onFinish: () => { declining.value = false; },
    });
};

const createAccount = (): void => {
    regErrors.value = {};
    registering.value = true;
    router.post(register.url({ token: token.value }), regForm.value, {
        onError: (errors) => { regErrors.value = errors; },
        onFinish: () => { registering.value = false; },
    });
};

const formatDate = (dateStr: string): string => {
    return new Date(dateStr).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
};
</script>

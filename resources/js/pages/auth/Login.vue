<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import SocialAuthLinks from '@/components/SocialAuthLinks.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { Form, Head, router } from '@inertiajs/vue3';
import { Eye, EyeOff, Link2, Lock, Mail } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const showPassword = ref(false);
const magicLinkProcessing = ref(false);

const sendMagicLink = () => {
    const emailInput = document.getElementById('email') as HTMLInputElement;
    const email = emailInput?.value;

    if (!email) {
        alert('Please enter your email address first');
        return;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Please enter a valid email address');
        return;
    }

    magicLinkProcessing.value = true;

    router.post(
        '/login/magic-link',
        { email },
        {
            preserveState: true,
            onError: (errors: any) => {
                if (errors.email) alert(errors.email);
            },
            onFinish: () => {
                magicLinkProcessing.value = false;
            },
        },
    );
};
</script>

<template>
    <AuthBase
        title="Welcome back"
        description="Sign in to your account to continue"
    >
        <Head title="Log in" />

        <div
            v-if="status"
            class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-center text-sm font-medium text-green-700 dark:border-green-800 dark:bg-green-950/50 dark:text-green-400"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-5">
                <!-- Email -->
                <div class="grid gap-1.5">
                    <Label for="email" class="flex items-center gap-1.5">
                        <Mail class="size-3.5 text-muted-foreground" />
                        Email address
                    </Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="errors.email" />
                </div>

                <!-- Password -->
                <div class="grid gap-1.5">
                    <div class="flex items-center justify-between">
                        <Label for="password" class="flex items-center gap-1.5">
                            <Lock class="size-3.5 text-muted-foreground" />
                            Password
                        </Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-xs"
                            :tabindex="5"
                        >
                            Forgot password?
                        </TextLink>
                    </div>
                    <div class="relative">
                        <Input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            class="pr-20"
                        />
                        <!-- Show/hide toggle -->
                        <button
                            type="button"
                            class="absolute right-9 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                            @click="showPassword = !showPassword"
                            tabindex="-1"
                        >
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                        <!-- Magic link button -->
                        <button
                            type="button"
                            title="Passwordless login"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                            @click="sendMagicLink"
                            :disabled="magicLinkProcessing"
                            tabindex="-1"
                        >
                            <Spinner v-if="magicLinkProcessing" class="h-4 w-4" />
                            <Link2 v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <InputError :message="errors.password" />
                </div>

                <!-- Remember me -->
                <Label for="remember" class="flex cursor-pointer items-center gap-2.5 text-sm text-muted-foreground hover:text-foreground transition-colors">
                    <Checkbox id="remember" name="remember" :tabindex="3" />
                    Remember me for 30 days
                </Label>

                <Button
                    type="submit"
                    class="w-full gap-2"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    <span v-else>Sign in</span>
                </Button>
            </div>

            <!-- Divider -->
            <div class="relative">
                <div class="absolute inset-0 flex items-center">
                    <span class="w-full border-t" />
                </div>
                <div class="relative flex justify-center text-xs uppercase">
                    <span class="bg-card px-2 text-muted-foreground">Or continue with</span>
                </div>
            </div>

            <SocialAuthLinks
                variant="login"
                :base-tab-index="6"
                :providers="['google', 'github', 'facebook', 'linkedin-openid', 'x']"
                :school-id="($page.props.school as any)?.id"
            />
        </Form>
    </AuthBase>
</template>


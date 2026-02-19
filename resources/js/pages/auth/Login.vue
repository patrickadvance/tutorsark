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
// import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { Form, Head, router } from '@inertiajs/vue3';
import { Link2, LoaderCircle } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const magicLinkProcessing = ref(false);

const sendMagicLink = () => {
    // Get the email value from the form input
    const emailInput = document.getElementById('email') as HTMLInputElement;
    const email = emailInput?.value;

    // Check if email is provided
    if (!email) {
        alert('Please enter your email address first');
        return;
    }

    // Check if email is valid
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Please enter a valid email address');
        return;
    }

    magicLinkProcessing.value = true;

    // Use Inertia router to make the request
    router.post(
        '/login/magic-link',
        { email: email },
        {
            preserveState: true,
            onSuccess: () => {
                console.log('Magic link sent successfully');
            },
            onError: (errors: any) => {
                console.error('Magic link error:', errors);
                if (errors.email) {
                    alert(errors.email);
                }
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
        title="Log in to your account"
        description="Enter your email and password below to log in"
    >
        <Head title="Log in" />

        <div
            v-if="status"
            class="mb-4 text-center text-sm font-medium text-green-600"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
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

                <div class="grid gap-2">
                    <Label for="password">Password</Label>

                    <div class="flex items-center justify-between gap-4">
                        <Input
                            id="password"
                            type="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Password"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            title="Passwordless login?"
                            @click="sendMagicLink"
                            :disabled="magicLinkProcessing"
                            class="inline-flex items-center text-muted-foreground transition-colors hover:text-foreground"
                        >
                            <Spinner
                                v-if="magicLinkProcessing"
                                class="h-4 w-4"
                            />
                            <Link2 v-else class="h-4 w-4" />
                        </Button>
                    </div>
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>Remember me</span>
                    </Label>

                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="5"
                    >
                        Forgot password?
                    </TextLink>
                </div>

                <Button
                    type="submit"
                    class="mt-4 w-full"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <LoaderCircle
                        v-if="processing"
                        class="h-4 w-4 animate-spin"
                    />
                    Log in
                </Button>
            </div>

            <div class="relative">
                <div class="absolute inset-0 flex items-center">
                    <span class="w-full border-t" />
                </div>
                <div class="relative flex justify-center text-xs uppercase">
                    <span class="bg-background px-2 text-muted-foreground"
                        >Or continue with</span
                    >
                </div>
            </div>

            <SocialAuthLinks 
                variant="login"
                :base-tab-index="6"
                :providers="['google', 'github', 'facebook','linkedin-openid', 'x']"
                :school-id="($page.props.school as any)?.id"
            />

            <!-- <div
                class="text-center text-sm text-muted-foreground"
                v-if="canRegister"
            >
                Don't have an account?
                <TextLink :href="register()" :tabindex="5">Sign up</TextLink>
            </div> -->
        </Form>
    </AuthBase>
</template>

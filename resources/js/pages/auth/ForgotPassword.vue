<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { email } from '@/routes/password';
import { Form, Head } from '@inertiajs/vue3';
import { Mail, Send } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();
</script>

<template>
    <AuthLayout
        title="Forgot password?"
        description="No worries — we'll email you a reset link"
    >
        <Head title="Forgot password" />

        <div
            v-if="status"
            class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-center text-sm font-medium text-green-700 dark:border-green-800 dark:bg-green-950/50 dark:text-green-400"
        >
            {{ status }}
        </div>

        <Form v-bind="email.form()" v-slot="{ errors, processing }" class="flex flex-col gap-5">
            <div class="grid gap-1.5">
                <Label for="email" class="flex items-center gap-1.5">
                    <Mail class="size-3.5 text-muted-foreground" />
                    Email address
                </Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    autofocus
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <Button
                class="w-full gap-2"
                :disabled="processing"
                data-test="email-password-reset-link-button"
            >
                <Spinner v-if="processing" />
                <template v-else>
                    <Send class="size-4" />
                    Send reset link
                </template>
            </Button>

            <div class="text-center text-sm text-muted-foreground">
                Remember your password?
                <TextLink :href="login()">Sign in</TextLink>
            </div>
        </Form>
    </AuthLayout>
</template>

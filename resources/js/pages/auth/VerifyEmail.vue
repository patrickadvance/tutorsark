<script setup lang="ts">
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import { Form, Head, router } from '@inertiajs/vue3';
import { LogOut, MailCheck, RefreshCw } from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';

defineProps<{
    status?: string;
}>();

let pollTimer: ReturnType<typeof setInterval>;

onMounted(() => {
    pollTimer = setInterval(() => {
        router.reload();
    }, 5000);
});

onUnmounted(() => {
    clearInterval(pollTimer);
});
</script>

<template>
    <AuthLayout
        title="Verify your email"
        description="Check your inbox and click the verification link we sent you."
    >
        <Head title="Email verification" />

        <!-- Icon banner -->
        <div class="flex flex-col items-center gap-3 rounded-xl border bg-muted/30 py-6 px-4 text-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
                <MailCheck class="size-7" />
            </div>
            <div class="space-y-1">
                <p class="text-sm font-medium text-foreground">Check your email</p>
                <p class="text-xs text-muted-foreground leading-relaxed">
                    We've sent a verification link to your inbox.<br />
                    Didn't receive it? Check your spam folder or resend below.
                </p>
            </div>
        </div>

        <div
            v-if="status === 'verification-link-sent'"
            class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-center text-sm font-medium text-green-700 dark:border-green-800 dark:bg-green-950/50 dark:text-green-400"
        >
            A new verification link has been sent to your email address.
        </div>

        <Form
            v-bind="send.form()"
            class="flex flex-col gap-4"
            v-slot="{ processing }"
        >
            <Button class="w-full gap-2" :disabled="processing">
                <Spinner v-if="processing" />
                <template v-else>
                    <RefreshCw class="size-4" />
                    Resend verification email
                </template>
            </Button>

            <TextLink
                :href="logout()"
                as="button"
                class="mx-auto flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground transition-colors"
            >
                <LogOut class="size-3.5" />
                Log out
            </TextLink>
        </Form>
    </AuthLayout>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { store } from '@/routes/password/confirm';
import { Form, Head } from '@inertiajs/vue3';
import { Eye, EyeOff, Lock, ShieldCheck } from 'lucide-vue-next';
import { ref } from 'vue';

const showPassword = ref(false);
</script>

<template>
    <AuthLayout
        title="Confirm your password"
        description="This is a secure area. Please confirm your password before continuing."
    >
        <Head title="Confirm password" />

        <Form
            v-bind="store.form()"
            reset-on-success
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <!-- Security notice -->
            <div class="flex items-start gap-3 rounded-xl border bg-muted/30 px-4 py-3">
                <ShieldCheck class="mt-0.5 size-4 shrink-0 text-primary" />
                <p class="text-sm text-muted-foreground leading-relaxed">
                    For your security, please re-enter your password to proceed.
                </p>
            </div>

            <div class="grid gap-1.5">
                <Label for="password" class="flex items-center gap-1.5">
                    <Lock class="size-3.5 text-muted-foreground" />
                    Password
                </Label>
                <div class="relative">
                    <Input
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        name="password"
                        required
                        autocomplete="current-password"
                        autofocus
                        placeholder="Enter your password"
                        class="pr-10"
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
                <InputError :message="errors.password" />
            </div>

            <Button
                class="w-full gap-2"
                :disabled="processing"
                data-test="confirm-password-button"
            >
                <Spinner v-if="processing" />
                <span v-else>Confirm Password</span>
            </Button>
        </Form>
    </AuthLayout>
</template>

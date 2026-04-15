<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PasswordStrengthBar from '@/components/PasswordStrengthBar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { update } from '@/routes/password';
import { Form, Head } from '@inertiajs/vue3';
import { Eye, EyeOff, Lock, Mail } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    token: string;
    email: string;
}>();

const inputEmail = ref(props.email);
const newPassword = ref('');
const showPassword = ref(false);
const showConfirmPassword = ref(false);
</script>

<template>
    <AuthLayout
        title="Reset your password"
        description="Enter a new password for your account"
    >
        <Head title="Reset password" />

        <Form
            v-bind="update.form()"
            :transform="(data) => ({ ...data, token, email })"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <!-- Email (read-only) -->
            <div class="grid gap-1.5">
                <Label for="email" class="flex items-center gap-1.5">
                    <Mail class="size-3.5 text-muted-foreground" />
                    Email
                </Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    v-model="inputEmail"
                    readonly
                    class="bg-muted/40 text-muted-foreground cursor-not-allowed"
                />
                <InputError :message="errors.email" />
            </div>

            <!-- New Password -->
            <div class="grid gap-1.5">
                <Label for="password" class="flex items-center gap-1.5">
                    <Lock class="size-3.5 text-muted-foreground" />
                    New Password
                </Label>
                <div class="relative">
                    <Input
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        name="password"
                        autocomplete="new-password"
                        autofocus
                        placeholder="Create a strong password"
                        class="pr-10"
                        v-model="newPassword"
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
                <PasswordStrengthBar :password="newPassword" />
                <InputError :message="errors.password" />
            </div>

            <!-- Confirm Password -->
            <div class="grid gap-1.5">
                <Label for="password_confirmation" class="flex items-center gap-1.5">
                    <Lock class="size-3.5 text-muted-foreground" />
                    Confirm Password
                </Label>
                <div class="relative">
                    <Input
                        id="password_confirmation"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        name="password_confirmation"
                        autocomplete="new-password"
                        placeholder="Re-enter your password"
                        class="pr-10"
                    />
                    <button
                        type="button"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                        @click="showConfirmPassword = !showConfirmPassword"
                        tabindex="-1"
                    >
                        <EyeOff v-if="showConfirmPassword" class="h-4 w-4" />
                        <Eye v-else class="h-4 w-4" />
                    </button>
                </div>
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="w-full gap-2"
                :disabled="processing"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" />
                <span v-else>Reset password</span>
            </Button>
        </Form>
    </AuthLayout>
</template>

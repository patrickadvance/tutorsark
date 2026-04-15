<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    PinInput,
    PinInputGroup,
    PinInputSlot,
} from '@/components/ui/pin-input';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { store } from '@/routes/two-factor/login';
import { Form, Head } from '@inertiajs/vue3';
import { KeyRound, ShieldCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AuthConfigContent {
    title: string;
    description: string;
    toggleText: string;
}

const authConfigContent = computed<AuthConfigContent>(() => {
    if (showRecoveryInput.value) {
        return {
            title: 'Recovery Code',
            description: 'Enter one of your emergency recovery codes to access your account.',
            toggleText: 'Use authentication code instead',
        };
    }

    return {
        title: 'Two-Factor Authentication',
        description: 'Enter the 6-digit code from your authenticator app.',
        toggleText: 'Use a recovery code instead',
    };
});

const showRecoveryInput = ref<boolean>(false);

const toggleRecoveryMode = (clearErrors: () => void): void => {
    showRecoveryInput.value = !showRecoveryInput.value;
    clearErrors();
    code.value = [];
};

const code = ref<number[]>([]);
const codeValue = computed<string>(() => code.value.join(''));
</script>

<template>
    <AuthLayout
        :title="authConfigContent.title"
        :description="authConfigContent.description"
    >
        <Head title="Two-Factor Authentication" />

        <div class="flex flex-col gap-5">
            <!-- OTP mode -->
            <template v-if="!showRecoveryInput">
                <Form
                    v-bind="store.form()"
                    class="flex flex-col gap-5"
                    reset-on-error
                    @error="code = []"
                    #default="{ errors, processing, clearErrors }"
                >
                    <!-- Icon banner -->
                    <div class="flex flex-col items-center gap-3 rounded-xl border bg-muted/30 py-5 px-4 text-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <ShieldCheck class="size-6" />
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Open your authenticator app and enter the 6-digit code shown for this account.
                        </p>
                    </div>

                    <input type="hidden" name="code" :value="codeValue" />

                    <div class="flex flex-col items-center gap-2">
                        <PinInput
                            id="otp"
                            placeholder="○"
                            v-model="code"
                            type="number"
                            otp
                        >
                            <PinInputGroup>
                                <PinInputSlot
                                    v-for="(id, index) in 6"
                                    :key="id"
                                    :index="index"
                                    :disabled="processing"
                                    autofocus
                                />
                            </PinInputGroup>
                        </PinInput>
                        <InputError :message="errors.code" />
                    </div>

                    <Button type="submit" class="w-full" :disabled="processing">
                        <Spinner v-if="processing" />
                        <span v-else>Verify</span>
                    </Button>

                    <div class="text-center text-sm text-muted-foreground">
                        <button
                            type="button"
                            class="text-primary underline underline-offset-4 hover:no-underline transition-all"
                            @click="() => toggleRecoveryMode(clearErrors)"
                        >
                            {{ authConfigContent.toggleText }}
                        </button>
                    </div>
                </Form>
            </template>

            <!-- Recovery code mode -->
            <template v-else>
                <Form
                    v-bind="store.form()"
                    class="flex flex-col gap-5"
                    reset-on-error
                    #default="{ errors, processing, clearErrors }"
                >
                    <!-- Icon banner -->
                    <div class="flex flex-col items-center gap-3 rounded-xl border bg-muted/30 py-5 px-4 text-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <KeyRound class="size-6" />
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Enter one of the recovery codes you saved when you set up two-factor authentication.
                        </p>
                    </div>

                    <div class="grid gap-1.5">
                        <Input
                            name="recovery_code"
                            type="text"
                            placeholder="e.g. abcd1-efgh2"
                            :autofocus="showRecoveryInput"
                            required
                            class="font-mono text-center tracking-widest"
                        />
                        <InputError :message="errors.recovery_code" />
                    </div>

                    <Button type="submit" class="w-full" :disabled="processing">
                        <Spinner v-if="processing" />
                        <span v-else>Verify</span>
                    </Button>

                    <div class="text-center text-sm text-muted-foreground">
                        <button
                            type="button"
                            class="text-primary underline underline-offset-4 hover:no-underline transition-all"
                            @click="() => toggleRecoveryMode(clearErrors)"
                        >
                            {{ authConfigContent.toggleText }}
                        </button>
                    </div>
                </Form>
            </template>
        </div>
    </AuthLayout>
</template>

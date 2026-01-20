<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Monitor, Smartphone, Tv } from 'lucide-vue-next';
import { ref } from 'vue';
import passport from '@/routes/passport';

const userCode = ref('');
const isLoading = ref(false);

const handleSubmit = () => {
    if (!userCode.value.trim()) {
        return;
    }

    isLoading.value = true;

    // Navigate to the device authorization page with the user code
    router.get(
        passport.device.authorizations.authorize.url({
            query: {
                user_code: userCode.value.trim(),
            },
        }),
        {},
        {
            onFinish: () => {
                isLoading.value = false;
            },
        },
    );
};

const formatUserCode = (value: string) => {
    // Remove any non-alphanumeric characters and convert to uppercase
    const cleaned = value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
    // Add hyphens every 4 characters for better readability
    return cleaned.replace(/(.{4})(?=.)/g, '$1-');
};

const onUserCodeInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const formatted = formatUserCode(target.value);
    userCode.value = formatted;
};
</script>

<template>
    <AuthBase title="Device Authorization" description="Enter the code displayed on your device to continue">
        <Head title="Device Authorization" />

        <div class="mx-auto w-full max-w-md">
            <Card>
                <CardHeader class="space-y-4 text-center">
                    <div class="flex justify-center">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
                            <Monitor class="h-8 w-8 text-primary" />
                        </div>
                    </div>
                    <div>
                        <CardTitle class="text-xl">Device Authorization</CardTitle>
                        <CardDescription> Enter the code displayed on your device to authorize access </CardDescription>
                    </div>
                </CardHeader>

                <CardContent class="space-y-6">
                    <!-- Device Icons -->
                    <div class="flex justify-center space-x-8">
                        <div class="flex flex-col items-center space-y-2">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-muted">
                                <Tv class="h-6 w-6 text-muted-foreground" />
                            </div>
                            <span class="text-xs text-muted-foreground">Smart TV</span>
                        </div>
                        <div class="flex flex-col items-center space-y-2">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-muted">
                                <Monitor class="h-6 w-6 text-muted-foreground" />
                            </div>
                            <span class="text-xs text-muted-foreground">Console</span>
                        </div>
                        <div class="flex flex-col items-center space-y-2">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-muted">
                                <Smartphone class="h-6 w-6 text-muted-foreground" />
                            </div>
                            <span class="text-xs text-muted-foreground">Mobile</span>
                        </div>
                    </div>

                    <!-- Instructions -->
                    <div class="space-y-2">
                        <h4 class="text-center text-sm font-medium">How to get your code:</h4>
                        <ol class="space-y-1 text-sm text-muted-foreground">
                            <li>1. Open the app on your device</li>
                            <li>2. Look for the authorization code</li>
                            <li>3. Enter the code below</li>
                        </ol>
                    </div>

                    <!-- User Code Form -->
                    <form @submit.prevent="handleSubmit" class="space-y-4">
                        <div class="space-y-2">
                            <Label for="user_code">Device Code</Label>
                            <Input
                                id="user_code"
                                v-model="userCode"
                                type="text"
                                placeholder="XXXX-XXXX-XXXX"
                                class="text-center font-mono text-lg tracking-wider"
                                :maxlength="19"
                                :disabled="isLoading"
                                @input="onUserCodeInput"
                                required
                            />
                        </div>

                        <Button type="submit" class="w-full" :disabled="!userCode.trim() || isLoading">
                            <span v-if="isLoading">Verifying...</span>
                            <span v-else>Continue</span>
                        </Button>
                    </form>

                    <!-- Additional Info -->
                    <div class="text-center">
                        <p class="text-xs text-muted-foreground">
                            The code is case-sensitive and expires after a few minutes. Make sure to enter it exactly as shown on your device.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AuthBase>
</template>

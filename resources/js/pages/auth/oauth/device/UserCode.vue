<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Monitor, Smartphone, Tv } from 'lucide-vue-next';
import { ref } from 'vue';
import passport from '@/routes/passport';

const userCode = ref('');
const isLoading = ref(false);

const handleSubmit = () => {
    if (!userCode.value.trim()) return;
    isLoading.value = true;
    router.get(
        passport.device.authorizations.authorize.url({ query: { user_code: userCode.value.trim() } }),
        {},
        { onFinish: () => { isLoading.value = false; } },
    );
};

const onUserCodeInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const cleaned = target.value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
    const formatted = cleaned.replace(/(.{4})(?=.)/g, '$1-');
    userCode.value = formatted;
};
</script>

<template>
    <AuthBase title="Device Authorization" description="Enter the code displayed on your device to continue">
        <Head title="Device Authorization" />

        <div class="flex flex-col gap-5">
            <!-- Device type icons -->
            <div class="flex justify-center gap-5">
                <div v-for="(item, i) in [{icon: Tv, label: 'Smart TV'}, {icon: Monitor, label: 'Console'}, {icon: Smartphone, label: 'Mobile'}]" :key="i"
                    class="flex flex-col items-center gap-1.5">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl border bg-muted/40">
                        <component :is="item.icon" class="size-5 text-muted-foreground" />
                    </div>
                    <span class="text-xs text-muted-foreground">{{ item.label }}</span>
                </div>
            </div>

            <!-- Instructions -->
            <div class="rounded-xl border bg-muted/30 px-4 py-3 space-y-1.5">
                <p class="text-sm font-medium text-foreground">How to get your code:</p>
                <ol class="space-y-1 text-sm text-muted-foreground list-none">
                    <li class="flex items-start gap-2">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[11px] font-semibold text-primary">1</span>
                        Open the app on your device
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[11px] font-semibold text-primary">2</span>
                        Look for the authorization or device code
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[11px] font-semibold text-primary">3</span>
                        Enter it below
                    </li>
                </ol>
            </div>

            <!-- Code input -->
            <form @submit.prevent="handleSubmit" class="flex flex-col gap-4">
                <div class="grid gap-1.5">
                    <Label for="user_code">Device Code</Label>
                    <Input
                        id="user_code"
                        v-model="userCode"
                        type="text"
                        placeholder="XXXX-XXXX"
                        class="text-center font-mono text-lg tracking-widest"
                        :maxlength="19"
                        :disabled="isLoading"
                        @input="onUserCodeInput"
                        required
                    />
                </div>
                <Button type="submit" class="w-full gap-2" :disabled="!userCode.trim() || isLoading">
                    <Spinner v-if="isLoading" />
                    <span v-else>Continue</span>
                </Button>
            </form>

            <p class="text-center text-xs text-muted-foreground">
                Codes are case-sensitive and expire after a few minutes.
            </p>
        </div>
    </AuthBase>
</template>


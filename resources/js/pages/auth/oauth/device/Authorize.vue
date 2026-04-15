<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle, Info, Monitor, User, X } from 'lucide-vue-next';
import passport from '@/routes/passport';

interface DeviceAuthRequest {
    client_id: string;
    scope: string;
    user_code: string;
}

interface Client {
    id: string;
    name: string;
    first_party?: boolean;
}

interface AuthUser {
    id: string;
    name: string;
    email: string;
}

interface Scope {
    id: string;
    description: string;
}

defineProps<{
    request: DeviceAuthRequest;
    authToken: string;
    client: Client;
    user: AuthUser;
    scopes: Scope[];
    csrfToken: string;
}>();
</script>

<template>
    <AuthBase title="Device Authorization" description="Review the permissions requested by this device">
        <Head title="Device Authorization" />

        <div class="flex flex-col gap-5">
            <!-- App identity + device code -->
            <div class="flex items-center gap-3 rounded-xl border bg-muted/30 px-4 py-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <Monitor class="size-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <p class="font-semibold text-foreground truncate">{{ client.name }}</p>
                        <Badge v-if="client.first_party" variant="secondary" class="shrink-0 text-[10px]">
                            First Party
                        </Badge>
                    </div>
                    <p class="text-xs text-muted-foreground">is requesting device access</p>
                </div>
            </div>

            <!-- Device code chip -->
            <div class="flex flex-col items-center gap-1 rounded-xl border bg-muted/30 py-4 px-4 text-center">
                <p class="text-xs text-muted-foreground uppercase tracking-wide font-medium">Device Code</p>
                <p class="font-mono text-2xl font-bold tracking-widest text-primary">{{ request.user_code }}</p>
            </div>

            <!-- Logged-in user -->
            <div class="flex items-center gap-3 rounded-xl border bg-muted/30 px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <User class="size-4" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-foreground truncate">{{ user.name }}</p>
                    <p class="text-xs text-muted-foreground truncate">{{ user.email }}</p>
                </div>
                <span class="shrink-0 rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-700 dark:bg-green-950/60 dark:text-green-400">
                    Signed in
                </span>
            </div>

            <!-- Scopes -->
            <div v-if="scopes.length > 0" class="grid gap-2">
                <p class="text-sm font-medium text-foreground">This device will be able to:</p>
                <ul class="space-y-1.5">
                    <li v-for="scope in scopes" :key="scope.id" class="flex items-start gap-2 text-sm text-muted-foreground">
                        <CheckCircle class="mt-0.5 size-4 shrink-0 text-primary" />
                        {{ scope.description }}
                    </li>
                </ul>
            </div>

            <!-- Third-party warning -->
            <div v-if="!client.first_party" class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-800 dark:bg-amber-950/30">
                <AlertTriangle class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <div class="text-sm">
                    <p class="font-medium text-amber-800 dark:text-amber-200">Third-party device</p>
                    <p class="mt-0.5 text-amber-700 dark:text-amber-300">This device is not controlled by us. Only authorize if you fully trust it.</p>
                </div>
            </div>

            <!-- Info note -->
            <div class="flex items-start gap-3 rounded-xl border bg-muted/30 px-4 py-3">
                <Info class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                <p class="text-xs text-muted-foreground leading-relaxed">
                    This authorization is for a device that cannot open a browser. It will receive an access token upon approval.
                </p>
            </div>

            <Separator />

            <!-- Action buttons — Authorize first (primary action), Deny second -->
            <div class="grid gap-2">
                <form method="POST" :action="passport.device.authorizations.approve.url()">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <input type="hidden" name="state" value="" />
                    <input type="hidden" name="client_id" :value="request.client_id" />
                    <input type="hidden" name="auth_token" :value="authToken" />
                    <Button type="submit" class="w-full gap-2">
                        <CheckCircle class="size-4" />
                        Authorize Device
                    </Button>
                </form>
                <form method="POST" :action="passport.device.authorizations.deny.url()">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <input type="hidden" name="_method" value="DELETE" />
                    <input type="hidden" name="state" value="" />
                    <input type="hidden" name="client_id" :value="request.client_id" />
                    <input type="hidden" name="auth_token" :value="authToken" />
                    <Button type="submit" variant="outline" class="w-full gap-2">
                        <X class="size-4" />
                        Deny Access
                    </Button>
                </form>
            </div>

            <p class="text-center text-xs text-muted-foreground">
                You can revoke device access at any time from your account settings.
            </p>
        </div>
    </AuthBase>
</template>


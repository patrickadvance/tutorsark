<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head } from '@inertiajs/vue3';
import { CheckCircle, Shield, User, X } from 'lucide-vue-next';
import passport from '@/routes/passport';

interface AuthRequest {
    client_id: string;
    redirect_uri: string;
    response_type: string;
    scope: string;
    state: string;
    prompt?: string;
}

interface Client {
    id: string;
    owner_id: string;
    owner_type: string;
    name: string;
    provider: string;
    redirect_uris: string[];
    grant_types: string[];
    revoked: boolean;
    created_at: string;
    updated_at: string;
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
    request: AuthRequest;
    authToken: string;
    client: Client;
    user: AuthUser;
    scopes: Scope[];
    csrfToken: string;
}>();
</script>

<template>
    <AuthBase title="Authorize Application" description="Review the permissions requested by this application">
        <Head title="Authorize Application" />

        <div class="flex flex-col gap-5">
            <!-- App identity banner -->
            <div class="flex items-center gap-3 rounded-xl border bg-muted/30 px-4 py-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <Shield class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="font-semibold text-foreground truncate">{{ client.name }}</p>
                    <p class="text-xs text-muted-foreground">is requesting access to your account</p>
                </div>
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
                <p class="text-sm font-medium text-foreground">This application will be able to:</p>
                <ul class="space-y-1.5">
                    <li v-for="scope in scopes" :key="scope.id" class="flex items-start gap-2 text-sm text-muted-foreground">
                        <CheckCircle class="mt-0.5 size-4 shrink-0 text-primary" />
                        {{ scope.description }}
                    </li>
                </ul>
            </div>

            <Separator />

            <!-- Action buttons -->
            <div class="grid grid-cols-2 gap-3">
                <form method="POST" :action="passport.authorizations.deny.url()">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <input type="hidden" name="_method" value="DELETE" />
                    <input type="hidden" name="state" :value="request.state" />
                    <input type="hidden" name="client_id" :value="request.client_id" />
                    <input type="hidden" name="auth_token" :value="authToken" />
                    <Button type="submit" variant="outline" class="w-full gap-2">
                        <X class="size-4" />
                        Deny
                    </Button>
                </form>
                <form method="POST" :action="passport.authorizations.approve.url()">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <input type="hidden" name="state" :value="request.state" />
                    <input type="hidden" name="client_id" :value="request.client_id" />
                    <input type="hidden" name="auth_token" :value="authToken" />
                    <Button type="submit" class="w-full gap-2">
                        <CheckCircle class="size-4" />
                        Authorize
                    </Button>
                </form>
            </div>

            <p class="text-center text-xs text-muted-foreground">
                By authorizing, you agree to share the requested information. You can revoke access at any time from your account settings.
            </p>
        </div>
    </AuthBase>
</template>


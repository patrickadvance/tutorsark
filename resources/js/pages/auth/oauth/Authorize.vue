<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Shield, User } from 'lucide-vue-next';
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

        <div class="mx-auto w-full max-w-md">
            <Card>
                <CardHeader class="space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                            <Shield class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <CardTitle class="text-lg">{{ client.name }}</CardTitle>
                            <CardDescription>wants to access your account</CardDescription>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-6">
                    <!-- User Info -->
                    <div class="flex items-center gap-3 rounded-lg bg-muted/50 p-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-primary/10">
                            <User class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">{{ user.name }}</p>
                            <p class="text-xs text-muted-foreground">{{ user.email }}</p>
                        </div>
                    </div>

                    <!-- Scopes -->
                    <div v-if="scopes.length > 0" class="space-y-3">
                        <Separator />
                        <div>
                            <h4 class="mb-3 text-sm font-medium">This application will be able to:</h4>
                            <ul class="space-y-2">
                                <li v-for="scope in scopes" :key="scope.id" class="flex items-start gap-2">
                                    <div class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></div>
                                    <span class="text-sm">{{ scope.description }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <Separator />

                    <!-- Action Forms -->
                    <div class="flex gap-3">
                        <!-- Deny Form -->
                        <form method="POST" :action="passport.authorizations.deny.url()" class="flex-1">
                            <input type="hidden" name="_token" :value="csrfToken" />
                            <input type="hidden" name="_method" value="DELETE" />
                            <input type="hidden" name="state" :value="request.state" />
                            <input type="hidden" name="client_id" :value="request.client_id" />
                            <input type="hidden" name="auth_token" :value="authToken" />

                            <Button type="submit" variant="outline" class="w-full"> Deny </Button>
                        </form>

                        <!-- Approve Form -->
                        <form method="POST" :action="passport.authorizations.approve.url()" class="flex-1">
                            <input type="hidden" name="_token" :value="csrfToken" />
                            <input type="hidden" name="state" :value="request.state" />
                            <input type="hidden" name="client_id" :value="request.client_id" />
                            <input type="hidden" name="auth_token" :value="authToken" />

                            <Button type="submit" class="w-full"> Authorize </Button>
                        </form>
                    </div>

                    <!-- Additional Info -->
                    <div class="text-center">
                        <p class="text-xs text-muted-foreground">
                            By authorizing, you agree to share the requested information with this application. You can revoke this authorization at
                            any time from your account settings.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AuthBase>
</template>

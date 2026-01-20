<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Globe, Monitor, Shield, User } from 'lucide-vue-next';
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

        <div class="mx-auto w-full max-w-md">
            <Card>
                <CardHeader class="space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                            <Monitor class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <CardTitle class="text-lg">{{ client.name }}</CardTitle>
                            <CardDescription>wants to access your account from a device</CardDescription>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-6">
                    <!-- Device Code Display -->
                    <div class="rounded-lg bg-muted/50 p-4 text-center">
                        <p class="mb-2 text-sm font-medium">Device Code</p>
                        <p class="font-mono text-lg tracking-wider text-primary">{{ request.user_code }}</p>
                    </div>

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

                    <!-- Client Info -->
                    <div class="space-y-2">
                        <h4 class="flex items-center gap-2 text-sm font-medium">
                            <Globe class="h-4 w-4" />
                            Application Details
                        </h4>
                        <div class="space-y-1 text-sm">
                            <p><span class="font-medium">Name:</span> {{ client.name }}</p>
                            <p>
                                <span class="font-medium">Client ID:</span>
                                <span class="font-mono text-muted-foreground">{{ client.id }}</span>
                            </p>
                            <div v-if="client.first_party" class="inline-flex">
                                <span
                                    class="inline-flex items-center rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800 dark:bg-blue-900 dark:text-blue-200"
                                >
                                    First Party
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Scopes -->
                    <div v-if="scopes.length > 0" class="space-y-3">
                        <Separator />
                        <div>
                            <h4 class="mb-3 text-sm font-medium">This device will be able to:</h4>
                            <ul class="space-y-2">
                                <li v-for="scope in scopes" :key="scope.id" class="flex items-start gap-2">
                                    <div class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></div>
                                    <span class="text-sm">{{ scope.description }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <Separator />

                    <!-- Warning for Third-Party Apps -->
                    <div
                        v-if="!client.first_party"
                        class="rounded-lg border border-yellow-200 bg-yellow-50 p-3 dark:border-yellow-800 dark:bg-yellow-900/20"
                    >
                        <div class="flex items-start gap-2">
                            <Shield class="mt-0.5 h-4 w-4 shrink-0 text-yellow-600 dark:text-yellow-400" />
                            <div class="text-sm">
                                <p class="font-medium text-yellow-800 dark:text-yellow-200">Third-party device</p>
                                <p class="mt-1 text-yellow-700 dark:text-yellow-300">
                                    This device is not controlled by us. Only authorize if you trust this device and application.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Device Authorization Info -->
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 dark:border-blue-800 dark:bg-blue-900/20">
                        <div class="flex items-start gap-2">
                            <Monitor class="mt-0.5 h-4 w-4 shrink-0 text-blue-600 dark:text-blue-400" />
                            <div class="text-sm">
                                <p class="font-medium text-blue-800 dark:text-blue-200">Device Authorization</p>
                                <p class="mt-1 text-blue-700 dark:text-blue-300">
                                    This authorization is for a device that cannot open a web browser. The device will receive an access token upon
                                    approval.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Forms -->
                    <div class="flex flex-col gap-2">
                        <!-- Approve Form -->
                        <form method="POST" :action="passport.device.authorizations.approve.url()">
                            <input type="hidden" name="_token" :value="csrfToken" />
                            <input type="hidden" name="state" value="" />
                            <input type="hidden" name="client_id" :value="request.client_id" />
                            <input type="hidden" name="auth_token" :value="authToken" />

                            <Button type="submit" class="w-full"> Authorize Device </Button>
                        </form>

                        <!-- Deny Form -->
                        <form method="POST" :action="passport.device.authorizations.deny.url()">
                            <input type="hidden" name="_token" :value="csrfToken" />
                            <input type="hidden" name="_method" value="DELETE" />
                            <input type="hidden" name="state" value="" />
                            <input type="hidden" name="client_id" :value="request.client_id" />
                            <input type="hidden" name="auth_token" :value="authToken" />

                            <Button type="submit" variant="outline" class="w-full"> Deny Access </Button>
                        </form>
                    </div>

                    <!-- Additional Info -->
                    <div class="text-center">
                        <p class="text-xs text-muted-foreground">
                            By authorizing, you agree to share the requested information with this device. The device will be able to access your
                            account until you revoke this authorization.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AuthBase>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

import { index as developerIndexRoute, apply as applyRoute } from '@/routes/school/settings/developer';
import { index as oauthClientsIndex } from '@/routes/school/settings/developer/oauth-clients';
import { index as personalTokensIndex } from '@/routes/school/settings/developer/personal-access-tokens';
import { index as authorizedClientsIndex } from '@/routes/school/settings/developer/authorized-clients';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { CheckCircle2, Clock, Code2, Key, Link2, Loader2, XCircle } from 'lucide-vue-next';

interface ApplicationInfo {
    status: 'pending' | 'approved' | 'rejected';
    reason: string | null;
    applied_at: string | null;
}

interface Props {
    hasDeveloperAccess: boolean;
    application: ApplicationInfo | null;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Developer Access', href: developerIndexRoute.url() },
];

const applying = ref(false);

const enableAccess = () => {
    applying.value = true;
    router.post(applyRoute.url(), {}, {
        onFinish: () => {
            applying.value = false;
        },
    });
};

const quickLinks = [
    {
        title: 'OAuth Applications',
        description: 'Create and manage OAuth 2.0 client applications.',
        href: oauthClientsIndex.url(),
        icon: Code2,
    },
    {
        title: 'Personal Access Tokens',
        description: 'Generate tokens for direct API authentication.',
        href: personalTokensIndex.url(),
        icon: Key,
    },
    {
        title: 'Authorized Applications',
        description: 'Review third-party apps that can access your account.',
        href: authorizedClientsIndex.url(),
        icon: Link2,
    },
];
</script>

<template>
    <SchoolLayout :breadcrumbs="breadcrumbItems">
        <Head title="Developer Access" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall
                    title="Developer Access"
                    description="Manage API integrations, OAuth applications, and personal access tokens."
                />

                <!-- Approved / active state -->
                <template v-if="props.hasDeveloperAccess">
                    <div class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-950">
                        <CheckCircle2 class="h-5 w-5 text-green-600! dark:text-green-400!" />
                        <div>
                            <p class="text-sm font-medium text-green-800 dark:text-green-300">Developer access is active</p>
                            <p class="text-sm text-green-700 dark:text-green-400">You have full access to all developer tools.</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <Link
                            v-for="link in quickLinks"
                            :key="link.href"
                            :href="link.href"
                            class="group flex flex-col gap-2 rounded-lg border p-4 transition-colors hover:bg-muted/50"
                        >
                            <component :is="link.icon" class="h-5 w-5 text-muted-foreground group-hover:text-foreground" />
                            <div>
                                <p class="text-sm font-medium">{{ link.title }}</p>
                                <p class="text-xs text-muted-foreground">{{ link.description }}</p>
                            </div>
                        </Link>
                    </div>
                </template>

                <!-- Pending review state -->
                <template v-else-if="props.application?.status === 'pending'">
                    <div class="flex items-start gap-3 rounded-lg border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-800 dark:bg-yellow-950">
                        <Clock class="mt-0.5 h-5 w-5 shrink-0 text-yellow-600 dark:text-yellow-400" />
                        <div>
                            <p class="text-sm font-medium text-yellow-800 dark:text-yellow-300">Application under review</p>
                            <p class="text-sm text-yellow-700 dark:text-yellow-400">
                                Your request has been submitted and is pending approval by an administrator.
                                You'll gain access to developer tools once it is approved.
                            </p>
                        </div>
                    </div>
                </template>

                <!-- Rejected state -->
                <template v-else-if="props.application?.status === 'rejected'">
                    <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 dark:border-red-800 dark:bg-red-950">
                        <XCircle class="mt-0.5 h-5 w-5 shrink-0 text-red-600 dark:text-red-400" />
                        <div class="space-y-1">
                            <p class="text-sm font-medium text-red-800 dark:text-red-300">Application rejected</p>
                            <p v-if="props.application.reason" class="text-sm text-red-700 dark:text-red-400">
                                Reason: {{ props.application.reason }}
                            </p>
                            <p v-else class="text-sm text-red-700 dark:text-red-400">
                                Your developer access application was not approved. You may re-apply below.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col items-start gap-4 rounded-lg border p-6">
                        <h3 class="text-base font-semibold">Re-apply for Developer Access</h3>
                        <p class="text-sm text-muted-foreground">
                            If you believe this was a mistake or your situation has changed, you may submit a new application.
                        </p>
                        <Button :disabled="applying" @click="enableAccess">
                            <Loader2 v-if="applying" class="mr-2 h-4 w-4 animate-spin" />
                            Re-apply
                        </Button>
                    </div>
                </template>

                <!-- No application yet -->
                <template v-else>
                    <div class="flex flex-col items-start gap-6 rounded-lg border p-6">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                            <Code2 class="h-6 w-6 text-muted-foreground" />
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-base font-semibold">Enable Developer Access</h3>
                            <p class="text-sm text-muted-foreground">
                                Get access to OAuth 2.0 applications, personal access tokens, and API integrations
                                to build applications that connect with your account.
                                Your request will be reviewed by an administrator.
                            </p>
                        </div>
                        <ul class="space-y-1 text-sm text-muted-foreground">
                            <li class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 text-muted-foreground" />
                                Create and manage OAuth client applications
                            </li>
                            <li class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 text-muted-foreground" />
                                Issue personal access tokens for direct API authentication
                            </li>
                            <li class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 text-muted-foreground" />
                                Review and revoke third-party application access
                            </li>
                        </ul>
                        <Button :disabled="applying" @click="enableAccess">
                            <Loader2 v-if="applying" class="mr-2 h-4 w-4 animate-spin" />
                            Apply for Developer Access
                        </Button>
                    </div>
                </template>
            </div>
        </SettingsLayout>
    </SchoolLayout>
</template>

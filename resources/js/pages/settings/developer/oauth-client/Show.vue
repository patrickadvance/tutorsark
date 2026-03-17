<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';

import { index as developerIndexRoute } from '@/routes/school/settings/developer';
import { index as indexRoute, regenerateSecret as regenerateSecretRoute } from '@/routes/school/settings/developer/oauth-clients';
import ClientDialog from '@/components/oauth-client/ClientDialog.vue';
import DeleteDialog from '@/components/oauth-client/DeleteDialog.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { type OAuthClient } from '@/types/oauth-client';
import { Check, CheckCircle2, Copy, Eye, EyeOff, Pencil, RefreshCw, Trash2, X } from 'lucide-vue-next';

interface Props {
    client: OAuthClient;
    new_secret?: string | null;
    status?: string | null;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Developer Access', href: developerIndexRoute.url() },
    { title: 'OAuth Applications', href: indexRoute.url() },
    { title: props.client.name, href: '#' },
];

const editDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const regenerateDialogOpen = ref(false);
const showSecret = ref(false);
const displayedSecret = ref<string | null>(props.new_secret ?? null);
const copiedField = ref<string | null>(null);
const statusVisible = ref(!!props.status);

let copyTimer: ReturnType<typeof setTimeout> | null = null;
let statusTimer: ReturnType<typeof setTimeout> | null = null;

watch(() => props.new_secret, (secret) => {
    if (secret) {
        displayedSecret.value = secret;
        showSecret.value = true;
    }
});

watch(() => props.status, (val) => {
    if (val) {
        statusVisible.value = true;
        if (statusTimer) clearTimeout(statusTimer);
        statusTimer = setTimeout(() => { statusVisible.value = false; }, 5000);
    }
}, { immediate: true });

onUnmounted(() => {
    if (copyTimer) clearTimeout(copyTimer);
    if (statusTimer) clearTimeout(statusTimer);
});

const copyToClipboard = async (text: string, field: string) => {
    if (!text) return;
    try {
        if (navigator?.clipboard) {
            await navigator.clipboard.writeText(text);
        } else {
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
        }
        copiedField.value = field;
        if (copyTimer) clearTimeout(copyTimer);
        copyTimer = setTimeout(() => { copiedField.value = null; }, 2000);
    } catch (err) {
        console.error('Failed to copy:', err);
    }
};

const handleRegenerateSecret = () => {
    router.post(regenerateSecretRoute.url({ client: String(props.client.id) }), {}, {
        preserveScroll: true,
        onFinish: () => { regenerateDialogOpen.value = false; },
    });
};

const formatDate = (dateString: string) =>
    new Date(dateString).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
</script>

<template>
    <SchoolLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`${client.name} — OAuth Application`" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <div class="flex items-start justify-between">
                    <HeadingSmall
                        :title="client.name"
                        description="OAuth application details and credentials."
                    />
                    <div class="flex items-center gap-2">
                        <Button variant="outline" @click="editDialogOpen = true">
                            <Pencil class="mr-2 h-4 w-4" />
                            Edit
                        </Button>
                        <Button variant="destructive" @click="deleteDialogOpen = true">
                            <Trash2 class="mr-2 h-4 w-4" />
                            Delete
                        </Button>
                    </div>
                </div>

                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-1"
                >
                    <Alert v-if="statusVisible && status" class="border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-300">
                        <CheckCircle2 class="h-4 w-4 text-green-600! dark:text-green-400!" />
                        <AlertDescription class="flex items-center justify-between">
                            {{ status }}
                            <button type="button" class="ml-2 rounded p-0.5 hover:bg-green-100 dark:hover:bg-green-900" @click="statusVisible = false">
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </AlertDescription>
                    </Alert>
                </Transition>

                <div class="space-y-6">
                    <!-- Credentials -->
                    <div class="space-y-4">
                        <h3 class="text-sm font-semibold">Credentials</h3>

                        <div>
                            <label class="text-sm font-medium">Client ID</label>
                            <div class="mt-1 flex items-center gap-2">
                                <Input :model-value="String(client.id)" readonly class="font-mono" />
                                <Button
                                    variant="outline"
                                    size="icon"
                                    @click="copyToClipboard(String(client.id), 'client-id')"
                                    :title="copiedField === 'client-id' ? 'Copied!' : 'Copy'"
                                >
                                    <Check v-if="copiedField === 'client-id'" class="h-4 w-4 text-green-500" />
                                    <Copy v-else class="h-4 w-4" />
                                </Button>
                            </div>
                        </div>

                        <div v-if="client.confidential">
                            <label class="text-sm font-medium">Client Secret</label>
                            <div class="mt-1 flex items-center gap-2">
                                <template v-if="displayedSecret">
                                    <Input
                                        :type="showSecret ? 'text' : 'password'"
                                        :model-value="displayedSecret"
                                        readonly
                                        class="font-mono"
                                    />
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        @click="copyToClipboard(displayedSecret!, 'secret')"
                                        :title="copiedField === 'secret' ? 'Copied!' : 'Copy'"
                                    >
                                        <Check v-if="copiedField === 'secret'" class="h-4 w-4 text-green-500" />
                                        <Copy v-else class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="showSecret = !showSecret" :title="showSecret ? 'Hide secret' : 'Show secret'">
                                        <EyeOff v-if="showSecret" class="h-4 w-4" />
                                        <Eye v-else class="h-4 w-4" />
                                    </Button>
                                </template>
                                <span v-else class="text-sm text-muted-foreground italic">Secret not shown. Regenerate to get a new secret.</span>
                            </div>
                            <div class="mt-2">
                                <Button variant="outline" size="sm" @click="regenerateDialogOpen = true">
                                    <RefreshCw class="mr-2 h-4 w-4" />
                                    Regenerate Secret
                                </Button>
                            </div>
                        </div>
                    </div>

                    <Separator />

                    <!-- Configuration -->
                    <div class="space-y-4">
                        <h3 class="text-sm font-semibold">Configuration</h3>

                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="font-medium text-muted-foreground">Type</span>
                                <p class="mt-1">
                                    <Badge :variant="client.confidential ? 'default' : 'secondary'">
                                        {{ client.confidential ? 'Confidential' : 'Public' }}
                                    </Badge>
                                </p>
                            </div>
                            <div>
                                <span class="font-medium text-muted-foreground">Device Flow</span>
                                <p class="mt-1">
                                    <Badge :variant="client.supports_device_flow ? 'default' : 'secondary'">
                                        {{ client.supports_device_flow ? 'Enabled' : 'Disabled' }}
                                    </Badge>
                                </p>
                            </div>
                            <div>
                                <span class="font-medium text-muted-foreground">Created</span>
                                <p class="mt-1">{{ formatDate(client.created_at) }}</p>
                            </div>
                            <div>
                                <span class="font-medium text-muted-foreground">Last Updated</span>
                                <p class="mt-1">{{ formatDate(client.updated_at) }}</p>
                            </div>
                        </div>

                        <div>
                            <span class="text-sm font-medium text-muted-foreground">Redirect URIs</span>
                            <ul class="mt-1 space-y-1">
                                <li
                                    v-for="uri in client.redirect_uris"
                                    :key="uri"
                                    class="text-sm font-mono bg-muted rounded px-2 py-1"
                                >
                                    {{ uri }}
                                </li>
                            </ul>
                        </div>

                        <div v-if="client.scopes && client.scopes.length > 0">
                            <span class="text-sm font-medium text-muted-foreground">Scopes</span>
                            <div class="mt-1 flex flex-wrap gap-1">
                                <Badge v-for="scope in client.scopes" :key="scope" variant="outline" class="text-xs">
                                    {{ scope }}
                                </Badge>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </SettingsLayout>
    </SchoolLayout>

    <ClientDialog
        :open="editDialogOpen"
        :client="client"
        mode="edit"
        @update:open="editDialogOpen = $event"
    />

    <DeleteDialog
        :open="deleteDialogOpen"
        :client="client"
        @update:open="deleteDialogOpen = $event"
    />

    <AlertDialog v-model:open="regenerateDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Regenerate Client Secret?</AlertDialogTitle>
                <AlertDialogDescription>
                    This will immediately invalidate the current client secret. Any integrations using it will stop working until updated with the new secret.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    @click="handleRegenerateSecret"
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                >
                    Yes, Regenerate
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

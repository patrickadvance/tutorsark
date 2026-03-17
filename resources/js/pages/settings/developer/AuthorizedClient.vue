<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';

import { index as developerIndexRoute } from '@/routes/school/settings/developer';
import { destroy, index as indexRoute } from '@/routes/school/settings/developer/authorized-clients';
import { columns } from '@/components/authorized-client/columns';
import DataTable from '@/components/authorized-client/DataTable.vue';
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
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { type AuthorizedClient } from '@/types/authorized-client';
import { CheckCircle2, X } from 'lucide-vue-next';

interface Props {
    authorizedClients: AuthorizedClient[];
    status?: string | null;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Developer Access', href: developerIndexRoute.url() },
    { title: 'Authorized Applications', href: indexRoute.url() },
];

const revokeDialogOpen = ref(false);
const clientToRevoke = ref<{ id: string; name: string } | null>(null);
const statusVisible = ref(!!props.status);
let statusTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.status,
    (val) => {
        if (val) {
            statusVisible.value = true;
            if (statusTimer) clearTimeout(statusTimer);
            statusTimer = setTimeout(() => {
                statusVisible.value = false;
            }, 5000);
        }
    },
    { immediate: true },
);

const handleRevokeClient = (event: Event) => {
    const customEvent = event as CustomEvent<{ clientId: string; clientName: string }>;
    clientToRevoke.value = {
        id: customEvent.detail.clientId,
        name: customEvent.detail.clientName,
    };
    revokeDialogOpen.value = true;
};

const confirmRevoke = () => {
    if (!clientToRevoke.value) return;
    router.delete(destroy.url({ clientId: clientToRevoke.value.id }), {
        preserveScroll: true,
        onFinish: () => {
            revokeDialogOpen.value = false;
            clientToRevoke.value = null;
        },
    });
};

onMounted(() => {
    document.addEventListener('revoke-client', handleRevokeClient);
});

onUnmounted(() => {
    document.removeEventListener('revoke-client', handleRevokeClient);
    if (statusTimer) clearTimeout(statusTimer);
});
</script>

<template>
    <SchoolLayout :breadcrumbs="breadcrumbItems">
        <Head title="Authorized Applications" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall
                    title="Authorized Applications"
                    description="These are the third-party applications that have been granted access to your account."
                />

                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-1"
                >
                    <Alert
                        v-if="statusVisible && status"
                        class="border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-300"
                    >
                        <CheckCircle2 class="h-4 w-4 text-green-600! dark:text-green-400!" />
                        <AlertDescription class="flex items-center justify-between">
                            {{ status }}
                            <button
                                type="button"
                                class="ml-2 rounded p-0.5 hover:bg-green-100 dark:hover:bg-green-900"
                                @click="statusVisible = false"
                            >
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </AlertDescription>
                    </Alert>
                </Transition>

                <DataTable :columns="columns" :data="authorizedClients" />
            </div>
        </SettingsLayout>
    </SchoolLayout>

    <AlertDialog v-model:open="revokeDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Revoke Access?</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to revoke access for
                    <strong>"{{ clientToRevoke?.name }}"</strong>?
                    This will immediately invalidate all tokens for this application.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    @click="confirmRevoke"
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                >
                    Yes, Revoke Access
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';

import { index as developerIndexRoute } from '@/routes/school/settings/developer';
import { index as indexRoute } from '@/routes/school/settings/developer/oauth-clients';
import { columns } from '@/components/oauth-client/columns';
import DataTable from '@/components/oauth-client/DataTable.vue';
import ClientDialog from '@/components/oauth-client/ClientDialog.vue';
import NewClientDialog from '@/components/oauth-client/NewClientDialog.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { type OAuthClient } from '@/types/oauth-client';
import { CheckCircle2, Plus, X } from 'lucide-vue-next';

interface Props {
    clients: OAuthClient[];
    status?: string | null;
    newClient?: OAuthClient | null;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Developer Access', href: developerIndexRoute.url() },
    { title: 'OAuth Applications', href: indexRoute.url() },
];

const createDialogOpen = ref(false);
const newClientDialogOpen = ref(false);
const displayedNewClient = ref<OAuthClient | null>(null);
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

onUnmounted(() => {
    if (statusTimer) clearTimeout(statusTimer);
});

watch(() => props.newClient, (client) => {
    if (client) {
        displayedNewClient.value = client;
        newClientDialogOpen.value = true;
    }
}, { immediate: true });
</script>

<template>
    <SchoolLayout :breadcrumbs="breadcrumbItems">
        <Head title="OAuth Applications" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <div class="flex items-center justify-between">
                    <HeadingSmall
                        title="OAuth Applications"
                        description="Manage your OAuth client applications for third-party integrations."
                    />
                    <Button @click="createDialogOpen = true">
                        <Plus class="mr-2 h-4 w-4" />
                        New Application
                    </Button>
                </div>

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
                        <CheckCircle2 class="h-4 w-4 !text-green-600 dark:!text-green-400" />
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

                <DataTable :columns="columns" :data="clients" />
            </div>
        </SettingsLayout>
    </SchoolLayout>

    <ClientDialog
        :open="createDialogOpen"
        mode="create"
        @update:open="createDialogOpen = $event"
    />

    <NewClientDialog
        v-if="displayedNewClient"
        :open="newClientDialogOpen"
        :client="displayedNewClient"
        @update:open="newClientDialogOpen = $event"
    />
</template>

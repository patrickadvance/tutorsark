<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { Head } from '@inertiajs/vue3';

import { index as developerIndexRoute } from '@/routes/school/settings/developer';
import { index as indexRoute } from '@/routes/school/settings/developer/personal-access-tokens';
import { columns } from '@/components/personal-access-token/columns';
import DataTable from '@/components/personal-access-token/DataTable.vue';
import CreateTokenDialog from '@/components/personal-access-token/CreateTokenDialog.vue';
import NewTokenDialog from '@/components/personal-access-token/NewTokenDialog.vue';
import DeleteTokenDialog from '@/components/personal-access-token/DeleteTokenDialog.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { type PersonalAccessToken, type TokenScope } from '@/types/personal-access-token';
import { CheckCircle2, Plus, X } from 'lucide-vue-next';

interface Props {
    tokens: PersonalAccessToken[];
    scopes: TokenScope[];
    status?: string | null;
    newToken?: PersonalAccessToken | null;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Developer Access', href: developerIndexRoute.url() },
    { title: 'Personal Access Tokens', href: indexRoute.url() },
];

const createDialogOpen = ref(false);
const newTokenDialogOpen = ref(false);
const displayedNewToken = ref<PersonalAccessToken | null>(null);
const deleteDialogOpen = ref(false);
const tokenToDelete = ref<PersonalAccessToken | null>(null);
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

watch(() => props.newToken, (token) => {
    if (token) {
        displayedNewToken.value = token;
        newTokenDialogOpen.value = true;
    }
}, { immediate: true });

const handleDeleteToken = (event: Event) => {
    const customEvent = event as CustomEvent<{ tokenId: string }>;
    const tokenId = customEvent.detail?.tokenId;
    if (tokenId) {
        tokenToDelete.value = props.tokens.find((t) => t.id === tokenId) ?? null;
        deleteDialogOpen.value = true;
    }
};

onMounted(() => {
    document.addEventListener('delete-token', handleDeleteToken);
});

onUnmounted(() => {
    document.removeEventListener('delete-token', handleDeleteToken);
    if (statusTimer) clearTimeout(statusTimer);
});
</script>

<template>
    <SchoolLayout :breadcrumbs="breadcrumbItems">
        <Head title="Personal Access Tokens" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <div class="flex items-center justify-between">
                    <HeadingSmall
                        title="Personal Access Tokens"
                        description="Manage your personal access tokens for API authentication."
                    />
                    <Button @click="createDialogOpen = true">
                        <Plus class="mr-2 h-4 w-4" />
                        New Token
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

                <DataTable
                    :columns="columns"
                    :data="tokens"
                />
            </div>
        </SettingsLayout>
    </SchoolLayout>

    <CreateTokenDialog
        :open="createDialogOpen"
        :scopes="scopes"
        @update:open="createDialogOpen = $event"
    />

    <NewTokenDialog
        v-if="displayedNewToken"
        :open="newTokenDialogOpen"
        :token="displayedNewToken"
        @update:open="newTokenDialogOpen = $event"
    />

    <DeleteTokenDialog
        :open="deleteDialogOpen"
        :token="tokenToDelete"
        @update:open="deleteDialogOpen = $event"
    />
</template>

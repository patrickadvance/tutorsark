<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';

import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy } from '@/routes/settings/developer/oauth-clients';
import { type OAuthClient } from '@/types/oauth-client';

interface Props {
    open: boolean;
    client: OAuthClient;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'deleted'): void;
}>();

const open = ref(props.open);
const isDeleting = ref(false);
const confirmationText = ref('');

const canDelete = computed(() => {
    return confirmationText.value === props.client.name && !isDeleting.value;
});

watch(
    () => props.open,
    (newValue) => {
        open.value = newValue;
    },
);

watch(open, (newValue) => {
    emit('update:open', newValue);
    if (!newValue) {
        confirmationText.value = '';
    }
});

const handleDelete = () => {
    if (!canDelete.value) return;

    isDeleting.value = true;

    router.delete(destroy.url({ client: props.client.id }), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            emit('deleted');
            isDeleting.value = false;
            confirmationText.value = '';
        },
        onError: () => {
            isDeleting.value = false;
        },
    });
};

const handleCancel = () => {
    open.value = false;
    confirmationText.value = '';
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Delete OAuth Application</DialogTitle>
                <Alert variant="destructive" class="bg-red-50">
                    <AlertDescription class="text-xs font-medium">
                        This action will permanently delete the OAuth application and cannot be undone. All existing tokens for this application will be
                        immediately revoked and any integrations using this client will stop working.
                    </AlertDescription>
                </Alert>
            </DialogHeader>

            <DialogDescription> To confirm deletion, please type the application name exactly as shown below: </DialogDescription>

            <div class="space-y-4 py-4">
                <div class="space-y-2">
                    <Label for="confirm-name" class="text-sm font-medium">
                        Type <span class="rounded bg-muted px-1 py-0.5 font-mono">{{ client.name }}</span> to confirm:
                    </Label>
                    <Input
                        id="confirm-name"
                        v-model="confirmationText"
                        :placeholder="client.name"
                        class="font-mono"
                        :class="{
                            'border-destructive focus:border-destructive': confirmationText && confirmationText !== client.name,
                            'border-green-500 focus:border-green-500': confirmationText === client.name,
                        }"
                    />
                </div>
            </div>

            <DialogFooter class="sm:justify-end">
                <Button type="button" variant="outline" @click="handleCancel" :disabled="isDeleting"> Cancel </Button>
                <Button type="button" variant="destructive" class="ml-2" @click="handleDelete" :disabled="!canDelete">
                    {{ isDeleting ? 'Deleting...' : 'Delete Application' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

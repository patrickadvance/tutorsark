<script setup lang="ts">
import { router } from '@inertiajs/vue3';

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
import { destroy } from '@/routes/school/settings/developer/personal-access-tokens';
import { type PersonalAccessToken } from '@/types/personal-access-token';

interface Props {
    open: boolean;
    token: PersonalAccessToken | null;
}

interface Emits {
    (e: 'update:open', value: boolean): void;
    (e: 'success'): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const deleteToken = () => {
    if (!props.token) return;

    router.delete(destroy.url({ token: props.token.id }), {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
            emit('success');
        },
    });
};

const handleCancel = () => {
    emit('update:open', false);
};
</script>

<template>
    <AlertDialog :open="open" @update:open="$emit('update:open', $event)">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Personal Access Token</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to delete "{{ token?.name }}"? This action cannot be undone and will immediately revoke access for any applications
                    using this token.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="handleCancel">Cancel</AlertDialogCancel>
                <AlertDialogAction @click="deleteToken" class="bg-destructive text-destructive-foreground hover:bg-destructive/90"> Delete Token </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

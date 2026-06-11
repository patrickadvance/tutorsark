<template>
    <AlertDialog :open="open" @update:open="$emit('update:open', $event)">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Revoke role?</AlertDialogTitle>
                <AlertDialogDescription>
                    <span class="font-medium text-foreground">{{ target?.userName }}</span>
                    will lose the
                    <span class="font-medium text-foreground">{{ target?.roleLabel }}</span>
                    role. You can re-appoint them at any time.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="$emit('confirm')"
                >
                    Revoke
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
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

defineProps<{
    open: boolean;
    target: { appointmentUuid: string; roleLabel: string; userName: string } | null;
}>();

defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();
</script>

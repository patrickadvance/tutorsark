<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';

import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Check, Copy } from 'lucide-vue-next';
import { type PersonalAccessToken } from '@/types/personal-access-token';

interface Props {
    open: boolean;
    token: PersonalAccessToken | null;
}

interface Emits {
    (e: 'update:open', value: boolean): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const copied = ref(false);
let copyTimer: ReturnType<typeof setTimeout> | null = null;
const tokenValue = computed(() => props.token?.access_token || '');

onUnmounted(() => { if (copyTimer) clearTimeout(copyTimer); });

const copyToClipboard = async (text: string) => {
    if (!text || copied.value) return;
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
        copied.value = true;
        if (copyTimer) clearTimeout(copyTimer);
        copyTimer = setTimeout(() => { copied.value = false; }, 2000);
    } catch (error) {
        console.error('Failed to copy:', error);
    }
};

const handleClose = () => {
    emit('update:open', false);
};
</script>

<template>
    <AlertDialog :open="open" @update:open="$emit('update:open', $event)">
        <AlertDialogContent class="max-w-3xl!">
            <AlertDialogHeader>
                <AlertDialogTitle>Token Created Successfully</AlertDialogTitle>
                <AlertDialogDescription> Your personal access token has been created. Please copy it now as you won't be able to see it again. </AlertDialogDescription>
            </AlertDialogHeader>

            <div class="max-w-full space-y-4 overflow-hidden py-2">
                <div>
                    <h4 class="mb-2 font-medium">Token Name</h4>
                    <p class="wrap-break-word text-sm text-muted-foreground">{{ token?.name }}</p>
                </div>

                <div>
                    <h4 class="mb-2 font-medium">Access Token</h4>
                    <div class="flex items-start space-x-2">
                        <Textarea :model-value="tokenValue" readonly class="min-w-0 flex-1 resize-none break-all font-mono text-sm" rows="4" />
                        <Button
                            variant="outline"
                            size="icon"
                            @click="copyToClipboard(tokenValue)"
                            :disabled="!tokenValue"
                            :title="copied ? 'Copied!' : 'Copy to clipboard'"
                            class="shrink-0"
                        >
                            <Check v-if="copied" class="h-4 w-4 text-green-500" />
                            <Copy v-else class="h-4 w-4" />
                        </Button>
                    </div>
                </div>

                <div v-if="token?.scopes && token.scopes.length > 0">
                    <h4 class="mb-2 font-medium">Scopes</h4>
                    <div class="flex flex-wrap gap-1">
                        <span
                            v-for="scope in token.scopes"
                            :key="scope"
                            class="inline-flex items-center rounded-md bg-secondary px-2 py-1 text-xs font-medium text-secondary-foreground"
                        >
                            {{ scope }}
                        </span>
                    </div>
                </div>
            </div>

            <AlertDialogFooter>
                <AlertDialogAction @click="handleClose"> I've copied the token </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

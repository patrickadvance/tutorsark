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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Check, Copy, Eye, EyeOff } from 'lucide-vue-next';
import { type OAuthClient } from '@/types/oauth-client';

interface Props {
    open: boolean;
    client: OAuthClient | null;
}

interface Emits {
    (e: 'update:open', value: boolean): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const showSecret = ref(false);
const copiedField = ref<string | null>(null);
let copyTimer: ReturnType<typeof setTimeout> | null = null;

const clientId = computed(() => props.client?.id?.toString() || '');
const clientSecret = computed(() => props.client?.secret || '');
const isConfidentialClient = computed(() => !!props.client?.confidential);
const redirectUris = computed(() => props.client?.redirect_uris || []);

onUnmounted(() => { if (copyTimer) clearTimeout(copyTimer); });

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
        <AlertDialogContent class="sm:max-w-lg">
            <AlertDialogHeader>
                <AlertDialogTitle>OAuth Application Created</AlertDialogTitle>
                <AlertDialogDescription>
                    <span class="font-semibold text-amber-600 dark:text-amber-400">Save these credentials now.</span>
                    The client secret will not be shown again.
                </AlertDialogDescription>
            </AlertDialogHeader>

            <div class="space-y-4 py-2">
                <div class="space-y-1.5">
                    <label class="text-sm font-medium">Client ID</label>
                    <div class="flex items-center gap-2">
                        <Input :model-value="clientId" readonly class="font-mono text-sm" />
                        <Button
                            variant="outline"
                            size="icon"
                            @click="copyToClipboard(clientId, 'id')"
                            :title="copiedField === 'id' ? 'Copied!' : 'Copy'"
                            :disabled="!clientId"
                        >
                            <Check v-if="copiedField === 'id'" class="h-4 w-4 text-green-500" />
                            <Copy v-else class="h-4 w-4" />
                        </Button>
                    </div>
                </div>

                <div v-if="isConfidentialClient && clientSecret" class="space-y-1.5">
                    <label class="flex items-center gap-2 text-sm font-medium">
                        Client Secret
                        <Badge variant="destructive" class="px-1.5 py-0 text-[10px]">One-time only</Badge>
                    </label>
                    <div class="flex items-center gap-2">
                        <Input
                            :type="showSecret ? 'text' : 'password'"
                            :model-value="clientSecret"
                            readonly
                            class="font-mono text-sm"
                        />
                        <Button
                            variant="outline"
                            size="icon"
                            @click="copyToClipboard(clientSecret, 'secret')"
                            :title="copiedField === 'secret' ? 'Copied!' : 'Copy'"
                            :disabled="!clientSecret"
                        >
                            <Check v-if="copiedField === 'secret'" class="h-4 w-4 text-green-500" />
                            <Copy v-else class="h-4 w-4" />
                        </Button>
                        <Button variant="ghost" size="icon" @click="showSecret = !showSecret" :title="showSecret ? 'Hide' : 'Show'">
                            <EyeOff v-if="showSecret" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </Button>
                    </div>
                </div>

                <div v-if="redirectUris.length > 0" class="space-y-1.5">
                    <label class="text-sm font-medium">Redirect URIs</label>
                    <div class="space-y-1">
                        <p v-for="uri in redirectUris" :key="uri" class="rounded bg-muted px-2 py-1 font-mono text-xs">{{ uri }}</p>
                    </div>
                </div>
            </div>

            <AlertDialogFooter>
                <AlertDialogAction @click="handleClose">I've saved the credentials</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

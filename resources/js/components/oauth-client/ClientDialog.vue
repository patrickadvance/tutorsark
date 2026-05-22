<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Plus as PlusIcon, Loader2, X as XIcon } from 'lucide-vue-next';
import { store, update as updateRoute } from '@/routes/settings/developer/oauth-clients';
import { type OAuthClient } from '@/types/oauth-client';

interface Props {
    open: boolean;
    client?: OAuthClient;
    mode: 'create' | 'edit';
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'created'): void;
    (e: 'updated'): void;
}>();

const open = ref(props.open);
const newUri = ref('');
const invalidUriMessage = ref('');

watch(
    () => props.open,
    (newValue) => {
        open.value = newValue;
    },
);

watch(open, (newValue) => {
    emit('update:open', newValue);
});

const isCreateMode = computed(() => props.mode === 'create');
const isEditMode = computed(() => props.mode === 'edit');

const form = useForm({
    name: '',
    redirect_uris: [] as string[],
    confidential: true,
    enable_device_flow: false,
});

watch(
    () => [props.open, props.mode, props.client],
    () => {
        if (props.open) {
            form.clearErrors();
            form.reset();
            form.name = props.client?.name || '';
            form.redirect_uris = [...(props.client?.redirect_uris || [])];
            form.confidential = props.client?.confidential ?? true;
            if (isCreateMode.value) {
                form.enable_device_flow = false;
            } else {
                delete (form as any).enable_device_flow;
            }
            newUri.value = '';
            invalidUriMessage.value = '';
        }
    },
    { immediate: true },
);

const addUri = () => {
    const uri = newUri.value.trim();
    if (!uri) return;

    try {
        const url = new URL(uri);
        if (!['http:', 'https:'].includes(url.protocol)) {
            invalidUriMessage.value = 'URL must use HTTP or HTTPS protocol';
            return;
        }
        invalidUriMessage.value = '';
    } catch {
        invalidUriMessage.value = 'Please enter a valid URL (e.g., https://myapp.com/callback)';
        return;
    }

    if (form.redirect_uris.includes(uri)) {
        invalidUriMessage.value = 'This URL has already been added';
        return;
    }

    form.redirect_uris.push(uri);
    newUri.value = '';
    invalidUriMessage.value = '';
};

const removeUri = (uri: string) => {
    form.redirect_uris = form.redirect_uris.filter((u) => u !== uri);
};

const handleSubmit = () => {
    invalidUriMessage.value = '';

    if (form.redirect_uris.length === 0) {
        invalidUriMessage.value = 'At least one redirect URI is required';
        return;
    }

    if (isCreateMode.value) {
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
                emit('created');
                resetForm();
            },
        });
    } else if (isEditMode.value && props.client?.id) {
        const editForm = useForm({
            name: form.name,
            redirect_uris: form.redirect_uris,
            confidential: form.confidential,
        });

        editForm.put(updateRoute.url({ client: String(props.client.id) }), {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
                emit('updated');
                resetForm();
            },
            onError: () => {
                form.errors = editForm.errors;
            },
        });
    }
};

const resetForm = () => {
    form.reset();
    form.redirect_uris = [];
    newUri.value = '';
    invalidUriMessage.value = '';
};

const handleCancel = () => {
    open.value = false;
    resetForm();
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogScrollContent class="lg:max-w-xl">
            <DialogHeader>
                <DialogTitle>
                    {{ isCreateMode ? 'Create OAuth App' : 'Edit OAuth App' }}
                </DialogTitle>
                <DialogDescription>
                    {{ isCreateMode ? 'Register a new OAuth 2.0 client application for API integration' : `Update details for ${props.client?.name}` }}
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="handleSubmit" class="space-y-4">
                <div class="space-y-2">
                    <Label for="name">Application Name</Label>
                    <Input id="name" v-model="form.name" placeholder="My OAuth Application" :disabled="form.processing" required />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="space-y-2">
                    <Label>Redirect URIs</Label>

                    <div class="mb-2 flex flex-wrap gap-2">
                        <div
                            v-for="uri in form.redirect_uris"
                            :key="uri"
                            class="inline-flex items-center gap-1 rounded-md bg-secondary px-2 py-1 text-xs text-secondary-foreground"
                        >
                            <span class="break-all">{{ uri }}</span>
                            <button type="button" class="ml-1 text-muted-foreground hover:text-foreground" @click="removeUri(uri)">
                                <XIcon class="h-3 w-3" />
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2">
                        <Input
                            v-model="newUri"
                            placeholder="https://myapp.com/callback"
                            :disabled="form.processing"
                            @keydown.enter.prevent="addUri"
                            class="flex-1"
                        />
                        <Button type="button" variant="outline" size="icon" @click="addUri" :disabled="form.processing">
                            <PlusIcon class="h-4 w-4" />
                        </Button>
                    </div>

                    <p class="text-xs text-muted-foreground">Add one or more callback URLs</p>

                    <p v-if="invalidUriMessage" class="text-sm font-medium text-destructive">{{ invalidUriMessage }}</p>

                    <InputError :message="form.errors.redirect_uris" />
                </div>

                <template v-if="isCreateMode">
                    <div class="flex items-center space-x-2">
                        <Switch id="confidential" :model-value="form.confidential" @update:model-value="form.confidential = $event" />
                        <Label for="confidential" class="text-sm font-medium"> This is a confidential client (with client secret) </Label>
                    </div>

                    <div class="flex items-center space-x-2">
                        <Switch id="enable_device_flow" :model-value="form.enable_device_flow" @update:model-value="form.enable_device_flow = $event" />
                        <Label for="enable_device_flow" class="text-sm font-medium"> Enable device authorization flow </Label>
                    </div>
                </template>

                <DialogFooter class="sm:justify-end">
                    <Button type="button" variant="outline" @click="handleCancel" :disabled="form.processing"> Cancel </Button>
                    <Button type="submit" class="ml-2" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ isCreateMode ? 'Create' : 'Update' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

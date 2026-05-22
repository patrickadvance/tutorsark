<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/settings/developer/personal-access-tokens';
import { type TokenScope } from '@/types/personal-access-token';

interface Props {
    open: boolean;
    scopes: TokenScope[];
}

interface Emits {
    (e: 'update:open', value: boolean): void;
    (e: 'success'): void;
}

defineProps<Props>();
const emit = defineEmits<Emits>();

const form = useForm({
    name: '',
    scopes: [] as string[],
});

const selectedScopes = ref<string[]>([]);

watch(
    selectedScopes,
    (newScopes: string[]) => {
        form.scopes = [...newScopes];
    },
    { deep: true },
);

const createToken = () => {
    form.post(store.url(), {
        onSuccess: () => {
            emit('update:open', false);
            emit('success');
            resetForm();
        },
    });
};

const handleCancel = () => {
    emit('update:open', false);
    resetForm();
};

const resetForm = () => {
    form.reset();
    selectedScopes.value = [];
};
</script>

<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Create Personal Access Token</DialogTitle>
                <DialogDescription> Create a new personal access token for API authentication. </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="createToken" class="space-y-4">
                <div>
                    <Label for="token-name">Token Name</Label>
                    <Input
                        id="token-name"
                        v-model="form.name"
                        placeholder="e.g., My App Token"
                        class="mt-1"
                        :class="{ 'border-destructive': form.errors.name }"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-destructive">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div v-if="scopes.length > 0">
                    <Label>Scopes (Optional)</Label>
                    <p class="mb-3 text-sm text-muted-foreground">Select the permissions this token should have. Leave empty for full access.</p>
                    <div class="max-h-40 space-y-2 overflow-y-auto">
                        <div v-for="scope in scopes" :key="scope.id" class="flex items-start space-x-2">
                            <Checkbox
                                :id="`scope-${scope.id}`"
                                :model-value="selectedScopes.includes(scope.id)"
                                @update:model-value="
                                    (checked: boolean | 'indeterminate') => {
                                        if (checked === true && !selectedScopes.includes(scope.id)) {
                                            selectedScopes.push(scope.id);
                                        } else if (checked !== true) {
                                            const index = selectedScopes.indexOf(scope.id);
                                            if (index > -1) selectedScopes.splice(index, 1);
                                        }
                                    }
                                "
                            />
                            <div class="grid gap-1.5 leading-none">
                                <Label :for="`scope-${scope.id}`" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                                    {{ scope.id }}
                                </Label>
                                <p class="text-xs text-muted-foreground">{{ scope.description }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <DialogFooter>
                <Button variant="outline" @click="handleCancel"> Cancel </Button>
                <Button @click="createToken" :disabled="form.processing || !form.name.trim()">
                    {{ form.processing ? 'Creating...' : 'Create Token' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

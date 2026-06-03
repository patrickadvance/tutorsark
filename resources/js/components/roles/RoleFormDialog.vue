<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ isEditing ? 'Edit Role' : 'Create Role' }}</DialogTitle>
                <DialogDescription>
                    {{ isEditing ? 'Update the role name and description.' : 'Define a new role for your school.' }}
                </DialogDescription>
            </DialogHeader>

            <form id="role-form" class="space-y-4" @submit.prevent="handleSubmit">
                <!-- Name -->
                <div class="space-y-1.5">
                    <Label for="role-name">Role Name</Label>
                    <Input
                        id="role-name"
                        v-model="form.name"
                        type="text"
                        placeholder="e.g. Department Head"
                        :readonly="isSystem"
                        :disabled="isSystem"
                        :class="{ 'border-destructive': form.errors.name }"
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-1.5">
                    <Label for="role-description">
                        Description <span class="font-normal text-muted-foreground">(optional)</span>
                    </Label>
                    <Textarea
                        id="role-description"
                        v-model="form.description"
                        placeholder="Briefly describe what this role is for…"
                        rows="3"
                        :readonly="isSystem"
                        :disabled="isSystem"
                        :class="{ 'border-destructive': form.errors.description }"
                    />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>

                <!-- Grant Mode -->
                <div class="space-y-1.5">
                    <Label for="role-grant-mode">Grant Mode</Label>
                    <template v-if="isEditing || isSystem">
                        <Badge
                            :variant="form.grant_mode === 'appointment' ? 'secondary' : form.grant_mode === 'hybrid' ? 'outline' : 'default'"
                            class="capitalize"
                        >
                            {{ selectedGrantMode?.label ?? form.grant_mode }}
                        </Badge>
                        <p class="mt-1 text-xs text-muted-foreground">Grant mode cannot be changed after a role is created.</p>
                    </template>
                    <template v-else>
                        <Select v-model="form.grant_mode">
                            <SelectTrigger id="role-grant-mode" :class="{ 'border-destructive': form.errors.grant_mode }">
                                <SelectValue placeholder="Select grant mode" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="gm in grantModes" :key="gm.value" :value="gm.value">
                                    {{ gm.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="selectedGrantMode" class="text-xs text-muted-foreground">{{ selectedGrantMode.description }}</p>
                        <p class="text-xs text-amber-600 dark:text-amber-400">
                            ⚠ This cannot be changed after the role is created. Choose carefully.
                        </p>
                        <p v-if="form.errors.grant_mode" class="text-sm text-destructive">{{ form.errors.grant_mode }}</p>
                    </template>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="role-form" :disabled="form.processing" class="min-w-[120px]">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ isEditing ? 'Save Changes' : 'Create Role' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { store, update } from '@/routes/school/authorization-management/roles';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Loader2 } from 'lucide-vue-next';

interface Role {
    id: number;
    name: string;
    description: string | null;
    is_system: boolean;
    grant_mode: 'direct' | 'appointment' | 'hybrid';
}

interface GrantModeOption {
    value: 'direct' | 'appointment' | 'hybrid';
    label: string;
    description: string;
}

interface Props {
    open: boolean;
    role?: Role;
    grantModes: GrantModeOption[];
}

const props = defineProps<Props>();
const emit = defineEmits<{ (e: 'update:open', value: boolean): void }>();

const isEditing = computed(() => !!props.role);
const isSystem = computed(() => !!props.role?.is_system);

const form = useForm({
    name: props.role?.name ?? '',
    description: props.role?.description ?? '',
    grant_mode: props.role?.grant_mode ?? 'direct',
});

const selectedGrantMode = computed(() => props.grantModes.find((gm) => gm.value === form.grant_mode));

watch(
    () => props.role,
    (newRole) => {
        if (newRole) {
            form.name = newRole.name;
            form.description = newRole.description ?? '';
            form.grant_mode = newRole.grant_mode ?? 'direct';
        } else {
            form.reset();
        }
    },
);

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            form.clearErrors();
        }
    },
);

const handleSubmit = () => {
    if (isEditing.value && props.role) {
        form.put(update.url({ role: props.role.id }), {
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url());
    }
};
</script>

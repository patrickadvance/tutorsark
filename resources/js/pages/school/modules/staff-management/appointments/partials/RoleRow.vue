<template>
    <div class="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p class="text-sm font-medium">{{ role.label }}</p>

            <!-- Single-holder -->
            <p v-if="role.single" class="text-sm text-muted-foreground">
                {{ role.holder ? role.holder.user.name : 'Unassigned' }}
            </p>

            <!-- Multi-holder -->
            <div v-else class="mt-1.5 flex flex-wrap items-center gap-1.5">
                <span v-if="!role.holders?.length" class="text-sm text-muted-foreground">No one assigned</span>
                <Badge v-for="holder in role.holders" :key="holder.appointment_uuid" variant="secondary" class="gap-1 pr-1">
                    {{ holder.user.name }}
                    <button
                        type="button"
                        class="rounded-full p-0.5 hover:bg-muted-foreground/20"
                        title="Revoke"
                        @click="$emit('revoke', holder.appointment_uuid, holder.user.name)"
                    >
                        <X class="h-3 w-3" />
                    </button>
                </Badge>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <Button v-if="role.single" variant="outline" size="sm" @click="$emit('appoint')">
                <component :is="role.holder ? RefreshCw : UserPlus" class="mr-1.5 h-3.5 w-3.5" />
                {{ role.holder ? 'Change' : 'Appoint' }}
            </Button>
            <Button
                v-if="role.single && role.holder"
                variant="ghost"
                size="icon"
                class="h-8 w-8 text-muted-foreground hover:text-destructive"
                title="Revoke"
                @click="$emit('revoke', role.holder.appointment_uuid, role.holder.user.name)"
            >
                <X class="h-4 w-4" />
            </Button>
            <Button v-if="!role.single" variant="outline" size="sm" @click="$emit('appoint')">
                <Plus class="mr-1.5 h-3.5 w-3.5" />
                Add
            </Button>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Plus, RefreshCw, UserPlus, X } from 'lucide-vue-next';
import { type RoleSlot } from '../types';

defineProps<{ role: RoleSlot }>();
defineEmits<{
    appoint: [];
    revoke: [appointmentUuid: string, holderName: string];
}>();
</script>

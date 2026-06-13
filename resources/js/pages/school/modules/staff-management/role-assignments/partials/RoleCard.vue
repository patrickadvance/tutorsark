<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center justify-between gap-2 text-base">
                <span class="truncate">{{ role.label }}</span>
                <Badge v-if="role.single" class="shrink-0" :variant="role.holder ? 'success' : 'destructive'">
                    {{ role.holder ? 'Filled' : 'Vacant' }}
                </Badge>
                <Badge v-else class="shrink-0" :variant="role.holders?.length ? 'secondary' : 'destructive'">
                    {{ role.holders?.length ? `${role.holders.length} assigned` : 'Vacant' }}
                </Badge>
            </CardTitle>
        </CardHeader>
        <CardContent class="space-y-2">
            <!-- Single-holder -->
            <template v-if="role.single">
                <div v-if="role.holder" class="flex items-center justify-between gap-2 rounded-lg border p-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <Avatar class="h-8 w-8 text-xs">
                            <AvatarFallback>{{ getInitials(role.holder.user.name) }}</AvatarFallback>
                        </Avatar>
                        <span class="truncate text-sm font-medium">{{ role.holder.user.name }}</span>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <Button variant="outline" size="sm" @click="$emit('assign')">
                            <RefreshCw class="mr-1.5 h-3.5 w-3.5" />
                            Change
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="h-8 w-8 text-muted-foreground hover:text-destructive"
                            title="Revoke"
                            @click="$emit('revoke', role.holder.assignment_uuid, role.holder.user.name)"
                        >
                            <X class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
                <div v-else class="flex items-center justify-between gap-2 rounded-lg border border-dashed p-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <Avatar class="h-8 w-8 text-xs">
                            <AvatarFallback class="text-muted-foreground"><UserX class="h-4 w-4" /></AvatarFallback>
                        </Avatar>
                        <span class="truncate text-sm text-muted-foreground">Unassigned</span>
                    </div>
                    <Button variant="outline" size="sm" class="shrink-0" @click="$emit('assign')">
                        <UserPlus class="mr-1.5 h-3.5 w-3.5" />
                        Assign
                    </Button>
                </div>
            </template>

            <!-- Multi-holder -->
            <template v-else>
                <p v-if="!role.holders?.length" class="text-sm text-muted-foreground">No one assigned</p>
                <div v-for="holder in role.holders" :key="holder.assignment_uuid" class="flex items-center justify-between gap-2 rounded-lg border p-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <Avatar class="h-8 w-8 text-xs">
                            <AvatarFallback>{{ getInitials(holder.user.name) }}</AvatarFallback>
                        </Avatar>
                        <span class="truncate text-sm font-medium">{{ holder.user.name }}</span>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="h-8 w-8 shrink-0 text-muted-foreground hover:text-destructive"
                        title="Revoke"
                        @click="$emit('revoke', holder.assignment_uuid, holder.user.name)"
                    >
                        <X class="h-4 w-4" />
                    </Button>
                </div>
                <Button variant="outline" size="sm" class="w-full" @click="$emit('assign')">
                    <Plus class="mr-1.5 h-3.5 w-3.5" />
                    Add
                </Button>
            </template>
        </CardContent>
    </Card>
</template>

<script setup lang="ts">
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Plus, RefreshCw, UserPlus, UserX, X } from 'lucide-vue-next';
import { type RoleSlot } from '../types';

defineProps<{ role: RoleSlot }>();
defineEmits<{
    assign: [];
    revoke: [assignmentUuid: string, holderName: string];
}>();

const getInitials = (name: string) =>
    name
        .split(' ')
        .map((w) => w[0])
        .join('')
        .toUpperCase()
        .slice(0, 2);
</script>

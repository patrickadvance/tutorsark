<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

defineProps<{
    title: string;
    loading?: boolean;
    error?: string | null;
}>();
</script>

<template>
    <Card class="h-full">
        <CardHeader class="pb-3">
            <CardTitle class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                {{ title }}
            </CardTitle>
        </CardHeader>
        <CardContent>
            <!-- Loading skeleton -->
            <div v-if="loading" class="space-y-3">
                <div class="h-8 w-1/2 animate-pulse rounded-md bg-muted" />
                <div class="h-4 w-3/4 animate-pulse rounded-md bg-muted" />
                <div class="h-4 w-2/3 animate-pulse rounded-md bg-muted" />
            </div>

            <!-- Error state -->
            <div v-else-if="error" class="flex items-center gap-2 text-sm text-destructive">
                <span>⚠️</span>
                <span>{{ error }}</span>
            </div>

            <!-- Content -->
            <slot v-else />
        </CardContent>
    </Card>
</template>

<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from 'lucide-vue-next';

defineProps<{
    title: string;
    loading?: boolean;
    error?: string | null;
    href?: string;
}>();
</script>

<template>
    <Card>
        <CardHeader class="pb-3">
            <div class="flex min-w-0 items-center justify-between gap-2">
                <Link
                    v-if="href"
                    :href="href"
                    class="group flex min-w-0 items-center gap-1"
                >
                    <CardTitle class="min-w-0 truncate text-xs font-semibold uppercase tracking-wider text-muted-foreground transition-colors group-hover:text-foreground">
                        {{ title }}
                    </CardTitle>
                    <ArrowUpRight class="size-3 shrink-0 text-muted-foreground/40 transition-colors group-hover:text-muted-foreground" />
                </Link>
                <CardTitle v-else class="min-w-0 truncate text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                    {{ title }}
                </CardTitle>
                <div v-if="$slots.filter" class="shrink-0">
                    <slot name="filter" />
                </div>
            </div>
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

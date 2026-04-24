<script setup lang="ts">
/**
 * StatCard — compact sm-sized widget card for a single numeric stat.
 *
 * Used by sm widgets (1/4 col at lg). Shows:
 *  - an icon in a tinted circle
 *  - a large count
 *  - a label below
 *  - an optional subtle trend badge (e.g. "+12 this term")
 */
import { Card, CardContent } from '@/components/ui/card';
import { Link } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';

defineProps<{
    label:     string;
    value:     number | string | null;
    icon:      LucideIcon;
    iconColor?: string; // Tailwind text color e.g. 'text-blue-500'
    iconBg?:   string;  // Tailwind bg color e.g. 'bg-blue-50 dark:bg-blue-950'
    trend?:    string;  // Optional short string e.g. '+12 this term'
    loading?:  boolean;
    error?:    string | null;
    href?:     string;
}>();
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        :class="href ? 'group block rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-ring' : undefined"
    >
        <Card :class="href ? 'transition-colors group-hover:bg-accent/30' : ''">
        <CardContent class="flex items-center gap-4 p-4">
            <!-- Icon -->
            <div
                :class="['flex size-11 shrink-0 items-center justify-center rounded-full', iconBg ?? 'bg-muted']"
            >
                <component :is="icon" :class="['size-5', iconColor ?? 'text-muted-foreground']" />
            </div>

            <!-- Value + label -->
            <div class="min-w-0 flex-1">
                <div v-if="loading" class="space-y-1.5">
                    <div class="h-6 w-14 animate-pulse rounded bg-muted" />
                    <div class="h-3 w-20 animate-pulse rounded bg-muted" />
                </div>
                <div v-else-if="error" class="text-xs text-destructive">⚠ {{ error }}</div>
                <template v-else>
                    <p class="text-2xl font-bold leading-none tracking-tight">
                        {{ value ?? '—' }}
                    </p>
                    <p class="mt-1 truncate text-xs text-muted-foreground">{{ label }}</p>
                    <p v-if="trend" class="mt-0.5 text-[11px] text-muted-foreground/70">{{ trend }}</p>
                </template>
            </div>
        </CardContent>
        </Card>
    </component>
</template>

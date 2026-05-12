<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { FlaskConical } from 'lucide-vue-next';
</script>

<template>
    <TooltipProvider :delay-duration="200">
        <Tooltip>
            <TooltipTrigger as-child>
                <Badge
                    variant="outline"
                    class="flex cursor-default gap-1.5 border-amber-400/60 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/30 dark:text-amber-400"
                >
                    <FlaskConical class="h-3 w-3" />
                    DEV
                </Badge>
            </TooltipTrigger>
            <TooltipContent side="bottom" class="max-w-56 text-center text-xs">
                <p class="font-semibold">Development Mode</p>
                <p class="mt-0.5 text-muted-foreground">
                    Feel free to explore and test all features. Full public launch:
                </p>
                <p class="font-medium text-foreground">August 31, 2026</p>.
            </TooltipContent>
        </Tooltip>
    </TooltipProvider>
</template>

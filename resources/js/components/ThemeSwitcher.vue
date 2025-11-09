<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { useAppearance } from '@/composables/useAppearance';
import { Monitor, Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

const { appearance, updateAppearance } = useAppearance();

const themeOptions = [
    {
        value: 'light' as const,
        label: 'Light',
        icon: Sun,
    },
    {
        value: 'dark' as const,
        label: 'Dark',
        icon: Moon,
    },
    {
        value: 'system' as const,
        label: 'System',
        icon: Monitor,
    },
];

const currentThemeIcon = computed(() => {
    const option = themeOptions.find((option) => option.value === appearance.value);
    return option?.icon || Monitor;
});

const currentThemeLabel = computed(() => {
    const option = themeOptions.find((option) => option.value === appearance.value);
    return option?.label || 'System';
});
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger>
            <Button variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground hover:text-foreground">
                <TooltipProvider>
                    <Tooltip>
                        <TooltipTrigger>
                            <component :is="currentThemeIcon" class="h-4 w-4" />

                            <span class="sr-only">Toggle theme</span>
                        </TooltipTrigger>
                        <TooltipContent>
                            <p>Theme: {{ currentThemeLabel }}</p>
                        </TooltipContent>
                    </Tooltip>
                </TooltipProvider>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-40">
            <DropdownMenuItem
                v-for="option in themeOptions"
                :key="option.value"
                @click="updateAppearance(option.value)"
                class="cursor-pointer"
                :class="{
                    'bg-accent text-accent-foreground': appearance === option.value,
                }"
            >
                <component :is="option.icon" class="mr-2 h-4 w-4" />
                {{ option.label }}
                <span v-if="appearance === option.value" class="ml-auto">✓</span>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Button } from '@/components/ui/button';
import {
    Banknote,
    BookCopy,
    BookOpen,
    Briefcase,
    Bus,
    ChevronDown,
    GraduationCap,
    ShieldCheck,
    UserX,
    Users,
} from 'lucide-vue-next';
import type { AppPageProps, AvailablePortal } from '@/types';

const page = usePage<AppPageProps>();

const activePortal     = computed(() => page.props.activePortal);
const availablePortals = computed(() => page.props.availablePortals ?? []);

// Always show when there's at least one portal; dropdown only when there are multiple
const hasPortal      = computed(() => availablePortals.value.length >= 1);
const canSwitch      = computed(() => availablePortals.value.length > 1);

const activePortalData = computed<AvailablePortal | undefined>(() =>
    availablePortals.value.find(p => p.value === activePortal.value),
);

const iconMap: Record<string, any> = {
    ShieldCheck,
    GraduationCap,
    BookOpen,
    Users,
    Briefcase,
    Banknote,
    Bus,
    BookCopy,
    UserX,
};

const colorMap: Record<string, string> = {
    blue:    'bg-blue-100   text-blue-700   dark:bg-blue-900/30   dark:text-blue-300',
    green:   'bg-green-100  text-green-700  dark:bg-green-900/30  dark:text-green-300',
    purple:  'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300',
    orange:  'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300',
    teal:    'bg-teal-100   text-teal-700   dark:bg-teal-900/30   dark:text-teal-300',
    emerald: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
    amber:   'bg-amber-100  text-amber-700  dark:bg-amber-900/30  dark:text-amber-300',
    violet:  'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300',
    gray:    'bg-gray-100   text-gray-500   dark:bg-gray-800/40   dark:text-gray-400',
};

function switchPortal(portal: AvailablePortal): void {
    if (portal.value === activePortal.value) return;

    router.post(
        '/portal/switch',
        { portal: portal.value },
        { preserveScroll: false },
    );
}
</script>

<template>
    <!-- Always visible when a portal is resolved; dropdown only when multiple portals exist -->
    <div v-if="hasPortal">
        <!-- Multi-portal: show as a clickable dropdown -->
        <DropdownMenu v-if="canSwitch">
            <DropdownMenuTrigger as-child>
                <Button
                    variant="ghost"
                    size="sm"
                    class="flex items-center gap-1.5 h-8 px-2.5 text-sm font-medium"
                >
                    <span
                        v-if="activePortalData"
                        :class="[
                            'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold',
                            colorMap[activePortalData.color] ?? colorMap.blue,
                        ]"
                    >
                        <component :is="iconMap[activePortalData.icon]" class="h-3 w-3" />
                        {{ activePortalData.label }}
                    </span>
                    <ChevronDown class="h-3.5 w-3.5 text-muted-foreground" />
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" class="w-52">
                <DropdownMenuLabel class="text-xs text-muted-foreground font-normal">
                    Switch portal
                </DropdownMenuLabel>
                <DropdownMenuSeparator />

                <DropdownMenuItem
                    v-for="portal in availablePortals"
                    :key="portal.value"
                    class="flex items-start gap-3 py-2.5 cursor-pointer"
                    :class="{ 'bg-accent': portal.value === activePortal }"
                    @click="switchPortal(portal)"
                >
                    <span
                        :class="[
                            'inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md',
                            colorMap[portal.color] ?? colorMap.blue,
                        ]"
                    >
                        <component :is="iconMap[portal.icon]" class="h-4 w-4" />
                    </span>

                    <div class="flex flex-col min-w-0">
                        <span class="text-sm font-medium leading-none">{{ portal.label }}</span>
                        <span class="mt-0.5 text-xs text-muted-foreground truncate">
                            {{ portal.description }}
                        </span>
                    </div>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>

        <!-- Single portal: show as a static badge only -->
        <span
            v-else-if="activePortalData"
            :class="[
                'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold',
                colorMap[activePortalData.color] ?? colorMap.blue,
            ]"
        >
            <component :is="iconMap[activePortalData.icon]" class="h-3 w-3" />
            {{ activePortalData.label }}
        </span>
    </div>
</template>

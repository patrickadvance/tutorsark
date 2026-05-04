<script setup lang="ts">
import ThemeSwitcher from '@/components/ThemeSwitcher.vue';
import UserInfo from '@/components/UserInfo.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/composables/useInitials';
import { logout } from '@/routes';
import type { User } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, LogOut, Menu, Settings, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const emit = defineEmits<{
    'toggle-sidebar': [];
}>();

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const { getInitials } = useInitials();

const handleLogout = () => router.flushAll();

const quickActions = [
    { title: 'Staff Members', icon: Users,    href: '/staff-members', tooltip: 'Manage staff members' },
    { title: 'Notifications', icon: Bell,     href: '/notifications', tooltip: 'View notifications'   },
    { title: 'Settings',      icon: Settings, href: '/settings',      tooltip: 'Platform settings'    },
];
</script>

<template>
    <header
        class="sticky top-0 z-40 flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background/95 px-6 backdrop-blur transition-[width,height] ease-linear supports-backdrop-filter:bg-background/60 md:px-4"
    >
        <div class="flex w-full items-center justify-between gap-4">
            <!-- Left: sidebar toggle -->
            <div class="flex flex-1 items-center gap-2">
                <Button variant="ghost" size="icon" class="h-9 w-9" @click="emit('toggle-sidebar')">
                    <Menu class="h-4 w-4" />
                    <span class="sr-only">Toggle sidebar</span>
                </Button>
            </div>

            <!-- Right: quick actions + theme + user -->
            <div class="flex items-center gap-2">
                <!-- Quick Actions (Desktop only) -->
                <div class="hidden items-center gap-1 lg:flex">
                    <TooltipProvider :delay-duration="300">
                        <template v-for="action in quickActions" :key="action.title">
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        as-child
                                        class="h-9 w-9 text-muted-foreground hover:text-foreground"
                                    >
                                        <Link :href="action.href">
                                            <component :is="action.icon" class="h-4 w-4" />
                                            <span class="sr-only">{{ action.title }}</span>
                                        </Link>
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>
                                    <p>{{ action.tooltip }}</p>
                                </TooltipContent>
                            </Tooltip>
                        </template>
                    </TooltipProvider>
                </div>

                <!-- Theme Switcher -->
                <ThemeSwitcher />

                <!-- User Menu -->
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="relative w-auto rounded-full p-1 focus-within:ring-2 focus-within:ring-primary"
                        >
                            <Avatar class="size-8 overflow-hidden rounded-full">
                                <AvatarImage v-if="user?.avatar" :src="user.avatar" :alt="user.name" />
                                <AvatarFallback class="rounded-lg bg-neutral-200 font-semibold text-black dark:bg-neutral-700 dark:text-white">
                                    {{ getInitials(user?.name ?? '') }}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <DropdownMenuLabel class="p-0 font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <UserInfo :user="user" :show-email="true" />
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuGroup>
                            <DropdownMenuItem as-child>
                                <Link class="block w-full" href="/settings" as="button">
                                    <Settings class="mr-2 h-4 w-4" />
                                    Settings
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuGroup>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem as-child>
                            <Link
                                class="block w-full"
                                :href="logout()"
                                as="button"
                                data-test="logout-button"
                                @click="handleLogout"
                            >
                                <LogOut class="mr-2 h-4 w-4" />
                                Log out
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </header>
</template>

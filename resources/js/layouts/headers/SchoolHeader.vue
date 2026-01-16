<script setup lang="ts">
import ThemeSwitcher from '@/components/ThemeSwitcher.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import SchoolMenuContent from '@/layouts/components/SchoolMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import type { BreadcrumbItem, User } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Search, MessageSquare, Calendar, BookOpen, GraduationCap, Menu } from 'lucide-vue-next';
import { computed, ref, onMounted, onUnmounted } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItem[];
    showSearch?: boolean;
    showNotifications?: boolean;
    showQuickActions?: boolean;
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    showSearch: true,
    showNotifications: true,
    showQuickActions: true,
});

const emit = defineEmits<{
    'toggle-sidebar': [];
}>();

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const { getInitials } = useInitials();

const searchQuery = ref('');
const showSearchInput = ref(false);
const isDesktop = ref(false);

// Quick actions for tutoring platform
const quickActions = [
    {
        title: 'Schedule Session',
        icon: Calendar,
        href: '/sessions/create',
        tooltip: 'Schedule a new tutoring session',
    },
    {
        title: 'Messages',
        icon: MessageSquare,
        href: '/messages',
        tooltip: 'View messages',
    },
    {
        title: 'Resources',
        icon: BookOpen,
        href: '/resources',
        tooltip: 'Browse learning resources',
    },
    {
        title: 'My Classes',
        icon: GraduationCap,
        href: '/classes',
        tooltip: 'View your classes',
    },
];

const checkScreenSize = () => {
    isDesktop.value = window.innerWidth >= 768;
};

onMounted(() => {
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);
});

onUnmounted(() => {
    window.removeEventListener('resize', checkScreenSize);
});

const toggleSearch = () => {
    showSearchInput.value = !showSearchInput.value;
    if (showSearchInput.value) {
        // Focus the search input after the next tick
        setTimeout(() => {
            const searchInput = document.getElementById('header-search');
            searchInput?.focus();
        }, 100);
    }
};

const handleSearch = () => {
    if (searchQuery.value.trim()) {
        // Implement search functionality
        console.log('Searching for:', searchQuery.value);
        // You can navigate to search results or perform the search here
    }
};

const handleSearchBlur = () => {
    if (!isDesktop.value) {
        showSearchInput.value = false;
    }
};
</script>

<template>
    <header
        class="sticky top-0 z-40 flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background/95 px-6 backdrop-blur transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 supports-backdrop-filter:bg-background/60 md:px-4"
    >
        <div class="flex w-full items-center justify-between gap-4">
            <!-- Left Section: Sidebar Trigger -->
            <div class="flex flex-1 items-center gap-2">
                <!-- Mobile Menu Button -->
                <Button
                    @click="emit('toggle-sidebar')"
                    variant="ghost"
                    size="icon"
                    class="h-9 w-9"
                >
                    <Menu class="h-4 w-4" />
                    <span class="sr-only">Toggle sidebar</span>
                </Button>
            </div>

            <!-- Center Section: Search -->
            <div v-if="showSearch" class="mx-4 flex max-w-md flex-1">
                <div class="relative w-full">
                    <!-- Search Button (Mobile) -->
                    <Button
                        v-if="!showSearchInput"
                        @click="toggleSearch"
                        variant="ghost"
                        size="icon"
                        class="h-9 w-9 md:hidden"
                    >
                        <Search class="h-4 w-4" />
                    </Button>

                    <!-- Search Input (Always visible on desktop, toggleable on mobile) -->
                    <div
                        v-show="showSearchInput || isDesktop"
                        class="relative w-full"
                    >
                        <Search
                            class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            id="header-search"
                            v-model="searchQuery"
                            type="search"
                            placeholder="Search courses, tutors, resources..."
                            class="h-9 w-full border-input/50 bg-background/50 pr-4 pl-10 focus:border-input focus:bg-background"
                            @keyup.enter="handleSearch"
                            @blur="handleSearchBlur"
                        />
                    </div>
                </div>
            </div>

            <!-- Right Section: Actions + User Menu -->
            <div class="flex items-center gap-2">
                <!-- Quick Actions (Desktop only) -->
                <div v-if="showQuickActions" class="hidden lg:flex items-center gap-1">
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

                <!-- Notifications -->
                <div v-if="showNotifications" class="flex items-center">
                    <TooltipProvider :delay-duration="300">
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="relative h-9 w-9 text-muted-foreground hover:text-foreground"
                                >
                                    <Bell class="h-4 w-4" />
                                    <!-- Notification indicator -->
                                    <span class="absolute -top-1 -right-1 h-3 w-3 rounded-full bg-destructive text-[10px] font-medium text-destructive-foreground flex items-center justify-center">
                                        3
                                    </span>
                                    <span class="sr-only">Notifications</span>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                <p>Notifications (3 new)</p>
                            </TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
                <!-- Theme Switcher -->
                <ThemeSwitcher />

                <!-- User Menu -->
                <DropdownMenu>
                    <DropdownMenuTrigger :as-child="true">
                        <Button
                            variant="ghost"
                            size="icon"
                            class="relative size-10 w-auto rounded-full p-1 focus-within:ring-2 focus-within:ring-primary"
                        >
                            <Avatar class="size-8 overflow-hidden rounded-full">
                                <AvatarImage
                                    v-if="user.avatar"
                                    :src="user.avatar"
                                    :alt="user.name"
                                />
                                <AvatarFallback
                                    class="rounded-lg bg-neutral-200 font-semibold text-black dark:bg-neutral-700 dark:text-white"
                                >
                                    {{ getInitials(user?.name) }}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <SchoolMenuContent :user="user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </header>
</template>

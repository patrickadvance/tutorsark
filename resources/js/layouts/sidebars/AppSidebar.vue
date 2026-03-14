<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { Button } from '@/components/ui/button';
import {
    BookOpen,
    LayoutGrid,
    Users,
    Shield,
    Key,
    FileText,
    School,
    GraduationCap,
    BookOpenCheck,
    Calculator,
    DollarSign,
    BarChart3,
    ChevronRight,
    Globe,
    KeyRound,
    UserCheck,
    // UserLock,
    Cloud,
    Menu,
    Home,
    Mail,
    UsersRound,
    Settings,
    CreditCard,
    TrendingUp,
    FileSpreadsheet,
    // Award,
    Building2,
    Zap,
    Github,
    ExternalLink,
    CalendarDays,
    CalendarRange,
    UserLock,
    ShieldUser,
} from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';

interface NavItem {
    title: string;
    href: string;
    icon: any;
}

interface NavGroup {
    title: string;
    defaultOpen: boolean;
    icon?: any;
    items: NavItem[];
}

const emit = defineEmits<{
    navigate: [],
    'toggle-sidebar': []
}>();

const page = usePage();

// Define navigation groups
const navGroups: NavGroup[] = [
    {
        title: 'Main',
        icon: Home,
        defaultOpen: true,
        items: [
            {
                title: 'Dashboard',
                href: '/dashboard',
                icon: LayoutGrid,
            },
        ]
    },
    {
        title: 'Authorization Management',
        icon: Shield,
        defaultOpen: true,
        items: [
            {
                title: 'Permissions',
                href: '/authorization-management/permissions',
                icon: Key,
            },
            {
                title: 'Roles',
                href: '/authorization-management/roles',
                icon: Shield,
            },
        ]
    },
    {
        title: 'Staff Management',
        icon: UserCheck,
        defaultOpen: true,
        items: [
            {
                title: 'Departments',
                href: '/staff-management/departments',
                icon: Building2,
            },
            {
                title: 'Staff Profiles',
                href: '/staff-management/staff',
                icon: Users,
            },
        ]
    },
    {
        title: 'Student Management',
        icon: UserLock,
        defaultOpen: true,
        items: [
            {
                title: 'Students',
                href: '/student-management/students',
                icon: GraduationCap,
            },
            {
                title: 'Guardians',
                href: '/student-management/guardians',
                icon: ShieldUser,
            },
        ]
    },
    {
        title: 'User Management',
        icon: UsersRound,
        defaultOpen: true,
        items: [
            {
                title: 'Invitations',
                href: '/user-management/user-invitations',
                icon: Mail,
            },
            {
                title: 'Users',
                href: '/user-management/users',
                icon: Users,
            },
        ]
    },
    {
        title: 'Session Management',
        icon: CalendarDays,
        defaultOpen: true,
        items: [
            {
                title: 'Academic Sessions',
                href: '/session-management/sessions',
                icon: CalendarRange,
            },
        ]
    },
    {
        title: 'Class Management',
        icon: Building2,
        defaultOpen: true,
        items: [
            {
                title: 'Divisions',
                href: '/class-management/divisions',
                icon: LayoutGrid,
            },
            {
                title: 'Classes',
                href: '/class-management/school-classes',
                icon: BookOpenCheck,
            },
            {
                title: 'Class Rooms',
                href: '/class-management/class-rooms',
                icon: School,
            },
        ]
    },
    {
        title: 'Developer Access',
        icon: Zap,
        defaultOpen: true,
        items: [
            {
                title: 'OAuth Applications',
                href: '/developer-access/oauth-clients',
                icon: Globe,
            },
            {
                title: 'Personal Access Tokens',
                href: '/developer-access/personal-access-tokens',
                icon: KeyRound,
            },
            {
                title: 'Authorized Applications',
                href: '/developer-access/authorized-clients',
                icon: UserCheck,
            },
        ]
    },
    {
        title: 'Form Management',
        icon: FileSpreadsheet,
        defaultOpen: true,
        items: [
            {
                title: 'Forms',
                href: '/form-management/forms',
                icon: FileText,
            },
        ]
    },
    {
        title: 'Financial Management',
        icon: CreditCard,
        defaultOpen: true,
        items: [
            {
                title: 'Payments',
                href: '/admin/payments',
                icon: DollarSign,
            },
            {
                title: 'Fee Structure',
                href: '/admin/fee-structure',
                icon: Calculator,
            },
        ]
    },
    {
        title: 'Reports & Analytics',
        icon: TrendingUp,
        defaultOpen: true,
        items: [
            {
                title: 'Reports',
                href: '/admin/reports',
                icon: BarChart3,
            },
            {
                title: 'Analytics',
                href: '/admin/analytics',
                icon: TrendingUp,
            },
        ]
    },
    {
        title: 'System Settings',
        icon: Settings,
        defaultOpen: true,
        items: [
            {
                title: 'Configurations',
                href: '/system-settings/configurations',
                icon: Settings,
            },
            {
                title: 'Weather',
                href: '/system-settings/weather',
                icon: Cloud,
            },
        ]
    },
];

const footerNavItems = [
    {
        title: 'Github Repo',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: Github,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];

const isActive = (href: string) => {
    return page.url === href || page.url.startsWith(href + '/');
};
</script>

<template>
    <div class="flex flex-col h-full bg-linear-to-b from-card to-card/95 border-r border-border/50 backdrop-blur-sm">
        <!-- Logo -->
        <div class="flex justify-between w-full h-16 shrink-0 items-center px-4 border-b border-border/50 bg-background/50">
            <Link href="/dashboard" class="flex items-center space-x-2 hover:opacity-80 transition-opacity">
                <AppLogo />
            </Link>

            <Button @click="emit('toggle-sidebar')" variant="ghost" size="icon" class="lg:hidden h-9 w-9 hover:bg-muted/50">
                <Menu class="h-4 w-4" />
                <span class="sr-only">Toggle sidebar</span>
            </Button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-4 px-2">
            <div class="space-y-3">
                <div v-for="group in navGroups" :key="group.title" class="space-y-2">
                    <!-- Collapsible Group -->
                    <Collapsible :default-open="group.defaultOpen" class="group/collapsible">
                        <!-- Group Header -->
                        <CollapsibleTrigger class="text-start flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-sm font-semibold text-muted-foreground hover:bg-muted/70 hover:text-foreground transition-all duration-200 group border border-transparent hover:border-border/30">
                            <div class="flex items-center space-x-2.5">
                                <component 
                                    :is="group.icon" 
                                    class="h-4 w-4 shrink-0 text-primary/70 group-hover:text-primary transition-all duration-200 group-hover:scale-110" 
                                />
                                <span class="font-medium">{{ group.title }}</span>
                            </div>
                            <ChevronRight class="h-3.5 w-3.5 transition-transform group-data-[state=open]:rotate-90 text-muted-foreground/70" />
                        </CollapsibleTrigger>

                        <!-- Group Items -->
                        <CollapsibleContent class="space-y-1 mt-2">
                            <div class="ml-6 space-y-1">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.title"
                                    :href="item.href"
                                    @click="$emit('navigate')"
                                    :class="[
                                        'flex items-center space-x-3 px-3 py-2.5 text-sm font-medium transition-all duration-200 group relative',
                                        isActive(item.href)
                                            ? 'text-primary border-l-4 border-primary'
                                            : 'text-muted-foreground hover:bg-muted/70 hover:text-foreground border border-transparent hover:border-border/30'
                                    ]"
                                >
                                    <component 
                                        :is="item.icon" 
                                        :class="[
                                            'h-4 w-4 shrink-0 transition-all duration-200',
                                            isActive(item.href) 
                                                ? 'text-primary' 
                                                : 'text-muted-foreground/80 group-hover:text-foreground group-hover:scale-110'
                                        ]" 
                                    />
                                    <span class="truncate">{{ item.title }}</span>
                                </Link>
                            </div>
                        </CollapsibleContent>
                    </Collapsible>
                </div>
            </div>
        </nav>

        <!-- Footer -->
        <div class="border-t border-border/50 p-4 bg-background/30">
            <div class="space-y-1">
                <a
                    v-for="item in footerNavItems"
                    :key="item.title"
                    :href="item.href"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center space-x-3 rounded-lg px-3 py-2.5 text-sm font-medium text-muted-foreground hover:bg-muted/70 hover:text-foreground transition-all duration-200 group border border-transparent hover:border-border/30"
                >
                    <component 
                        :is="item.icon" 
                        class="h-4 w-4 shrink-0 text-muted-foreground/70 group-hover:text-foreground group-hover:scale-110 transition-all duration-200" 
                    />
                    <span class="truncate">{{ item.title }}</span>
                    <ExternalLink class="h-3 w-3 shrink-0 text-muted-foreground/50 group-hover:text-muted-foreground transition-colors ml-auto" />
                </a>
            </div>
        </div>
    </div>
</template>



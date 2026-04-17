<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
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
    CalendarCheck,
    ChevronRight,
    UserCheck,
    Cloud,
    Menu,
    Home,
    Mail,
    UsersRound,
    Settings,
    CreditCard,
    FileSpreadsheet,
    Building2,
    BookMarked,
    CalendarDays,
    CalendarRange,
    UserLock,
    ClipboardList,
    Facebook,
    FolderOpen,
    Paperclip,
    ClipboardCheck,
    Twitter,
    Instagram,
    Linkedin,
    Youtube,
    Tag,
    Layers,
    Receipt,
    FileCheck2,
    Landmark,
    Library,
    ListChecks,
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
    // ── 1. Overview ───────────────────────────────────────────────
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

    // ── 2. Academic Setup ─────────────────────────────────────────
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
            {
                title: 'Academic Classes',
                href: '/class-management/academic-classes',
                icon: GraduationCap,
            },
        ]
    },
    {
        title: 'Subject Management',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            {
                title: 'Subjects',
                href: '/subject-management/subjects',
                icon: BookOpen,
            },
            {
                title: 'Textbooks',
                href: '/subject-management/textbooks',
                icon: Library,
            },
        ]
    },

    // ── 3. People ─────────────────────────────────────────────────
    {
        title: 'Admission Management',
        icon: ClipboardList,
        defaultOpen: true,
        items: [
            {
                title: 'Applications',
                href: '/admission-management/applications',
                icon: FileText,
            },
            {
                title: 'Admissions',
                href: '/admission-management/admissions',
                icon: GraduationCap,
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

    // ── 4. Daily Operations ───────────────────────────────────────
    {
        title: 'Attendance Management',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            {
                title: 'Dashboard',
                href: '/attendance-management/dashboard',
                icon: ClipboardList,
            },
            {
                title: 'Card Reader',
                href: '/attendance-management/scanner',
                icon: CreditCard,
            },
            {
                title: 'Calendar Events',
                href: '/attendance-management/calendar-events',
                icon: CalendarDays,
            },
        ]
    },
    {
        title: 'Fees Management',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',      href: '/fees-management/dashboard',      icon: LayoutGrid },
            { title: 'Fee Types',      href: '/fees-management/fee-types',      icon: Tag },
            { title: 'Fee Structures', href: '/fees-management/fee-structures', icon: Layers },
            { title: 'Student Fees',   href: '/fees-management/student-fees',   icon: Receipt },
            { title: 'Fee Invoices',   href: '/fees-management/fee-invoices',   icon: FileCheck2 },
            { title: 'Bank Accounts',  href: '/fees-management/bank-accounts',  icon: Landmark },
        ]
    },
    {
        title: 'Timetable Management',
        icon: CalendarRange,
        defaultOpen: true,
        items: [
            { title: 'Staff Timetables', href: '/timetable-management/staff', icon: CalendarDays },
        ]
    },
    {
        title: 'Result Management',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            {
                title: 'Grading Systems',
                href: '/result-management/grading-systems',
                icon: ClipboardCheck,
            },
            {
                title: 'Student Traits',
                href: '/result-management/student-traits',
                icon: ListChecks,
            },
        ]
    },

    // ── 5. Documents & Forms ──────────────────────────────────────
    {
        title: 'Document Management',
        icon: FolderOpen,
        defaultOpen: true,
        items: [
            {
                title: 'Document Requirements',
                href: '/document-management/document-requirements',
                icon: Paperclip,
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
        title: 'ID Card Management',
        icon: CreditCard,
        defaultOpen: true,
        items: [
            {
                title: 'Issued Cards',
                href: '/id-card-management/cards',
                icon: CreditCard,
            },
        ]
    },

    // ── 6. Administration ─────────────────────────────────────────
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
        title: 'Authorization Management',
        icon: Shield,
        defaultOpen: true,
        items: [
            {
                title: 'Roles',
                href: '/authorization-management/roles',
                icon: Shield,
            },
            {
                title: 'Permissions',
                href: '/authorization-management/permissions',
                icon: Key,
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
                title: 'School Information',
                href: '/system-settings/school-info',
                icon: Building2,
            },
            {
                title: 'Weather',
                href: '/system-settings/weather',
                icon: Cloud,
            },
        ]
    },
];

const socialLinkMeta: Record<string, { label: string; icon: any }> = {
    facebook:  { label: 'Facebook',    icon: Facebook  },
    twitter:   { label: 'Twitter / X', icon: Twitter   },
    instagram: { label: 'Instagram',   icon: Instagram },
    linkedin:  { label: 'LinkedIn',    icon: Linkedin  },
    youtube:   { label: 'YouTube',     icon: Youtube   },
};

const socialLinks = computed(() => {
    const links = page.props.school_social_links ?? {};
    return Object.entries(links)
        .filter(([, url]) => !!url)
        .map(([platform, url]) => ({
            title: socialLinkMeta[platform]?.label ?? platform,
            icon:  socialLinkMeta[platform]?.icon,
            href:  url as string,
        }));
});

const isActive = (href: string) => {
    return page.url === href || page.url.startsWith(href + '/');
};

const isGroupActive = (group: NavGroup) =>
    group.items.some(item => isActive(item.href));

const findActiveGroupTitle = (url: string) =>
    navGroups.find(g => g.items.some(i => url === i.href || url.startsWith(i.href + '/')))?.title;

// Controlled open state — only the active group is open by default
const openGroups = ref<Record<string, boolean>>(
    Object.fromEntries(
        navGroups.map(g => [g.title, g.title === findActiveGroupTitle(page.url)])
    )
);

const navRef = ref<HTMLElement | null>(null);

watch(() => page.url, (url) => {
    const activeTitle = findActiveGroupTitle(url);
    if (activeTitle) {
        openGroups.value[activeTitle] = true;
    }
    nextTick(() => {
        const active = navRef.value?.querySelector<HTMLElement>('[data-active="true"]');
        active?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    });
});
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
        <nav ref="navRef" class="flex-1 overflow-y-auto py-4 px-2">
            <div class="space-y-3">
                <div v-for="group in navGroups" :key="group.title" class="space-y-2">
                    <!-- Collapsible Group -->
                    <Collapsible :open="openGroups[group.title]" @update:open="val => openGroups[group.title] = val" class="group/collapsible">
                        <!-- Group Header -->
                        <CollapsibleTrigger :class="[
                            'text-start flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-sm font-semibold transition-all duration-200 group border',
                            isGroupActive(group)
                                ? 'text-primary bg-primary/8 border-primary/20'
                                : 'text-muted-foreground hover:bg-muted/70 hover:text-foreground border-transparent hover:border-border/30'
                        ]">
                            <div class="flex items-center space-x-2.5">
                                <component 
                                    :is="group.icon" 
                                    :class="[
                                        'h-4 w-4 shrink-0 transition-all duration-200 group-hover:scale-110',
                                        isGroupActive(group) ? 'text-primary' : 'text-primary/70 group-hover:text-primary'
                                    ]"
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
                                    :data-active="isActive(item.href) ? 'true' : undefined"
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

        <!-- Footer: School Social Media Links -->
        <div class="border-t border-border/50 p-4 bg-background/30">
            <div v-if="socialLinks.length" class="flex flex-row justify-center items-center gap-2 px-1">
                <a
                    v-for="link in socialLinks"
                    :key="link.title"
                    :href="link.href"
                    target="_blank"
                    rel="noopener noreferrer"
                    :title="link.title"
                    class="flex items-center justify-center rounded-md p-2 text-muted-foreground/70 hover:bg-muted/70 hover:text-foreground transition-all duration-200 hover:scale-110"
                >
                    <component :is="link.icon" class="h-4 w-4 shrink-0" />
                </a>
            </div>
        </div>
    </div>
</template>

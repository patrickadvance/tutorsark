<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { dashboard } from '@/routes/staff/staff';
import * as plansRoute from '@/routes/staff/staff/plans';
import * as subscriptionsRoute from '@/routes/staff/staff/subscriptions';
import * as invoicesRoute from '@/routes/staff/staff/invoices';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { Button } from '@/components/ui/button';
import {
    Building2,
    ChevronRight,
    CreditCard,
    LayoutDashboard,
    Menu,
    Receipt,
    Settings,
    Shield,
    Users,
} from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';

const emit = defineEmits<{
    navigate: [];
    'toggle-sidebar': [];
}>();

const page = usePage();

const navGroups = [
    {
        title: 'Overview',
        icon: LayoutDashboard,
        items: [
            { title: 'Dashboard', href: dashboard.url(), icon: LayoutDashboard },
        ],
    },
    {
        title: 'Platform',
        icon: Building2,
        items: [
            { title: 'Schools',       href: '/schools',                        icon: Building2 },
            { title: 'Staff Members', href: '/staff-members',                  icon: Shield    },
            { title: 'Users',         href: '/users',                          icon: Users     },
        ],
    },
    {
        title: 'Subscription',
        icon: CreditCard,
        items: [
            { title: 'Plans',          href: plansRoute.index.url(),         icon: CreditCard },
            { title: 'Subscriptions',  href: subscriptionsRoute.index.url(), icon: Receipt    },
            { title: 'Invoices',       href: invoicesRoute.index.url(),      icon: Receipt    },
        ],
    },
    {
        title: 'Settings',
        icon: Settings,
        items: [
            { title: 'Settings', href: '/settings', icon: Settings },
        ],
    },
];

const isActive = (href: string) =>
    page.url === href || page.url.startsWith(href + '/');

const isGroupActive = (group: typeof navGroups[number]) =>
    group.items.some(item => isActive(item.href));

const findActiveGroupTitle = (url: string) =>
    navGroups.find(g => g.items.some(i => url === i.href || url.startsWith(i.href + '/')))?.title;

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
    <div class="flex h-full flex-col bg-linear-to-b from-card to-card/95 border-r border-border/50 backdrop-blur-sm">
        <!-- Logo -->
        <div class="flex h-16 w-full shrink-0 items-center justify-between border-b border-border/50 bg-background/50 px-4">
            <Link href="/dashboard" class="flex items-center space-x-2 transition-opacity hover:opacity-80">
                <AppLogo />
                <span class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Staff Portal</span>
            </Link>

            <Button variant="ghost" size="icon" class="h-9 w-9 hover:bg-muted/50 lg:hidden" @click="emit('toggle-sidebar')">
                <Menu class="h-4 w-4" />
                <span class="sr-only">Toggle sidebar</span>
            </Button>
        </div>

        <!-- Navigation -->
        <nav ref="navRef" class="flex-1 overflow-y-auto px-2 py-4">
            <div class="space-y-3">
                <div v-for="group in navGroups" :key="group.title" class="space-y-2">
                    <Collapsible
                        :open="openGroups[group.title]"
                        class="group/collapsible"
                        @update:open="val => openGroups[group.title] = val"
                    >
                        <!-- Group Header -->
                        <CollapsibleTrigger
                            :class="[
                                'text-start flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-sm font-semibold transition-all duration-200 group border',
                                isGroupActive(group)
                                    ? 'text-primary bg-primary/8 border-primary/20'
                                    : 'text-muted-foreground hover:bg-muted/70 hover:text-foreground border-transparent hover:border-border/30',
                            ]"
                        >
                            <div class="flex items-center space-x-2.5">
                                <component
                                    :is="group.icon"
                                    :class="[
                                        'h-4 w-4 shrink-0 transition-all duration-200 group-hover:scale-110',
                                        isGroupActive(group) ? 'text-primary' : 'text-primary/70 group-hover:text-primary',
                                    ]"
                                />
                                <span class="font-medium">{{ group.title }}</span>
                            </div>
                            <ChevronRight class="h-3.5 w-3.5 text-muted-foreground/70 transition-transform group-data-[state=open]:rotate-90" />
                        </CollapsibleTrigger>

                        <!-- Group Items -->
                        <CollapsibleContent class="mt-2 space-y-1">
                            <div class="ml-6 space-y-1">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.title"
                                    :href="item.href"
                                    :data-active="isActive(item.href) ? 'true' : undefined"
                                    :class="[
                                        'flex items-center space-x-3 px-3 py-2.5 text-sm font-medium transition-all duration-200 group relative',
                                        isActive(item.href)
                                            ? 'border-l-4 border-primary text-primary'
                                            : 'border border-transparent text-muted-foreground hover:border-border/30 hover:bg-muted/70 hover:text-foreground',
                                    ]"
                                    @click="$emit('navigate')"
                                >
                                    <component
                                        :is="item.icon"
                                        :class="[
                                            'h-4 w-4 shrink-0 transition-all duration-200',
                                            isActive(item.href)
                                                ? 'text-primary'
                                                : 'text-muted-foreground/80 group-hover:scale-110 group-hover:text-foreground',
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
        <div class="border-t border-border/50 bg-background/30 p-4">
            <p class="text-center text-xs font-bold uppercase tracking-wide text-muted-foreground">
                TutorsArk &copy; {{ new Date().getFullYear() }}
            </p>
        </div>
    </div>
</template>

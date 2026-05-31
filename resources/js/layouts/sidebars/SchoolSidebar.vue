<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { Button } from '@/components/ui/button';
import {
    ChevronRight,
    Menu,
    Facebook,
    Twitter,
    Instagram,
    Linkedin,
    Youtube,
} from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';
import DevModeBadge from '@/components/DevModeBadge.vue';
import { usePortalNav } from '@/composables/usePortalNav';
import type { NavGroup } from '@/composables/usePortalNav';

const emit = defineEmits<{
    navigate: [],
    'toggle-sidebar': []
}>();

const page = usePage();

// Navigation groups driven by the active portal
const { navGroups, navSections } = usePortalNav();

const socialLinkMeta: Record<string, { label: string; icon: any }> = {
    facebook:  { label: 'Facebook',    icon: Facebook  },
    twitter:   { label: 'Twitter / X', icon: Twitter   },
    instagram: { label: 'Instagram',   icon: Instagram },
    linkedin:  { label: 'LinkedIn',    icon: Linkedin  },
    youtube:   { label: 'YouTube',     icon: Youtube   },
};

const socialLinks = computed(() => {
    const links = (page.props.school_social_links ?? {}) as Record<string, string | null | undefined>;
    return Object.entries(socialLinkMeta).map(([platform, meta]) => ({
        title: meta.label,
        icon:  meta.icon,
        href:  links[platform] ?? null,
    }));
});

const isActive = (href: string) => {
    return page.url === href || page.url.startsWith(href + '/');
};

const isGroupActive = (group: NavGroup) =>
    group.items.length === 0
        ? isActive(group.href!)
        : group.items.some(item => isActive(item.href));

const findActiveGroupTitle = (url: string) =>
    navGroups.value.find(g =>
        g.items.length === 0
            ? url === g.href || url.startsWith(g.href! + '/')
            : g.items.some(i => url === i.href || url.startsWith(i.href + '/'))
    )?.title;

// Controlled open state — only the active group is open by default
const openGroups = ref<Record<string, boolean>>(
    Object.fromEntries(
        navGroups.value
            .filter(g => g.items.length > 0)
            .map(g => [g.title, g.title === findActiveGroupTitle(page.url)])
    )
);

const navRef = ref<HTMLElement | null>(null);

// Rebuild open state when the portal changes (navGroups change)
watch(navGroups, (groups) => {
    openGroups.value = Object.fromEntries(
        groups
            .filter(g => g.items.length > 0)
            .map(g => [g.title, g.title === findActiveGroupTitle(page.url)])
    );
});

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
            <div class="space-y-1">
                <div v-for="(section, sectionIndex) in navSections" :key="section.heading" :class="sectionIndex > 0 ? 'mt-4' : ''">
                    <p class="px-3 pb-1.5 text-[10px] font-semibold uppercase tracking-widest text-muted-foreground/40 select-none">
                        {{ section.heading }}
                    </p>
                    <div v-for="group in section.groups" :key="group.title">
                        <!-- Direct link (no items) -->
                        <Link
                            v-if="group.items.length === 0"
                            :href="group.href!"
                            :data-active="isGroupActive(group) ? 'true' : undefined"
                            @click="$emit('navigate')"
                            :class="[
                                'flex w-full items-center space-x-2.5 rounded-lg px-3 py-2.5 text-sm font-semibold transition-all duration-200 border',
                                isGroupActive(group)
                                    ? 'text-primary bg-primary/8 border-primary/20'
                                    : 'text-muted-foreground hover:bg-muted/70 hover:text-foreground border-transparent hover:border-border/30'
                            ]"
                        >
                            <component
                                :is="group.icon"
                                :class="[
                                    'h-4 w-4 shrink-0 transition-all duration-200',
                                    isGroupActive(group) ? 'text-primary' : 'text-primary/70'
                                ]"
                            />
                            <span class="font-medium">{{ group.title }}</span>
                        </Link>

                        <!-- Accordion (type === 'accordion' or default) -->
                        <Collapsible v-else :open="openGroups[group.title]" @update:open="val => openGroups[group.title] = val" class="group/collapsible">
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
            </div>
        </nav>

        <!-- Footer: School Social Media Links -->
        <div class="flex flex-col gap-2 border-t border-border/50 p-4 bg-background/30">
            <div class="mb-3 flex justify-center">
                <DevModeBadge />
            </div>
            <div class="mb-2">
                <p class="text-xs text-center font-bold uppercase tracking-wide text-muted-foreground">Connect with us</p>
            </div>
            <div class="flex flex-row justify-center items-center gap-1 px-1">
                <template v-for="link in socialLinks" :key="link.title">
                    <a
                        v-if="link.href"
                        :href="link.href"
                        target="_blank"
                        rel="noopener noreferrer"
                        :title="link.title"
                        class="flex items-center justify-center rounded-md p-2 text-muted-foreground/70 hover:bg-muted/70 hover:text-foreground transition-all duration-200 hover:scale-110"
                    >
                        <component :is="link.icon" class="h-4 w-4 shrink-0" />
                    </a>
                    <span
                        v-else
                        :title="link.title + ' (not configured)'"
                        class="flex items-center justify-center rounded-md p-2 text-muted-foreground/25 cursor-not-allowed"
                    >
                        <component :is="link.icon" class="h-4 w-4 shrink-0" />
                    </span>
                </template>
            </div>
            <div class="text-center text-xs font-bold uppercase tracking-wide text-muted-foreground">
                TutorsArk &copy; {{ new Date().getFullYear() }}
            </div>
        </div>
    </div>
</template>

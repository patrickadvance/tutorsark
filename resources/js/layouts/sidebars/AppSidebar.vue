<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    CreditCard,
    KeyRound,
    LayoutGrid,
    Lock,
    Menu,
    Palette,
    ShieldCheck,
    Ticket,
    Trash2,
    User,
} from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';

const emit = defineEmits<{
    navigate: [];
    'toggle-sidebar': [];
}>();

const page = usePage();

const navSections = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
        ],
    },
    {
        label: 'Support',
        items: [
            { title: 'My Tickets', href: '/support/tickets', icon: Ticket },
        ],
    },
    {
        label: 'Settings',
        items: [
            { title: 'Profile',          href: '/settings/profile',       icon: User        },
            { title: 'Password',         href: '/settings/password',      icon: Lock        },
            { title: 'Two-Factor Auth',  href: '/settings/two-factor',    icon: ShieldCheck },
            { title: 'Appearance',       href: '/settings/appearance',    icon: Palette     },
            { title: 'Bank Accounts',    href: '/settings/bank-accounts', icon: CreditCard  },
            { title: 'Developer Access', href: '/settings/developer',     icon: KeyRound    },
            { title: 'Account',          href: '/settings/account',       icon: Trash2      },
        ],
    },
];

const isActive = (href: string) =>
    page.url === href || page.url.startsWith(href + '/');
</script>

<template>
    <div class="flex h-full flex-col border-r border-border/50 bg-card">
        <!-- Logo -->
        <div class="flex h-16 w-full shrink-0 items-center justify-between border-b border-border/50 bg-background/50 px-4">
            <Link href="/dashboard" class="flex items-center space-x-2 transition-opacity hover:opacity-80">
                <AppLogo />
            </Link>

            <Button variant="ghost" size="icon" class="h-9 w-9 hover:bg-muted/50 lg:hidden" @click="emit('toggle-sidebar')">
                <Menu class="h-4 w-4" />
                <span class="sr-only">Toggle sidebar</span>
            </Button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-4">
            <div class="space-y-6">
                <div v-for="section in navSections" :key="section.label" class="space-y-1">
                    <!-- Section label -->
                    <p class="mb-2 px-2 text-[10px] font-semibold uppercase tracking-widest text-muted-foreground/60">
                        {{ section.label }}
                    </p>

                    <!-- Nav items -->
                    <Link
                        v-for="item in section.items"
                        :key="item.title"
                        :href="item.href"
                        @click="emit('navigate')"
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

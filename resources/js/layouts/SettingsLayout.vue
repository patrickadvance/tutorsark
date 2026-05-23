<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Separator } from '@/components/ui/separator';
import { toUrl } from '@/lib/utils';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { User, Lock, ShieldCheck, Palette, Trash2, CreditCard, Code2, MapPin } from 'lucide-vue-next';

const navItems: NavItem[] = [
    { title: 'Profile',          href: '/settings/profile',         icon: User },
    { title: 'Addresses',        href: '/settings/addresses',       icon: MapPin },
    { title: 'Password',         href: '/settings/password',        icon: Lock },
    { title: 'Two-Factor Auth',  href: '/settings/two-factor',                icon: ShieldCheck },
    { title: 'Appearance',       href: '/settings/appearance',      icon: Palette },
    { title: 'Bank Accounts',    href: '/settings/bank-accounts', icon: CreditCard },
    { title: 'Developer Access', href: '/settings/developer',  icon: Code2 },
    { title: 'Account',          href: '/settings/account',         icon: Trash2 },
];

const page = usePage();

const isActive = (href: string) =>
    page.url === href || page.url.startsWith(href + '/');
</script>

<template>
    <div class="px-4 py-6 space-y-6">
        <Heading
            title="Settings"
            description="Manage your profile and account settings"
        />

        <!-- Horizontal tab bar -->
        <div class="relative">
            <nav class="flex gap-0 overflow-x-auto scrollbar-none -mb-px">
                <Link
                    v-for="item in navItems"
                    :key="toUrl(item.href)"
                    :href="item.href"
                    :class="[
                        'inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap border-b-2 transition-colors',
                        isActive(toUrl(item.href) as string)
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:text-foreground hover:border-muted-foreground/40',
                    ]"
                >
                    <component :is="item.icon" class="h-4 w-4 shrink-0" />
                    {{ item.title }}
                </Link>
            </nav>
            <Separator />
        </div>

        <!-- Page content -->
        <div>
            <slot />
        </div>
    </div>
</template>

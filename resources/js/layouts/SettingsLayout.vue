<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Separator } from '@/components/ui/separator';
import { toUrl, urlIsActive } from '@/lib/utils';
import { show as showAccount } from '@/routes/school/account';
import { edit as editAppearance } from '@/routes/school/appearance';
import { edit as editProfile } from '@/routes/school/profile';
import { show } from '@/routes/school/two-factor';
import { edit as editPassword } from '@/routes/school/user-password';
import { index as developerIndex } from '@/routes/school/settings/developer';
import { index as bankAccountsIndex } from '@/routes/school/settings/bank-accounts';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { User, Lock, ShieldCheck, Palette, Trash2, CreditCard, Code2 } from 'lucide-vue-next';

const navItems: NavItem[] = [
    { title: 'Profile',          href: editProfile(),         icon: User },
    { title: 'Password',         href: editPassword(),        icon: Lock },
    { title: 'Two-Factor Auth',  href: show(),                icon: ShieldCheck },
    { title: 'Appearance',       href: editAppearance(),      icon: Palette },
    { title: 'Bank Accounts',    href: bankAccountsIndex.url(), icon: CreditCard },
    { title: 'Developer Access', href: developerIndex.url(),  icon: Code2 },
    { title: 'Account',          href: showAccount(),         icon: Trash2 },
];

const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';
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
                        urlIsActive(item.href, currentPath)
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

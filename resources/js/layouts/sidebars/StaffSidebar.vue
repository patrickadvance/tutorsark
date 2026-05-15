<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { dashboard } from '@/routes/staff';
import * as plansRoute from '@/routes/staff/plans';
import * as subscriptionsRoute from '@/routes/staff/subscriptions';
import * as invoicesRoute from '@/routes/staff/invoices';
import * as paymentsRoute from '@/routes/staff/payments';
import * as schoolsRoute from '@/routes/staff/schools';
import * as usersRoute from '@/routes/staff/users';
import * as staffMembersRoute from '@/routes/staff/staff-members';
import * as platformRolesRoute from '@/routes/staff/platform-roles';
import * as developerAccessRoute from '@/routes/staff/developer-access-applications';
import * as supportTicketsRoute from '@/routes/staff/support/tickets';
import * as supportTicketCategoriesRoute from '@/routes/staff/support/ticket-categories';
import { Button } from '@/components/ui/button';
import {
    Activity,
    Bug,
    Building2,
    CreditCard,
    KeyRound,
    LayoutDashboard,
    LifeBuoy,
    Menu,
    Receipt,
    Shield,
    ShieldCheck,
    Tag,
    Users,
} from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';
import DevModeBadge from '@/components/DevModeBadge.vue';

const emit = defineEmits<{
    navigate: [];
    'toggle-sidebar': [];
}>();

const page = usePage();

const navSections = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', href: dashboard.url(), icon: LayoutDashboard },
        ],
    },
    {
        label: 'Platform',
        items: [
            { title: 'Schools',        href: schoolsRoute.index.url(),         icon: Building2  },
            { title: 'Users',          href: usersRoute.index.url(),           icon: Users      },
            { title: 'Staff Members',  href: staffMembersRoute.index.url(),    icon: Shield     },
            { title: 'Platform Roles', href: platformRolesRoute.index.url(),   icon: KeyRound   },
        ],
    },
    {
        label: 'Subscriptions',
        items: [
            { title: 'Plans',         href: plansRoute.index.url(),         icon: CreditCard },
            { title: 'Subscriptions', href: subscriptionsRoute.index.url(), icon: Receipt    },
            { title: 'Invoices',      href: invoicesRoute.index.url(),      icon: Receipt    },
            { title: 'Payments',      href: paymentsRoute.index.url(),      icon: CreditCard },
        ],
    },
    {
        label: 'Support',
        items: [
            { title: 'Tickets',           href: supportTicketsRoute.index.url(),           icon: LifeBuoy },
            { title: 'Ticket Categories', href: supportTicketCategoriesRoute.index.url(), icon: Tag      },
        ],
    },
    {
        label: 'Developer',
        items: [
            { title: 'Access Applications', href: developerAccessRoute.index.url(), icon: ShieldCheck },
        ],
    },
    {
        label: 'Debugging',
        items: [
            { title: 'Telescope', href: '/telescope', icon: Bug      },
            { title: 'Pulse',     href: '/pulse',     icon: Activity },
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
                <span class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Staff Portal</span>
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
                        class="group flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors"
                        :class="isActive(item.href)
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:bg-muted hover:text-foreground'"
                        @click="emit('navigate')"
                    >
                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            :class="isActive(item.href)
                                ? 'text-primary-foreground'
                                : 'text-muted-foreground group-hover:text-foreground'"
                        />
                        <span class="truncate">{{ item.title }}</span>
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Footer -->
        <div class="flex flex-col gap-2 border-t border-border/50 bg-background/30 p-4">
            <div class="mb-3 flex justify-center">
                <DevModeBadge />
            </div>
            <p class="text-center text-xs font-bold uppercase tracking-wide text-muted-foreground">
                TutorsArk &copy; {{ new Date().getFullYear() }}
            </p>
        </div>
    </div>
</template>

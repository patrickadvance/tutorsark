<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import ThemeSwitcher from '@/components/ThemeSwitcher.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { dashboard, login } from '@/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const mobileOpen = ref(false);

const navLinks = [
    { label: 'Features', href: '/#features' },
    { label: 'Pricing',  href: '/pricing' },
    { label: 'FAQ',      href: '/faq' },
    { label: 'Contact',  href: '/contact' },
];

const footerGroups = [
    {
        title: 'Platform',
        links: [
            { label: 'Features',  href: '/#features' },
            { label: 'Pricing',   href: '/pricing' },
            { label: 'FAQ',       href: '/faq' },
        ],
    },
    {
        title: 'Company',
        links: [
            { label: 'Contact',   href: '/contact' },
        ],
    },
    {
        title: 'Legal',
        links: [
            { label: 'Privacy Policy',   href: '/privacy-policy' },
            { label: 'Terms of Service', href: '/terms-of-service' },
        ],
    },
];
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white dark:bg-neutral-950">
        <Toaster position="top-left" />

        <!-- Nav -->
        <header class="sticky top-0 z-50 border-b border-neutral-200 bg-white/90 shadow-sm backdrop-blur dark:border-neutral-800 dark:bg-neutral-950/90">
            <div class="container mx-auto flex h-16 items-center justify-between px-4">
                <!-- Logo -->
                <a href="/" class="flex items-center gap-3">
                    <AppLogo class="h-8 w-auto" />
                </a>

                <!-- Desktop right side -->
                <div class="flex items-center gap-2">
                    <!-- Desktop nav links -->
                    <nav class="hidden items-center gap-2 sm:flex">
                        <a
                            v-for="link in navLinks"
                            :key="link.href"
                            :href="link.href"
                            class="rounded-md px-3 py-1.5 text-sm font-medium text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
                        >
                            {{ link.label }}
                        </a>
                    </nav>

                    <Link v-if="user" :href="dashboard()" class="hidden sm:inline-flex">
                        <Button variant="default" size="default">Dashboard</Button>
                    </Link>
                    <template v-else>
                        <Link :href="login()" class="hidden sm:inline-flex">
                            <Button variant="ghost" size="default">Log in</Button>
                        </Link>
                        <a href="/register" class="hidden sm:inline-flex">
                            <Button size="default" class="bg-emerald-600 text-white shadow-sm hover:bg-emerald-700">
                                Get Started
                            </Button>
                        </a>
                    </template>

                    <ThemeSwitcher />

                    <!-- Mobile hamburger -->
                    <button
                        class="inline-flex items-center justify-center rounded-md p-2 text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white sm:hidden"
                        :aria-expanded="mobileOpen"
                        aria-label="Toggle menu"
                        @click="mobileOpen = !mobileOpen"
                    >
                        <X v-if="mobileOpen" class="h-5 w-5" />
                        <Menu v-else class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <!-- Mobile menu -->
            <div
                v-if="mobileOpen"
                class="border-t border-neutral-200 bg-white px-4 pb-4 dark:border-neutral-800 dark:bg-neutral-950 sm:hidden"
            >
                <nav class="flex flex-col gap-1 pt-2">
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="rounded-md px-3 py-2 text-sm font-medium text-neutral-700 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800 dark:hover:text-white"
                        @click="mobileOpen = false"
                    >
                        {{ link.label }}
                    </a>
                </nav>
                <div class="mt-3 flex flex-col gap-2 border-t border-neutral-200 pt-3 dark:border-neutral-800">
                    <Link v-if="user" :href="dashboard()">
                        <Button class="w-full" variant="default">Dashboard</Button>
                    </Link>
                    <template v-else>
                        <Link :href="login()">
                            <Button class="w-full" variant="outline">Log in</Button>
                        </Link>
                        <a href="/register">
                            <Button class="w-full bg-emerald-600 text-white hover:bg-emerald-700">Get Started</Button>
                        </a>
                    </template>
                </div>
            </div>
        </header>

        <!-- Page content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="border-t border-neutral-200 bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-950">
            <div class="container mx-auto px-4 py-12">
                <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                    <!-- Brand column -->
                    <div class="sm:col-span-2 lg:col-span-1">
                        <a href="/" class="inline-flex items-center gap-3">
                            <AppLogo class="h-7 w-auto" />
                        </a>
                        <p class="mt-3 max-w-xs text-sm leading-relaxed text-neutral-500 dark:text-neutral-400">
                            Comprehensive school management built for Nigerian institutions. Fees, results, attendance, and more — in one platform.
                        </p>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">
                            Built for Nigerian Schools
                        </p>
                    </div>

                    <!-- Link groups -->
                    <div v-for="group in footerGroups" :key="group.title">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-widest text-neutral-900 dark:text-white">
                            {{ group.title }}
                        </h3>
                        <ul class="space-y-2">
                            <li v-for="link in group.links" :key="link.href">
                                <a
                                    :href="link.href"
                                    class="text-sm text-neutral-500 underline-offset-4 transition-colors hover:text-neutral-900 hover:underline dark:text-neutral-400 dark:hover:text-white"
                                >
                                    {{ link.label }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="mt-10 border-t border-neutral-200 pt-6 dark:border-neutral-800">
                    <p class="text-center text-sm text-neutral-400 dark:text-neutral-500">
                        &copy; {{ new Date().getFullYear() }} TutorsArk. All rights reserved.
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>

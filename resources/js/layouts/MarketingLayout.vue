<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import ThemeSwitcher from '@/components/ThemeSwitcher.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { dashboard, login } from '@/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const navLinks = [
    { label: 'Pricing', href: '/pricing' },
    { label: 'Contact', href: '/contact' },
];

const footerLinks = [
    { label: 'Pricing', href: '/pricing' },
    { label: 'FAQ', href: '/faq' },
    { label: 'Contact', href: '/contact' },
    { label: 'Privacy', href: '/privacy-policy' },
    { label: 'Terms', href: '/terms-of-service' },
];
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white dark:bg-neutral-950">
        <Toaster position="top-left" />

        <!-- Nav -->
        <header class="sticky top-0 z-50 border-b border-neutral-200 bg-white/90 shadow-sm backdrop-blur dark:border-neutral-800 dark:bg-neutral-950/90">
            <div class="container mx-auto flex h-16 items-center justify-between px-4">
                <a href="/" class="flex items-center gap-3">
                    <AppLogo class="h-8 w-auto" />
                </a>

                <nav class="flex items-center gap-2 sm:gap-4">
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="hidden text-sm font-medium text-neutral-500 underline-offset-4 transition-colors hover:text-neutral-900 hover:underline dark:text-neutral-400 dark:hover:text-white sm:inline"
                    >
                        {{ link.label }}
                    </a>

                    <Link v-if="user" :href="dashboard()" class="inline-block">
                        <Button variant="default" size="default">Dashboard</Button>
                    </Link>
                    <template v-else>
                        <Link :href="login()">
                            <Button variant="ghost" size="default">Log in</Button>
                        </Link>
                        <a href="/contact" class="hidden sm:inline-flex">
                            <Button size="default" class="bg-emerald-600 text-white shadow-sm hover:bg-emerald-700">
                                Request a Demo
                            </Button>
                        </a>
                    </template>

                    <ThemeSwitcher />
                </nav>
            </div>
        </header>

        <!-- Page content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="border-t border-neutral-200 bg-white py-4 dark:border-neutral-800 dark:bg-neutral-950">
            <div class="container mx-auto px-4">
                <div class="flex flex-col items-center justify-between gap-6 md:flex-row">
                    <a href="/" class="flex flex-col md:flex-row items-center gap-3">
                        <AppLogo class="h-6 w-auto" />
                    </a>
                    <div class="text-sm text-neutral-500 dark:text-neutral-500">
                        &copy; {{ new Date().getFullYear() }} TutorsArk. All rights reserved.
                    </div>
                    <div class="flex flex-wrap justify-center gap-6 text-sm">
                        <a
                            v-for="link in footerLinks"
                            :key="link.href"
                            :href="link.href"
                            class="text-neutral-500 underline-offset-4 transition-colors hover:text-neutral-900 hover:underline dark:text-neutral-400 dark:hover:text-white"
                        >
                            {{ link.label }}
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>

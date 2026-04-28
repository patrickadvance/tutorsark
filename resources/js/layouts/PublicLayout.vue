<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ThemeSwitcher from '@/components/ThemeSwitcher.vue';
import { Separator } from '@/components/ui/separator';
import { Toaster } from '@/components/ui/sonner';
import { useFlashToasts } from '@/composables/useFlashToasts';
import { Head, usePage } from '@inertiajs/vue3';
import { Facebook, Instagram, Linkedin, Mail, MapPin, Phone, Twitter, Youtube } from 'lucide-vue-next';
import { computed } from 'vue';
import 'vue-sonner/style.css';

interface Props {
    title?: string;
    description?: string;
    /** Tailwind max-width class applied to inner content wrapper. Default: max-w-5xl */
    maxWidth?: string;
    /** Remove default vertical padding from the main content area */
    noPadding?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    maxWidth: 'max-w-5xl',
    noPadding: false,
});

const page = usePage();

const school = computed(() => page.props.school as {
    name: string;
    logo?: string | null;
    email?: string | null;
    phone?: string | null;
    address?: string | null;
    motto?: string | null;
} | null);

/** true when running on a school subdomain (tenant), false on the central domain */
const isTenant = computed(() => school.value !== null);

const socialLinks = computed(() => page.props.school_social_links as {
    facebook?: string | null;
    twitter?: string | null;
    instagram?: string | null;
    linkedin?: string | null;
    youtube?: string | null;
} | undefined);

/** Two-letter initials fallback for when a school has no logo */
const schoolInitials = computed(() => {
    const name = school.value?.name ?? '';
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map(w => w[0].toUpperCase())
        .join('');
});

const currentYear = new Date().getFullYear();

useFlashToasts();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <!-- Page <head> -->
        <Head>
            <title v-if="props.title">{{ props.title }}</title>
            <meta v-if="props.description" name="description" :content="props.description" />
        </Head>

        <!-- Toast Notifications -->
        <Toaster position="top-right" expand richColors />

        <!-- ── Sticky Header ──────────────────────────────────────────────── -->
        <header class="sticky top-0 z-40 border-b bg-background/95 shadow-sm backdrop-blur supports-backdrop-filter:bg-background/80">
            <div :class="['mx-auto flex items-center justify-between px-4 py-3 sm:px-6', props.maxWidth]">

                <!-- ── Tenant branding (school domain) ── -->
                <div v-if="isTenant" class="flex items-center gap-2.5">
                    <!-- School logo or initials avatar -->
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-primary/8 ring-1 ring-primary/20"
                    >
                        <img
                            v-if="school?.logo"
                            :src="school.logo"
                            :alt="school?.name"
                            class="h-full w-full object-contain"
                        />
                        <span v-else class="text-xs font-bold text-primary select-none">
                            {{ schoolInitials }}
                        </span>
                    </div>
                    <div class="leading-tight">
                        <p class="text-sm font-bold leading-none text-foreground">
                            {{ school?.name }}
                        </p>
                    </div>
                </div>

                <!-- ── Central branding (main domain) ── -->
                <div v-else class="flex items-center gap-2.5">
                    <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-1 ring-primary/20">
                        <AppLogoIcon />
                    </div>
                    <div class="leading-tight">
                        <p class="text-sm font-bold leading-none">
                            Tutors<span class="text-primary">Ark</span>
                        </p>
                        <p class="text-[10px] text-muted-foreground">Smart School Management</p>
                    </div>
                </div>

                <!-- ── Right side ── -->
                <div class="flex items-center gap-2">
                    <slot name="header-actions" />

                    <!-- "Powered by TutorsArk" pill — tenant only, desktop -->
                    <div
                        v-if="isTenant"
                        class="hidden items-center gap-1.5 rounded-full border bg-muted/50 px-2.5 py-1 sm:flex"
                    >
                        <div class="size-6">
                            <AppLogoIcon/>
                        </div>
                        <span class="text-[10px] font-medium text-muted-foreground">TutorsArk</span>
                    </div>

                    <ThemeSwitcher />
                </div>
            </div>

            <!-- Sub-header slot — step progress bar, breadcrumbs, etc. -->
            <slot name="header-extra" />
        </header>

        <!-- ── Main Content ──────────────────────────────────────────────── -->
        <main class="flex-1">
            <!-- Subtle tenant background tint -->
            <div
                v-if="isTenant"
                class="pointer-events-none fixed inset-0 -z-10 bg-linear-to-br from-primary/3 via-transparent to-transparent"
            />

            <div
                :class="[
                    'mx-auto w-full px-4 sm:px-6',
                    props.maxWidth,
                    props.noPadding ? '' : 'py-8 sm:py-10',
                ]"
            >
                <slot />
            </div>
        </main>

        <!-- ── Footer ───────────────────────────────────────────────────── -->
        <footer class="border-t bg-muted/30">
            <div :class="['mx-auto px-4 pt-8 pb-6 sm:px-6', props.maxWidth]">

                <!-- ── Tenant footer ── -->
                <template v-if="isTenant">
                    <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">

                        <!-- School identity + social -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-primary/8">
                                    <img
                                        v-if="school?.logo"
                                        :src="school.logo"
                                        :alt="school?.name"
                                        class="h-full w-full object-contain"
                                    />
                                    <span v-else class="text-xs font-bold text-primary select-none">
                                        {{ schoolInitials }}
                                    </span>
                                </div>
                                <span class="text-sm font-semibold">{{ school?.name }}</span>
                            </div>
                            <p class="text-xs leading-relaxed text-muted-foreground">
                                {{school?.motto ?? 'Dedicated to Excellence in Education'}}
                            </p>

                            <!-- Social links -->
                            <div
                                v-if="socialLinks && Object.values(socialLinks).some(Boolean)"
                                class="flex items-center gap-3 pt-1"
                            >
                                <a v-if="socialLinks.facebook"  :href="socialLinks.facebook"  target="_blank" rel="noopener noreferrer" aria-label="Facebook"  class="text-muted-foreground transition-colors hover:text-primary"><Facebook  class="h-4 w-4" /></a>
                                <a v-if="socialLinks.twitter"   :href="socialLinks.twitter"   target="_blank" rel="noopener noreferrer" aria-label="Twitter"   class="text-muted-foreground transition-colors hover:text-primary"><Twitter   class="h-4 w-4" /></a>
                                <a v-if="socialLinks.instagram" :href="socialLinks.instagram" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="text-muted-foreground transition-colors hover:text-primary"><Instagram class="h-4 w-4" /></a>
                                <a v-if="socialLinks.linkedin"  :href="socialLinks.linkedin"  target="_blank" rel="noopener noreferrer" aria-label="LinkedIn"  class="text-muted-foreground transition-colors hover:text-primary"><Linkedin  class="h-4 w-4" /></a>
                                <a v-if="socialLinks.youtube"   :href="socialLinks.youtube"   target="_blank" rel="noopener noreferrer" aria-label="YouTube"   class="text-muted-foreground transition-colors hover:text-primary"><Youtube   class="h-4 w-4" /></a>
                            </div>
                        </div>

                        <!-- Contact details -->
                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                Contact
                            </p>
                            <div
                                v-if="school?.address"
                                class="flex items-start gap-2 text-xs text-muted-foreground"
                            >
                                <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary/60" />
                                <span>{{ school.address }}</span>
                            </div>
                            <div
                                v-if="school?.email"
                                class="flex items-center gap-2 text-xs text-muted-foreground"
                            >
                                <Mail class="h-3.5 w-3.5 shrink-0 text-primary/60" />
                                <a
                                    :href="`mailto:${school.email}`"
                                    class="transition-colors hover:text-primary"
                                >
                                    {{ school.email }}
                                </a>
                            </div>
                            <div
                                v-if="school?.phone"
                                class="flex items-center gap-2 text-xs text-muted-foreground"
                            >
                                <Phone class="h-3.5 w-3.5 shrink-0 text-primary/60" />
                                <a
                                    :href="`tel:${school.phone}`"
                                    class="transition-colors hover:text-primary"
                                >
                                    {{ school.phone }}
                                </a>
                            </div>
                            <!-- Placeholder when no contact info yet -->
                            <p
                                v-if="!school?.address && !school?.email && !school?.phone"
                                class="text-xs italic text-muted-foreground/60"
                            >
                                Contact information not available.
                            </p>
                        </div>

                        <!-- Quick links (overridable via slot) -->
                        <div class="space-y-3">
                            <slot name="footer-links">
                                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                                    Quick Links
                                </p>
                                <ul class="space-y-2 text-xs text-muted-foreground">
                                    <li>
                                        <a href="/admissions/apply" class="transition-colors hover:text-primary">
                                            Apply for Admission
                                        </a>
                                    </li>
                                    <li>
                                        <a href="/admissions/track" class="transition-colors hover:text-primary">
                                            Track Application
                                        </a>
                                    </li>
                                </ul>
                            </slot>
                        </div>
                    </div>

                    <Separator class="my-5" />

                    <!-- Bottom bar -->
                    <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">
                        <p class="text-xs text-muted-foreground">
                            &copy; {{ currentYear }} {{ school?.name }}. All rights reserved.
                        </p>
                        <div class="flex items-center gap-1.5 rounded-full border bg-muted/50 px-3 py-1">
                            <div class="size-6">
                                <AppLogoIcon/>
                            </div>
                            <span class="text-[10px] text-muted-foreground">
                                Powered by
                                <span class="font-semibold text-foreground">TutorsArk</span>
                            </span>
                        </div>
                    </div>
                </template>

                <!-- ── Central footer ── -->
                <template v-else>
                    <div class="flex flex-col items-center justify-between gap-6 sm:flex-row">
                        <div class="flex flex-col items-center gap-1 sm:items-start">
                            <div class="flex items-center gap-2">
                                <div class="size-6">
                                    <AppLogoIcon/>
                                </div>
                                <span class="text-sm font-bold">
                                    Tutors<span class="text-primary">Ark</span>
                                </span>
                            </div>
                            <p class="text-xs text-muted-foreground">Smart School Management Platform</p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                &copy; {{ currentYear }} TutorsArk. All rights reserved.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                            <a href="/register" class="transition-colors hover:text-primary">Register</a>
                            <a href="/privacy"  class="transition-colors hover:text-primary">Privacy Policy</a>
                            <a href="/terms"    class="transition-colors hover:text-primary">Terms of Use</a>
                        </div>
                    </div>

                    <slot name="footer-extra" />
                </template>
            </div>
        </footer>
    </div>
</template>

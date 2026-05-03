<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import PlanCards from '@/components/PlanCards.vue';
import { Head } from '@inertiajs/vue3';
import {
    CheckCircle2,
    XCircle,
} from 'lucide-vue-next';

import MarketingLayout from '@/layouts/MarketingLayout.vue';

defineOptions({ layout: MarketingLayout });

type VolumeRow = {
    range: string;
    scholar: string;
    prestige: string;
};

const volumeTable: VolumeRow[] = [
    { range: '1 – 15 classes', scholar: '₦60,000 / class', prestige: '₦90,000 / class' },
    { range: '16 – 25 classes', scholar: '₦54,000 / class (10% off)', prestige: '₦81,000 / class (10% off)' },
    { range: '26+ classes', scholar: '₦51,000 / class (15% off)', prestige: '₦76,500 / class (15% off)' },
];

type ModuleRow = {
    name: string;
    scholar: boolean;
    prestige: boolean;
};

const moduleComparison: ModuleRow[] = [
    { name: 'Student Management', scholar: true, prestige: true },
    { name: 'Staff Management', scholar: true, prestige: true },
    { name: 'Fees Management', scholar: true, prestige: true },
    { name: 'Results & Broadsheet', scholar: true, prestige: true },
    { name: 'Attendance Tracking', scholar: true, prestige: true },
    { name: 'Class Management', scholar: true, prestige: true },
    { name: 'Subject Management', scholar: true, prestige: true },
    { name: 'Session & Term Management', scholar: true, prestige: true },
    { name: 'User Management', scholar: true, prestige: true },
    { name: 'Authorization Management', scholar: true, prestige: true },
    { name: 'School Configuration', scholar: true, prestige: true },
    { name: 'Timetable Management', scholar: false, prestige: true },
    { name: 'Admission Management', scholar: false, prestige: true },
    { name: 'Form Builder', scholar: false, prestige: true },
    { name: 'ID Card Generation', scholar: false, prestige: true },
    { name: 'Document Management', scholar: false, prestige: true },
];
</script>

<template>
    <Head title="Pricing — TutorsArk School Management">
        <meta
            name="description"
            content="Session-based pricing for TutorsArk. Two plans, no subscriptions, no hidden fees. See what your school would pay."
        />
    </Head>

    <!-- Page Hero -->
        <section class="bg-neutral-950 py-16 md:py-24">
            <div
                class="absolute inset-0 pointer-events-none opacity-[0.08]"
                style="background-image: radial-gradient(circle, #ffffff 2px, transparent 2px); background-size: 32px 32px;"
            ></div>
            <div class="container mx-auto px-4 text-center">
                <div class="mb-4 inline-block rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-medium text-emerald-400">
                    Pricing
                </div>
                <h1 class="mb-4 text-4xl font-bold tracking-tight text-white sm:text-5xl">
                    Clear, Honest Pricing
                </h1>
                <p class="mx-auto max-w-4xl text-lg text-neutral-300">
                    Pay per academic session and per class arm. No monthly fees, no contracts, no surprises.
                    Pricing is confirmed during your annual renewal with the TutorsArk team.
                </p>
            </div>
        </section>

        <!-- Plan Cards -->
        <section class="relative overflow-hidden py-16 md:py-24">
            <div class="absolute inset-0 bg-neutral-50 dark:bg-neutral-900"></div>
            <div
                class="absolute inset-0 opacity-50 dark:opacity-[0.15]"
                style="background-image: linear-gradient(#e5e7eb 1px, transparent 1px), linear-gradient(to right, #e5e7eb 1px, transparent 1px); background-size: 40px 40px;"
            ></div>
            <div class="container relative mx-auto px-4">
                <PlanCards 
                    :show-view-details="false" 
                    :show-volume-discounts="false"
                />
            </div>
        </section>
        <section class="border-y bg-neutral-50 py-16 dark:bg-neutral-900 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mb-10 text-center">
                    <div class="mb-3 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        Volume Discounts
                    </div>
                    <h2 class="mb-3 text-3xl font-bold">Per-Class Pricing Tiers</h2>
                    <p class="mx-auto max-w-xl text-muted-foreground">
                        Schools with more class arms pay a lower rate per class. The discount applies to the per-class component only — the session setup fee stays fixed.
                    </p>
                </div>

                <div class="mx-auto max-w-3xl overflow-hidden rounded-xl border shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/70 text-left">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Class Arms</th>
                                <th class="px-6 py-4 font-semibold">Scholar</th>
                                <th class="px-6 py-4 font-semibold">Prestige</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y bg-background">
                            <tr
                                v-for="row in volumeTable"
                                :key="row.range"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="px-6 py-4 font-medium">{{ row.range }}</td>
                                <td class="px-6 py-4 text-muted-foreground">{{ row.scholar }}</td>
                                <td class="px-6 py-4 text-muted-foreground">{{ row.prestige }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="mt-6 text-center text-sm text-muted-foreground">
                    Session setup fee remains fixed regardless of class count.
                </p>
            </div>
        </section>

        <!-- Cost Example -->
        <section class="py-16 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mb-10 text-center">
                    <div class="mb-3 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        Cost Example
                    </div>
                    <h2 class="mb-3 text-3xl font-bold">What a 20-Class School Pays</h2>
                    <p class="mx-auto max-w-xl text-muted-foreground">
                        A worked example for a school with 20 class arms in their first year.
                    </p>
                </div>

                <div class="mx-auto grid max-w-4xl gap-6 md:grid-cols-2">
                    <!-- Scholar Example -->
                    <Card class="border border-neutral-200 dark:border-neutral-700">
                        <CardHeader>
                            <CardTitle>Scholar: 20 Classes, Year 1</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Onboarding Fee (Year 1)</span>
                                <span class="font-medium">₦150,000</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Session Setup Fee</span>
                                <span class="font-medium">₦100,000</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Per-Class (20 × ₦54,000)</span>
                                <span class="font-medium">₦1,080,000</span>
                            </div>
                            <div class="flex justify-between border-t pt-3 text-base font-bold">
                                <span>Total (Year 1)</span>
                                <span class="text-emerald-600 dark:text-emerald-400">₦1,330,000</span>
                            </div>
                            <div class="flex justify-between text-xs text-muted-foreground">
                                <span>Subsequent sessions (no onboarding)</span>
                                <span>₦1,180,000</span>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Prestige Example -->
                    <Card class="border-2 border-emerald-500">
                        <CardHeader>
                            <CardTitle>Prestige: 20 Classes, Year 1</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Onboarding Fee (Year 1)</span>
                                <span class="font-medium">₦200,000</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Session Setup Fee</span>
                                <span class="font-medium">₦150,000</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Per-Class (20 × ₦81,000)</span>
                                <span class="font-medium">₦1,620,000</span>
                            </div>
                            <div class="flex justify-between border-t pt-3 text-base font-bold">
                                <span>Total (Year 1)</span>
                                <span class="text-emerald-600 dark:text-emerald-400">₦1,970,000</span>
                            </div>
                            <div class="flex justify-between text-xs text-muted-foreground">
                                <span>Subsequent sessions (no onboarding)</span>
                                <span>₦1,770,000</span>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </section>

        <!-- Module Comparison Table -->
        <section class="border-y bg-neutral-50 py-16 dark:bg-neutral-900 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mb-10 text-center">
                    <div class="mb-3 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        Feature Comparison
                    </div>
                    <h2 class="mb-3 text-3xl font-bold">What Each Plan Includes</h2>
                </div>

                <div class="mx-auto max-w-3xl overflow-hidden rounded-xl border shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/70 text-left">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Module</th>
                                <th class="px-6 py-4 text-center font-semibold">Scholar</th>
                                <th class="px-6 py-4 text-center font-semibold">Prestige</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y bg-background">
                            <tr
                                v-for="row in moduleComparison"
                                :key="row.name"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="px-6 py-3 font-medium">{{ row.name }}</td>
                                <td class="px-6 py-3 text-center">
                                    <CheckCircle2 v-if="row.scholar" class="mx-auto h-5 w-5 text-emerald-500" />
                                    <XCircle v-else class="mx-auto h-5 w-5 text-neutral-300 dark:text-neutral-600" />
                                </td>
                                <td class="px-6 py-3 text-center">
                                    <CheckCircle2 class="mx-auto h-5 w-5 text-emerald-500" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Payment Terms -->
        <section class="py-16 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mx-auto max-w-3xl">
                    <div class="mb-8 text-center">
                        <div class="mb-3 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                            Payment Terms
                        </div>
                        <h2 class="text-3xl font-bold">How Billing Works</h2>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Card class="border border-neutral-200 dark:border-neutral-700">
                            <CardHeader class="pb-2">
                                <CardTitle class="text-base">Session-Based Billing</CardTitle>
                            </CardHeader>
                            <CardContent class="text-sm text-muted-foreground">
                                Billing runs once per academic session, not monthly. The session setup fee and per-class fees are invoiced at the start of each new session.
                            </CardContent>
                        </Card>

                        <Card class="border border-neutral-200 dark:border-neutral-700">
                            <CardHeader class="pb-2">
                                <CardTitle class="text-base">12-Month Access</CardTitle>
                            </CardHeader>
                            <CardContent class="text-sm text-muted-foreground">
                                Payment unlocks 12 months of platform access from the date it is confirmed, regardless of how many terms fall within that window.
                            </CardContent>
                        </Card>

                        <Card class="border border-neutral-200 dark:border-neutral-700">
                            <CardHeader class="pb-2">
                                <CardTitle class="text-base">No Free Trial</CardTitle>
                            </CardHeader>
                            <CardContent class="text-sm text-muted-foreground">
                                TutorsArk does not offer a free trial period. Onboarding starts after payment is confirmed. A live demo is available before you commit.
                            </CardContent>
                        </Card>

                        <Card class="border border-neutral-200 dark:border-neutral-700">
                            <CardHeader class="pb-2">
                                <CardTitle class="text-base">Managed Onboarding</CardTitle>
                            </CardHeader>
                            <CardContent class="text-sm text-muted-foreground">
                                Schools do not self-register. The TutorsArk team handles setup, data migration, and staff training within a one-week onboarding window.
                            </CardContent>
                        </Card>

                        <Card class="border border-neutral-200 dark:border-neutral-700">
                            <CardHeader class="pb-2">
                                <CardTitle class="text-base">Onboarding Fee</CardTitle>
                            </CardHeader>
                            <CardContent class="text-sm text-muted-foreground">
                                The onboarding fee (₦150k for Scholar, ₦200k for Prestige) is a one-time charge in Year 1 only. It does not apply when renewing for subsequent sessions.
                            </CardContent>
                        </Card>

                        <Card class="border border-neutral-200 dark:border-neutral-700">
                            <CardHeader class="pb-2">
                                <CardTitle class="text-base">Notifications</CardTitle>
                            </CardHeader>
                            <CardContent class="text-sm text-muted-foreground">
                                Both plans include email and in-app notifications. SMS notifications are not currently available.
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="relative overflow-hidden py-16 md:py-24">
            <div class="absolute inset-0 bg-linear-to-br from-emerald-50 via-white to-primary/5 dark:from-emerald-950/40 dark:via-neutral-950 dark:to-primary/10"></div>
            <div
                class="absolute inset-0 opacity-[0.05]"
                style="background-image: radial-gradient(circle, #10b981 1px, transparent 1px); background-size: 28px 28px;"
            ></div>
            <div class="container relative mx-auto px-4 text-center">
                <div class="mx-auto max-w-2xl">
                    <div class="mb-4 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                        Get Started
                    </div>
                    <h2 class="mb-4 text-4xl font-bold sm:text-5xl">Ready to Get Started?</h2>
                    <p class="mb-8 text-lg text-muted-foreground">
                        Get in touch and we will walk you through the platform, confirm the right plan for your school size, and get you set up within a week.
                    </p>
                    <div class="flex flex-col items-center justify-center gap-4 sm:flex-row">
                        <a href="/contact">
                            <Button size="lg" class="bg-emerald-600 px-10 text-base text-white shadow-lg hover:bg-emerald-700">
                                Request a Demo →
                            </Button>
                        </a>
                        <a href="/">
                            <Button variant="outline" size="lg" class="px-10 text-base">
                                Back to Home
                            </Button>
                        </a>
                    </div>
                </div>
            </div>
        </section>

</template>

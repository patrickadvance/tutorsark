<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import PlanCards from '@/components/PlanCards.vue';
import { Head } from '@inertiajs/vue3';
import type { Plan } from '@/types';
import { CheckCircle2, XCircle } from 'lucide-vue-next';
import MarketingLayout from '@/layouts/MarketingLayout.vue';

defineOptions({ layout: MarketingLayout });

const props = defineProps<{
    plans: Plan[];
}>();

const sortedPlans = computed(() =>
    [...props.plans].sort((a, b) => a.sort_order - b.sort_order),
);

/** Union of all module names across all plans, preserving first-seen order */
const allModules = computed(() => {
    const seen = new Set<number>();
    const list: { id: number; name: string }[] = [];
    for (const plan of sortedPlans.value) {
        for (const mod of plan.modules) {
            if (!seen.has(mod.id)) {
                seen.add(mod.id);
                list.push({ id: mod.id, name: mod.name });
            }
        }
    }
    return list;
});

/** Check if a plan includes a given module id */
function planHasModule(plan: Plan, moduleId: number): boolean {
    return plan.modules.some(m => m.id === moduleId);
}

const billingTerms = [
    {
        title: 'Monthly, Termly, or Annual',
        body:  'Choose the billing cycle that suits your school. Annual billing gives the best value — pay once and access the platform for 12 months.',
    },
    {
        title: '14-Day Free Trial',
        body:  'Every plan includes a 14-day trial period. Explore the platform with your team before any payment is required.',
    },
    {
        title: 'Quick Self-Setup',
        body:  'Register your school directly and start your 14-day trial immediately — no waiting for our team to configure anything. Need help migrating existing data or training staff? Assisted onboarding is available on request.',
    },
    {
        title: 'No Hidden Fees',
        body:  'The price you see covers full platform access for the selected cycle. No per-user charges, no feature unlocks, no surprises.',
    },
    {
        title: 'Upgrade Anytime',
        body:  'Move from Basic to Scholar or Prestige at any time. Your data carries over and the team handles the transition.',
    },
    {
        title: 'Notifications Included',
        body:  'All plans include email and in-app notifications. SMS notifications are not currently available.',
    },
];
</script>

<template>
    <Head title="Pricing — TutorsArk School Management">
        <meta
            name="description"
            content="Three plans, three billing cycles. No hidden fees. See exactly what TutorsArk costs for your school."
        />
    </Head>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-neutral-950 py-20 md:py-28">
        <div
            class="absolute inset-0 pointer-events-none opacity-[0.08]"
            style="background-image: radial-gradient(circle, #ffffff 2px, transparent 2px); background-size: 32px 32px;"
        ></div>
        <div class="absolute -top-24 -right-24 h-72 w-72 rounded-full bg-emerald-500 opacity-10 blur-3xl"></div>
        <div class="container relative mx-auto px-4 text-center">
            <div class="mb-4 inline-block rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-medium text-emerald-400">
                Pricing
            </div>
            <h1 class="mb-4 text-4xl font-bold tracking-tight text-white sm:text-5xl">
                Clear, Honest Pricing
            </h1>
            <p class="mx-auto max-w-2xl text-lg text-neutral-300">
                Three plans built around how schools actually grow. Pay monthly, per term, or annually — and only for what your school needs.
            </p>
        </div>
    </section>

    <!-- Plan Cards -->
    <section class="relative overflow-hidden py-20 md:py-28">
        <div class="absolute inset-0 bg-neutral-50 dark:bg-neutral-900"></div>
        <div
            class="absolute inset-0 opacity-50 dark:opacity-[0.15]"
            style="background-image: linear-gradient(#e5e7eb 1px, transparent 1px), linear-gradient(to right, #e5e7eb 1px, transparent 1px); background-size: 40px 40px;"
        ></div>
        <div class="container relative mx-auto px-4">
            <PlanCards
                :plans="props.plans"
                :show-view-details="false"
            />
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
                <p class="mx-auto max-w-xl text-muted-foreground">
                    Every module available on the platform, and which plans include it.
                </p>
            </div>

            <div class="mx-auto max-w-4xl overflow-x-auto rounded-xl border shadow-sm">
                <table class="w-full text-sm">
                    <thead class="bg-muted/70 text-left">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Module</th>
                            <th
                                v-for="plan in sortedPlans"
                                :key="plan.id"
                                class="px-4 py-4 text-center font-semibold"
                            >
                                {{ plan.name }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y bg-background">
                        <tr
                            v-for="mod in allModules"
                            :key="mod.id"
                            class="transition-colors hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 font-medium">{{ mod.name }}</td>
                            <td
                                v-for="plan in sortedPlans"
                                :key="plan.id"
                                class="px-3 py-3 text-center"
                            >
                                <CheckCircle2
                                    v-if="planHasModule(plan, mod.id)"
                                    class="mx-auto h-5 w-5 text-emerald-500"
                                />
                                <XCircle
                                    v-else
                                    class="mx-auto h-5 w-5 text-neutral-300 dark:text-neutral-600"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Billing Terms -->
    <section class="py-16 md:py-24">
        <div class="container mx-auto px-4">
            <div class="mx-auto max-w-4xl">
                <div class="mb-10 text-center">
                    <div class="mb-3 inline-block rounded-full bg-emerald-100 px-4 py-1.5 text-sm font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        Billing &amp; Terms
                    </div>
                    <h2 class="text-3xl font-bold">How Billing Works</h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Card
                        v-for="term in billingTerms"
                        :key="term.title"
                        class="border border-neutral-200 dark:border-neutral-700"
                    >
                        <CardHeader class="pb-2">
                            <CardTitle class="text-base">{{ term.title }}</CardTitle>
                        </CardHeader>
                        <CardContent class="text-sm text-muted-foreground">
                            {{ term.body }}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="relative overflow-hidden py-20 md:py-28">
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
                    Register your school, choose your plan, and start your 14-day free trial today — no payment required to get started.
                </p>
                <div class="flex flex-col items-center justify-center gap-4 sm:flex-row">
                    <a href="/register">
                        <Button size="lg" class="bg-emerald-600 px-10 text-base text-white shadow-lg hover:bg-emerald-700">
                            Start Free Trial →
                        </Button>
                    </a>
                    <a href="/contact">
                        <Button variant="outline" size="lg" class="px-10 text-base">
                            Request a Demo
                        </Button>
                    </a>
                </div>
            </div>
        </div>
    </section>
</template>

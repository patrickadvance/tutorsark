<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
    CardFooter,
} from '@/components/ui/card';
import PricingCalculator from '@/components/PricingCalculator.vue';
import { CheckCircle2 } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        showViewDetails?: boolean;
        showCalculator?: boolean;
        showVolumeDiscounts?: boolean;
    }>(),
    {
        showViewDetails: true,
        showCalculator: true,
        showVolumeDiscounts: true,
    },
);

const scholarModules = [
    'Student Management',
    'Staff Management',
    'Fees Management',
    'Results & Broadsheet',
    'Attendance Tracking',
    'Class Management',
    'Subject Management',
    'Session & Term Management',
    'User Management',
    'Authorization Management',
    'School Configuration',
];

const prestigeOnlyModules = [
    'Timetable Management',
    'Admission Management',
    'Form Builder',
    'ID Card Generation',
    'Document Management',
];
</script>

<template>
    <div class="mx-auto grid max-w-5xl gap-8 md:grid-cols-2">
        <!-- Scholar Plan -->
        <Card class="flex flex-col border border-neutral-200 bg-white shadow-sm transition-all hover:shadow-md dark:border-neutral-700 dark:bg-neutral-800">
            <CardHeader class="pb-6">
                <div class="mb-1 text-sm font-bold uppercase tracking-widest text-neutral-400">Scholar</div>
                <CardTitle class="text-3xl font-bold">Core Operations</CardTitle>
                <CardDescription class="mt-2 text-base">
                    The core modules covering day-to-day school operations.
                </CardDescription>
            </CardHeader>
            <CardContent class="flex flex-col flex-1 space-y-6">
                <!-- Pricing -->
                <div class="rounded-xl bg-neutral-50 p-5 space-y-3 dark:bg-neutral-900/60">
                    <div>
                        <div class="text-sm text-muted-foreground">Onboarding Fee</div>
                        <div class="text-xl font-semibold">₦150,000</div>
                        <div class="text-sm text-muted-foreground">one-time, Year 1 only</div>
                    </div>
                    <div class="border-t border-neutral-200 pt-3 dark:border-neutral-700">
                        <div class="text-sm text-muted-foreground">Session Setup Fee</div>
                        <div class="text-xl font-semibold">₦100,000</div>
                        <div class="text-sm text-muted-foreground">per academic session</div>
                    </div>
                    <div class="border-t border-neutral-200 pt-3 dark:border-neutral-700">
                        <div class="text-sm font-bold text-muted-foreground">Per Academic Class</div>
                        <div class="text-3xl font-bold text-primary">₦60,000</div>
                        <div class="text-sm text-muted-foreground">per academic session</div>
                        <div class="text-xs font-semibold text-muted-foreground">volume discounts apply — see table below</div>
                    </div>
                </div>

                <!-- Included Modules -->
                <div>
                    <div class="mb-3 text-xs font-bold uppercase tracking-widest text-neutral-400">Included Modules</div>
                    <div class="space-y-2">
                        <div
                            v-for="mod in scholarModules"
                            :key="mod"
                            class="flex items-center gap-2 text-sm"
                        >
                            <CheckCircle2 class="h-4 w-4 shrink-0 text-primary" />
                            <span>{{ mod }}</span>
                        </div>
                    </div>
                </div>
            </CardContent>
            <CardFooter class="mt-6 flex flex-col gap-6">
                <a v-if="showViewDetails" href="/pricing" class="mt-auto block w-full">
                    <Button
                        variant="outline"
                        class="w-full border-neutral-300 hover:bg-neutral-50 dark:border-neutral-700 dark:hover:bg-neutral-500/10"
                        size="lg"
                    >
                        View Full Details
                    </Button>
                </a>
                <a href="/contact" class="mt-auto block w-full">
                    <Button class="w-full bg-primary text-white hover:bg-primary-dark" size="lg">
                        Get Started with Scholar
                    </Button>
                </a>
            </CardFooter>
        </Card>

        <!-- Prestige Plan -->
        <Card class="relative flex flex-col border-2 border-emerald-500 bg-white shadow-xl shadow-emerald-100 dark:bg-neutral-800 dark:shadow-emerald-900/20">
            <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                <span class="rounded-full bg-emerald-600 px-4 py-1 text-xs font-bold uppercase tracking-widest text-white shadow">
                    Most Popular
                </span>
            </div>
            <CardHeader class="pb-6 pt-8">
                <div class="mb-1 text-sm font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Prestige</div>
                <CardTitle class="text-3xl font-bold">Full Suite</CardTitle>
                <CardDescription class="mt-2 text-base">
                    Everything in Scholar, plus advanced tools for larger and more complex institutions.
                </CardDescription>
            </CardHeader>
            <CardContent class="flex flex-col flex-1 space-y-6">
                <!-- Pricing -->
                <div class="rounded-xl bg-emerald-50 p-5 space-y-3 dark:bg-emerald-950/50">
                    <div>
                        <div class="text-sm text-muted-foreground">Onboarding Fee</div>
                        <div class="text-xl font-semibold">₦200,000</div>
                        <div class="text-sm text-muted-foreground">one-time, Year 1 only</div>
                    </div>
                    <div class="border-t border-emerald-200 pt-3 dark:border-emerald-800">
                        <div class="text-sm text-muted-foreground">Session Setup Fee</div>
                        <div class="text-xl font-semibold">₦150,000</div>
                        <div class="text-sm text-muted-foreground">per academic session</div>
                    </div>
                    <div class="border-t border-emerald-200 pt-3 dark:border-emerald-800">
                        <div class="text-sm font-bold text-muted-foreground">Per Academic Class</div>
                        <div class="text-3xl font-bold text-emerald-700 dark:text-emerald-300">₦90,000</div>
                        <div class="text-sm text-muted-foreground">per academic session</div>
                        <div class="text-xs font-semibold text-muted-foreground">volume discounts apply — see table below</div>
                    </div>
                </div>

                <!-- Additional Modules -->
                <div>
                    <div class="mb-3 text-xs font-bold uppercase tracking-widest text-neutral-400">In addition to Scholar</div>
                    <div class="space-y-2">
                        <div
                            v-for="mod in prestigeOnlyModules"
                            :key="mod"
                            class="flex items-center gap-2 text-sm"
                        >
                            <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <span>{{ mod }}</span>
                        </div>
                    </div>
                </div>
            </CardContent>
            <CardFooter class="mt-6 flex flex-col gap-6">
                <a v-if="showViewDetails" href="/pricing" class="mt-auto block w-full">
                    <Button
                        variant="outline"
                        class="w-full border-emerald-300 hover:bg-emerald-50 dark:border-emerald-700 dark:hover:bg-emerald-500/10"
                        size="lg"
                    >
                        View Full Details
                    </Button>
                </a>
                <a href="/contact" class="mt-auto block w-full">
                    <Button class="w-full bg-emerald-600 text-white hover:bg-emerald-700" size="lg">
                        Get Started with Prestige
                    </Button>
                </a>
            </CardFooter>
        </Card>
    </div>

    <p v-if="showVolumeDiscounts" class="mt-8 text-center text-sm text-neutral-500">
        Volume discounts for 16+ class arms. Onboarding fee is a one-time Year 1 cost only.
        <a href="/pricing" class="ml-1 font-medium text-emerald-600 underline-offset-4 hover:underline dark:text-emerald-400">
            Full pricing breakdown →
        </a>
    </p>

    <div v-if="showCalculator" class="mt-10 flex justify-center">
        <PricingCalculator />
    </div>
</template>

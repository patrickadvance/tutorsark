<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Button } from '@/components/ui/button';
import { AlertTriangle, CreditCard } from 'lucide-vue-next';
import { Head, Link } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Subscription Required', href: '/subscription-required' },
];
</script>

<template>
    <Head title="Subscription Required" />

    <SchoolLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-3xl p-4 md:p-6">
            <div class="overflow-hidden rounded-2xl border bg-background shadow-sm">
                <div class="border-b bg-amber-50/70 px-6 py-5 dark:bg-amber-950/20">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/30">
                            <AlertTriangle class="h-5 w-5 text-amber-700 dark:text-amber-400" />
                        </div>
                        <div>
                            <h1 class="text-xl font-semibold">Active Subscription Required</h1>
                            <p class="text-sm text-muted-foreground">
                                Your school does not currently have an active or trial subscription.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 px-6 py-6 text-sm text-muted-foreground">
                    <p>
                        Access to school modules is restricted until a valid subscription is available.
                        You can subscribe, renew, or cancel from your subscription management page.
                    </p>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <Link href="/subscription">
                            <Button class="w-full sm:w-auto">
                                <CreditCard class="mr-2 h-4 w-4" />
                                Manage Subscription
                            </Button>
                        </Link>
                        <Link href="/">
                            <Button variant="outline" class="w-full sm:w-auto">Back to Home</Button>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </SchoolLayout>
</template>

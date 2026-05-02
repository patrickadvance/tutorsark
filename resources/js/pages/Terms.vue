<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle, CheckCircle2,
    FileText, Mail, Phone, MapPin, Scale,
} from 'lucide-vue-next';

defineOptions({ layout: MarketingLayout });

const toc = [
    { id: 'acceptance', label: 'Acceptance of Terms' },
    { id: 'service', label: 'Service Description' },
    { id: 'obligations', label: 'User Obligations' },
    { id: 'billing', label: 'Subscription & Payment' },
    { id: 'privacy', label: 'Data Protection' },
    { id: 'liability', label: 'Limitation of Liability' },
    { id: 'governing-law', label: 'Governing Law' },
    { id: 'contact', label: 'Contact Information' },
];
</script>

<template>
    <Head title="Terms of Service — TutorsArk">
        <meta name="description" content="Read the TutorsArk terms of service for access, billing, and usage conditions." />
    </Head>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-neutral-950 py-14 md:py-20">
        <div class="absolute inset-0 pointer-events-none opacity-[0.08]" style="background-image: radial-gradient(circle, #ffffff 2px, transparent 2px); background-size: 32px 32px;"></div>
        <div class="container relative mx-auto px-4 text-center">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-semibold text-emerald-400">
                <FileText class="h-4 w-4" />
                Legal
            </div>
            <h1 class="mb-4 text-4xl font-bold text-white sm:text-5xl">Terms of Service</h1>
            <p class="mx-auto max-w-4xl text-lg text-neutral-300">
                Please read these terms carefully before using our platform
            </p>
        </div>
    </section>

    <!-- Content with TOC -->
    <section class="py-12 md:py-16">
        <div class="container mx-auto max-w-6xl px-4">
            <div class="lg:grid lg:grid-cols-4 lg:gap-12">

                <!-- Sticky TOC (desktop) -->
                <aside class="hidden lg:block">
                    <div class="sticky top-24 rounded-2xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                        <p class="mb-3 text-xs font-bold uppercase tracking-widest text-gray-500 dark:text-gray-400">On this page</p>
                        <nav class="space-y-1">
                            <a v-for="item in toc" :key="item.id" :href="`#${item.id}`"
                               class="block rounded-lg px-3 py-2 text-sm text-gray-600 transition-colors hover:bg-emerald-50 hover:text-emerald-700 dark:text-gray-400 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-300">
                                {{ item.label }}
                            </a>
                        </nav>
                    </div>
                </aside>

                <!-- Main content -->
                <div class="space-y-12 lg:col-span-3">

                    <!-- Effective Date Banner -->
                    <div class="rounded-r-xl border-l-4 border-amber-500 bg-linear-to-r from-amber-50 to-yellow-50 p-6 shadow-sm dark:from-amber-900/20 dark:to-yellow-900/20">
                        <div class="flex items-start gap-4">
                            <AlertTriangle class="h-6 w-6 shrink-0 text-amber-600 dark:text-amber-400" />
                            <div>
                                <p class="mb-1 text-base font-bold text-gray-900 dark:text-white">Effective Date: May 2, 2026</p>
                                <p class="text-sm text-gray-700 dark:text-gray-300">By accessing or using TutorsArk, you agree to be bound by these Terms of Service</p>
                            </div>
                        </div>
                    </div>

                    <!-- 1. Acceptance -->
                    <section id="acceptance">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">1</span>
                            Acceptance of Terms
                        </h2>
                        <p class="mb-4 leading-relaxed text-gray-700 dark:text-gray-300">
                            By accessing and using TutorsArk ("the Service," "Platform," or "System"), you accept and agree to be bound by the terms and provisions of this agreement. If you do not agree to these Terms of Service, please do not use the Service.
                        </p>
                        <div class="rounded-xl border border-emerald-200 bg-linear-to-r from-emerald-50 to-teal-50 p-5 dark:border-emerald-800/50 dark:from-emerald-900/20 dark:to-teal-900/20">
                            <p class="flex items-center gap-3 text-sm font-medium text-gray-900 dark:text-gray-100">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                These terms apply to all users — schools, administrators, teachers, students, and parents.
                            </p>
                        </div>
                    </section>

                    <!-- 2. Service Description -->
                    <section id="service">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">2</span>
                            Service Description
                        </h2>
                        <p class="mb-5 text-gray-700 dark:text-gray-300">TutorsArk is a comprehensive, multi-tenant school management platform currently providing the following modules:</p>
                        <div class="grid gap-3 md:grid-cols-2">
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Admission Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Student Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Fees Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Result Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Attendance Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Class Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Timetable Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Subject Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Staff Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Session Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Authorization Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">ID Card Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Form Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Document Management</span>
                            </div>
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">User Management</span>
                            </div>
                        </div>
                    </section>

                    <!-- 3. User Obligations -->
                    <section id="obligations">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">3</span>
                            User Obligations
                        </h2>
                        <p class="mb-5 text-gray-700 dark:text-gray-300">As a user of the Service, you agree to:</p>
                        <div class="space-y-4">
                            <div class="border-l-4 border-emerald-600 pl-5">
                                <h3 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Account Security</h3>
                                <ul class="space-y-1.5 text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Maintain the confidentiality of your login credentials</li>
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Notify us immediately of any unauthorised access</li>
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Use strong, unique passwords and not share your account</li>
                                </ul>
                            </div>
                            <div class="border-l-4 border-emerald-600 pl-5">
                                <h3 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Acceptable Use</h3>
                                <ul class="space-y-1.5 text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Use the Service only for lawful purposes</li>
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Not attempt to gain unauthorised access to any part of the system</li>
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Not upload malicious code, viruses, or disruptive content</li>
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Respect the privacy and data of all other users</li>
                                </ul>
                            </div>
                            <div class="border-l-4 border-emerald-600 pl-5">
                                <h3 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Data Accuracy</h3>
                                <ul class="space-y-1.5 text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Provide accurate and current information</li>
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Update your information promptly when it changes</li>
                                    <li class="flex items-center gap-2 text-sm"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Ensure student information is accurate and duly authorised</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <!-- 4. Subscription & Payment -->
                    <section id="billing">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">4</span>
                            Subscription and Payment Terms
                        </h2>
                        <div class="space-y-4">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">Billing Model</h3>
                                <ul class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />TutorsArk uses session-based billing — you are invoiced once per academic session</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Each payment covers a session setup fee, a per-class-arm fee, and a one-time onboarding fee in Year 1</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Payment unlocks 12 months of platform access from the date it is confirmed</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />All fees are quoted and payable in Nigerian Naira (₦)</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Payment must be confirmed before onboarding or session renewal begins</li>
                                </ul>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">Onboarding Fee</h3>
                                <ul class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />A one-time onboarding fee is charged in Year 1 only (Scholar: ₦150,000 / Prestige: ₦200,000)</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />The onboarding fee covers workspace configuration, data migration, and staff training</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />It is not charged on renewal for subsequent sessions</li>
                                </ul>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">Non-Renewal & Data Access</h3>
                                <ul class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />If you choose not to renew, your account remains in read-only mode for 30 days after expiry</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />A full data export can be requested at no charge during this 30-day window</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />After 30 days the account is deactivated; data is retained for a further 60 days before permanent deletion</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />Pricing may be adjusted at renewal; TutorsArk will notify schools at least 30 days in advance of any changes</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <!-- 5. Data Protection -->
                    <section id="privacy">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">5</span>
                            Data Protection and Privacy
                        </h2>
                        <p class="mb-4 text-gray-700 dark:text-gray-300">
                            We are committed to protecting your personal data in accordance with Nigerian data protection laws, including NDPR 2019 and the Nigeria Data Protection Act 2023.
                        </p>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                            <h3 class="mb-4 font-semibold text-gray-900 dark:text-white">Key Privacy Commitments</h3>
                            <div class="grid gap-2.5 md:grid-cols-2">
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />Secure data encryption in transit and at rest</div>
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />Regular security audits and penetration testing</div>
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />NDPR / NDPA compliance and NITDA registration</div>
                                <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />72-hour data breach notification</div>
                            </div>
                            <p class="mt-4 text-sm text-gray-700 dark:text-gray-300">
                                For full details, see our
                                <Link href="/privacy-policy" class="font-semibold text-emerald-600 hover:underline dark:text-emerald-400">Privacy Policy</Link>.
                            </p>
                        </div>
                    </section>

                    <!-- 6. Limitation of Liability -->
                    <section id="liability">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">6</span>
                            Limitation of Liability
                        </h2>
                        <div class="rounded-r-xl border-l-4 border-amber-500 bg-linear-to-r from-amber-50 to-yellow-50 p-6 shadow-sm dark:from-amber-900/20 dark:to-yellow-900/20">
                            <p class="mb-2 font-semibold text-gray-900 dark:text-white">IMPORTANT: Please read this section carefully.</p>
                            <p class="text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                                To the maximum extent permitted by applicable law, TutorsArk shall not be liable for any indirect, incidental, special, consequential, or punitive damages, including loss of profits, data, use, goodwill, or other intangible losses resulting from your access to or use of (or inability to access or use) the Service.
                            </p>
                        </div>
                    </section>

                    <!-- 7. Governing Law -->
                    <section id="governing-law">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">7</span>
                            Governing Law
                        </h2>
                        <p class="mb-4 text-gray-700 dark:text-gray-300">
                            These Terms shall be governed by and construed in accordance with the laws of the Federal Republic of Nigeria, without regard to its conflict of law provisions.
                        </p>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                            <p class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <Scale class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                Any disputes arising from these Terms are subject to the exclusive jurisdiction of the courts of Nigeria.
                            </p>
                        </div>
                    </section>

                    <!-- 8. Contact Information -->
                    <section id="contact">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">8</span>
                            Contact Information
                        </h2>
                        <p class="mb-5 text-gray-700 dark:text-gray-300">If you have questions about these Terms of Service, please contact us:</p>
                        <div class="grid gap-4 md:grid-cols-3">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-center dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 dark:bg-neutral-800">
                                    <Mail class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">Email</p>
                                <a href="mailto:legal@tutorsark.com" class="font-medium text-gray-900 hover:text-emerald-600 dark:text-white dark:hover:text-emerald-400">legal@tutorsark.com</a>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-center dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 dark:bg-neutral-800">
                                    <Phone class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">Phone</p>
                                <a href="tel:+2348101300226" class="font-medium text-gray-900 hover:text-emerald-600 dark:text-white dark:hover:text-emerald-400">+234 810 130 0226</a>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-center dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 dark:bg-neutral-800">
                                    <MapPin class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">Address</p>
                                <p class="font-medium text-gray-900 dark:text-white">Abuja, Nigeria</p>
                            </div>
                        </div>
                    </section>

                    <!-- Acceptance confirmation -->
                    <div class="rounded-2xl bg-neutral-950 p-6 text-center text-white">
                        <CheckCircle2 class="mx-auto mb-3 h-10 w-10" />
                        <p class="text-sm">
                            By using TutorsArk, you acknowledge that you have read, understood, and agree to be bound by these Terms of Service.
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </section>
</template>

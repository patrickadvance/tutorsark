<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    AlertCircle, Ban, BookOpen, CheckCircle2, CreditCard, Database,
    Download, Edit, Eye, Lock, Mail, MapPin, MessageSquare, Scale, Shield,
} from 'lucide-vue-next';

defineOptions({ layout: MarketingLayout });

const toc = [
    { id: 'introduction', label: 'Introduction' },
    { id: 'data-controller', label: 'Data Controller' },
    { id: 'data-collected', label: 'Data We Collect' },
    { id: 'data-usage', label: 'How We Use Your Data' },
    { id: 'your-rights', label: 'Your Rights' },
    { id: 'data-security', label: 'Data Security' },
    { id: 'contact', label: 'Contact Us' },
];
</script>

<template>
    <Head title="Privacy Policy — TutorsArk">
        <meta name="description" content="Read the TutorsArk privacy policy covering how data is collected, stored, and protected in compliance with NDPR and NDPA." />
    </Head>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-neutral-950 py-14 md:py-20">
        <div class="absolute inset-0 pointer-events-none opacity-[0.08]" style="background-image: radial-gradient(circle, #ffffff 2px, transparent 2px); background-size: 32px 32px;"></div>
        <div class="container relative mx-auto px-4 text-center">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-semibold text-emerald-400">
                <Shield class="h-4 w-4" />
                Legal
            </div>
            <h1 class="mb-4 text-4xl font-bold text-white sm:text-5xl">Privacy Policy</h1>
            <p class="mx-auto max-w-4xl text-lg text-neutral-300">
                How we collect, use, and protect your personal data in compliance with Nigerian laws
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

                    <!-- Last Updated -->
                    <div class="rounded-r-xl border-l-4 border-emerald-600 bg-linear-to-r from-emerald-50 to-teal-50 p-6 shadow-sm dark:from-emerald-900/20 dark:to-teal-900/20">
                        <div class="flex items-start gap-4">
                            <AlertCircle class="h-6 w-6 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <div>
                                <p class="mb-1 text-base font-bold text-gray-900 dark:text-white">Last Updated: May 12, 2026</p>
                                <p class="text-sm text-gray-700 dark:text-gray-300">This policy complies with NDPR 2019 and Nigeria Data Protection Act (NDPA) 2023</p>
                            </div>
                        </div>
                    </div>

                    <!-- 1. Introduction -->
                    <section id="introduction">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">1</span>
                            Introduction
                        </h2>
                        <p class="mb-4 leading-relaxed text-gray-700 dark:text-gray-300">
                            TutorsArk ("we," "us," or "our") is committed to protecting your privacy and ensuring the security of your personal data. This Privacy Policy explains how we collect, use, store, and protect your information in compliance with:
                        </p>
                        <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                            <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Nigeria Data Protection Regulation (NDPR) 2019</li>
                            <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Nigeria Data Protection Act (NDPA) 2023</li>
                            <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />International data protection standards where applicable</li>
                        </ul>
                    </section>

                    <!-- 2. Data Controller -->
                    <section id="data-controller">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">2</span>
                            Data Controller Information
                        </h2>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-6 dark:border-neutral-700 dark:bg-neutral-900/50">
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">Data Controller</p>
                                    <p class="font-medium text-gray-900 dark:text-white">TutorsArk</p>
                                </div>
                                <div>
                                    <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">Contact Email</p>
                                    <a href="mailto:privacy@tutorsark.com" class="font-medium text-gray-900 hover:text-emerald-600 dark:text-white dark:hover:text-emerald-400">privacy@tutorsark.com</a>
                                </div>
                                <div>
                                    <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">Data Protection Officer</p>
                                    <p class="font-medium text-gray-900 dark:text-white">Available upon request</p>
                                </div>
                                <div>
                                    <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">NITDA Registration</p>
                                    <p class="font-medium text-gray-900 dark:text-white">Registered with NITDA</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 3. Personal Data We Collect -->
                    <section id="data-collected">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">3</span>
                            Personal Data We Collect
                        </h2>
                        <p class="mb-6 text-gray-700 dark:text-gray-300">We collect and process the following categories of personal data with your consent and for legitimate purposes:</p>
                        <div class="space-y-5">
                            <div class="border-l-4 border-emerald-600 pl-5">
                                <h3 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">Identity Information</h3>
                                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Full name, date of birth, gender</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />National identification number (where legally required)</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Passport photograph</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Guardian / Parent information (for minors)</li>
                                </ul>
                            </div>
                            <div class="border-l-4 border-emerald-600 pl-5">
                                <h3 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">Contact Information</h3>
                                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Email address, phone number</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Physical address, postal code</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Emergency contact details</li>
                                </ul>
                            </div>
                            <div class="border-l-4 border-emerald-600 pl-5">
                                <h3 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">Academic Information</h3>
                                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Student enrolment details, class information</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Academic performance records, grades, assessments</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Attendance records</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Disciplinary records (if applicable)</li>
                                </ul>
                            </div>
                            <div class="border-l-4 border-emerald-600 pl-5">
                                <h3 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">Financial Information</h3>
                                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Fee payment records</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Bank account details (for staff salary payments)</li>
                                    <li class="flex items-center gap-2"><CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />Transaction history</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <!-- 4. How We Use Your Data -->
                    <section id="data-usage">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">4</span>
                            How We Use Your Data
                        </h2>
                        <p class="mb-5 text-gray-700 dark:text-gray-300">We process your personal data for the following lawful purposes:</p>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mb-3 flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                        <BookOpen class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <h3 class="font-semibold text-gray-900 dark:text-white">Educational Management</h3>
                                </div>
                                <ul class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                                    <li>• Student enrolment &amp; registration</li>
                                    <li>• Academic performance tracking</li>
                                    <li>• Attendance monitoring</li>
                                </ul>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mb-3 flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                        <MessageSquare class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <h3 class="font-semibold text-gray-900 dark:text-white">Communication</h3>
                                </div>
                                <ul class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                                    <li>• Parent-teacher notifications</li>
                                    <li>• School announcements</li>
                                    <li>• Emergency alerts</li>
                                </ul>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mb-3 flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                        <CreditCard class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <h3 class="font-semibold text-gray-900 dark:text-white">Financial Processing</h3>
                                </div>
                                <ul class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                                    <li>• Fee collection &amp; billing</li>
                                    <li>• Payment processing</li>
                                    <li>• Financial reporting</li>
                                </ul>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mb-3 flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                        <Scale class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <h3 class="font-semibold text-gray-900 dark:text-white">Legal Compliance</h3>
                                </div>
                                <ul class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                                    <li>• Meeting regulatory requirements</li>
                                    <li>• Data protection compliance</li>
                                    <li>• Record keeping obligations</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <!-- 5. Your Rights -->
                    <section id="your-rights">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">5</span>
                            Your Rights Under NDPR/NDPA
                        </h2>
                        <p class="mb-5 text-gray-700 dark:text-gray-300">As a data subject in Nigeria, you have the following rights:</p>
                        <div class="space-y-3">
                            <div class="flex items-start gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                    <Eye class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <div>
                                    <h3 class="mb-1 font-semibold text-gray-900 dark:text-white">Right to Access</h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Request access to your personal data we hold</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                    <Edit class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <div>
                                    <h3 class="mb-1 font-semibold text-gray-900 dark:text-white">Right to Rectification</h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Correct inaccurate or incomplete data</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                    <svg class="h-5 w-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </div>
                                <div>
                                    <h3 class="mb-1 font-semibold text-gray-900 dark:text-white">Right to Erasure</h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Request deletion of your data (subject to legal obligations)</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                    <Download class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <div>
                                    <h3 class="mb-1 font-semibold text-gray-900 dark:text-white">Right to Data Portability</h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Receive your data in a structured, machine-readable format</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/30">
                                    <Ban class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <div>
                                    <h3 class="mb-1 font-semibold text-gray-900 dark:text-white">Right to Object</h3>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Object to certain types of data processing</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 6. Data Security -->
                    <section id="data-security">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">6</span>
                            Data Security Measures
                        </h2>
                        <p class="mb-5 text-gray-700 dark:text-gray-300">We implement robust technical and organisational measures to protect your data:</p>
                        <div class="grid gap-4 md:grid-cols-3">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-center dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/30">
                                    <Lock class="h-7 w-7 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <h3 class="mb-2 font-semibold text-gray-900 dark:text-white">Encryption</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">All data encrypted in transit (TLS) and at rest (AES-256)</p>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-center dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/30">
                                    <Shield class="h-7 w-7 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <h3 class="mb-2 font-semibold text-gray-900 dark:text-white">Access Controls</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">Role-based permissions with full audit trails</p>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-center dark:border-neutral-700 dark:bg-neutral-900/50">
                                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/30">
                                    <Database class="h-7 w-7 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <h3 class="mb-2 font-semibold text-gray-900 dark:text-white">Regular Backups</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">Automated daily backups with point-in-time recovery</p>
                            </div>
                        </div>
                    </section>

                    <!-- 7. Contact -->
                    <section id="contact">
                        <h2 class="mb-5 flex items-center text-2xl font-bold text-gray-900 dark:text-white">
                            <span class="mr-4 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-emerald-100 to-emerald-50 text-base font-bold text-emerald-700 shadow-sm ring-2 ring-emerald-100 dark:from-emerald-900/30 dark:to-emerald-800/20 dark:text-emerald-300 dark:ring-emerald-900/20">7</span>
                            Contact Us
                        </h2>
                        <p class="mb-5 text-gray-700 dark:text-gray-300">If you have questions about this Privacy Policy or wish to exercise your rights:</p>
                        <div class="rounded-xl border border-emerald-200 bg-linear-to-r from-emerald-50 to-teal-50 p-6 shadow-sm dark:border-emerald-800/50 dark:from-emerald-900/20 dark:to-teal-900/20">
                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="flex items-center gap-3">
                                    <Mail class="h-6 w-6 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <div>
                                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Email</p>
                                        <a href="mailto:privacy@tutorsark.com" class="font-medium text-gray-900 hover:text-emerald-600 dark:text-white dark:hover:text-emerald-400">privacy@tutorsark.com</a>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <MapPin class="h-6 w-6 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <div>
                                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Address</p>
                                        <p class="font-medium text-gray-900 dark:text-white">Abuja, Nigeria</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                </div>
            </div>
        </div>
    </section>
</template>

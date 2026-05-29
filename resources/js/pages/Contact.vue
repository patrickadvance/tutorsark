<script setup lang="ts">
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Head, Link } from '@inertiajs/vue3';
import {
    CheckCircle2, Clock, Facebook, Instagram, Linkedin,
    Mail, MapPin, Phone, Send, Twitter,
} from 'lucide-vue-next';
import { reactive, ref } from 'vue';

defineOptions({ layout: MarketingLayout });

const form = reactive({ name: '', email: '', phone: '', subject: '', message: '' });
const submitted = ref(false);
const loading = ref(false);

function handleSubmit() {
    loading.value = true;

    const subjectMap: Record<string, string> = {
        demo: 'Request a Demo',
        sales: 'Sales & Pricing',
        support: 'Technical Support',
        partnership: 'Partnership Opportunities',
        feedback: 'Product Feedback',
        general: 'General Inquiry',
        other: 'Other',
    };

    const emailSubject = subjectMap[form.subject] ?? 'TutorsArk Inquiry';
    const body = [
        `Name: ${form.name}`,
        `Email: ${form.email}`,
        `Phone: ${form.phone || 'N/A'}`,
        '',
        form.message,
    ].join('\n');

    const mailto = `mailto:support@tutorsark.com?subject=${encodeURIComponent(emailSubject)}&body=${encodeURIComponent(body)}`;
    window.location.href = mailto;

    loading.value = false;
    submitted.value = true;
}
</script>

<template>
    <Head title="Contact — TutorsArk">
        <meta name="description" content="Contact TutorsArk for product demos, pricing guidance, and implementation support for your school." />
    </Head>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-neutral-950 py-14 md:py-20">
        <div class="absolute inset-0 pointer-events-none opacity-[0.08]" style="background-image: radial-gradient(circle, #ffffff 2px, transparent 2px); background-size: 32px 32px;"></div>
        <div class="container relative mx-auto px-4 text-center">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-4 py-1.5 text-sm font-semibold text-emerald-400">
                <Mail class="h-4 w-4" />
                Contact Us
            </div>
            <h1 class="mb-4 text-4xl font-bold text-white sm:text-5xl">Get in Touch</h1>
            <p class="mx-auto max-w-4xl text-lg text-neutral-300">
                We'd love to hear from you. Send us a message and we'll respond within 24 hours on business days.
            </p>
        </div>
    </section>

    <!-- Content -->
    <section class="py-14 md:py-20">
        <div class="container mx-auto px-4">
            <div class="grid gap-8 lg:grid-cols-3">

                <!-- Contact Form -->
                <div class="lg:col-span-2">

                    <!-- Success State -->
                    <div v-if="submitted" class="flex flex-col items-center rounded-3xl border border-emerald-200 bg-emerald-50 px-8 py-16 text-center dark:border-emerald-800/50 dark:bg-emerald-900/20">
                        <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/40">
                            <CheckCircle2 class="h-8 w-8 text-emerald-600 dark:text-emerald-400" />
                        </div>
                        <h2 class="mb-2 text-2xl font-bold text-gray-900 dark:text-white">Message Sent!</h2>
                        <p class="mb-6 max-w-sm text-gray-600 dark:text-gray-400">
                            Your email draft has been opened and prefilled for support@tutorsark.com. Send it to reach our team.
                        </p>
                        <Button variant="outline" @click="submitted = false">Send another message</Button>
                    </div>

                    <!-- Form -->
                    <div v-else class="rounded-3xl border border-gray-200 bg-white p-8 shadow-xl dark:border-neutral-700 dark:bg-neutral-900 md:p-10">
                        <div class="mb-8">
                            <h2 class="mb-1 text-2xl font-bold text-gray-900 dark:text-white md:text-3xl">Send us a Message</h2>
                            <p class="text-gray-500 dark:text-gray-400">Fill out the form below and we'll be in touch shortly.</p>
                        </div>

                        <form class="space-y-5" @submit.prevent="handleSubmit">
                            <!-- Name & Email -->
                            <div class="grid gap-5 md:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="name">Full Name <span class="text-emerald-600 dark:text-emerald-400">*</span></Label>
                                    <Input
                                        id="name"
                                        v-model="form.name"
                                        type="text"
                                        required
                                        placeholder="e.g. Amaka Johnson"
                                        class="h-11"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="email">Email Address <span class="text-emerald-600 dark:text-emerald-400">*</span></Label>
                                    <Input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        required
                                        placeholder="you@school.edu.ng"
                                        class="h-11"
                                    />
                                </div>
                            </div>

                            <!-- Phone & Subject -->
                            <div class="grid gap-5 md:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="phone">Phone Number</Label>
                                    <Input
                                        id="phone"
                                        v-model="form.phone"
                                        type="tel"
                                        placeholder="+234 810 000 0000"
                                        class="h-11"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label for="subject">Subject <span class="text-emerald-600 dark:text-emerald-400">*</span></Label>
                                    <Select v-model="form.subject" required>
                                        <SelectTrigger id="subject" class="h-11">
                                            <SelectValue placeholder="Select a subject" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="demo">Request a Demo</SelectItem>
                                            <SelectItem value="sales">Sales &amp; Pricing</SelectItem>
                                            <SelectItem value="support">Technical Support</SelectItem>
                                            <SelectItem value="partnership">Partnership Opportunities</SelectItem>
                                            <SelectItem value="feedback">Feedback</SelectItem>
                                            <SelectItem value="general">General Inquiry</SelectItem>
                                            <SelectItem value="other">Other</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <!-- Message -->
                            <div class="space-y-2">
                                <Label for="message">Message <span class="text-emerald-600 dark:text-emerald-400">*</span></Label>
                                <Textarea
                                    id="message"
                                    v-model="form.message"
                                    rows="5"
                                    required
                                    placeholder="Tell us more about your inquiry, school size, or what you'd like to achieve..."
                                    class="resize-none"
                                />
                            </div>

                            <!-- Privacy notice -->
                            <div class="border-l-4 border-emerald-600 bg-emerald-50 px-5 py-4 text-sm text-gray-700 dark:bg-emerald-900/20 dark:text-gray-300">
                                By submitting, you agree to our
                                <Link href="/privacy-policy" class="font-semibold text-emerald-600 hover:underline dark:text-emerald-400">Privacy Policy</Link>
                                and consent to data processing in accordance with NDPR and NDPA.
                            </div>

                            <!-- Submit -->
                            <Button
                                type="submit"
                                :disabled="loading"
                                class="h-12 w-full bg-emerald-600 text-base font-semibold hover:bg-emerald-700"
                            >
                                <Send v-if="!loading" class="mr-2 h-5 w-5" />
                                <span v-if="loading" class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                                {{ loading ? 'Opening…' : 'Open Email Draft' }}
                            </Button>
                        </form>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">

                    <!-- Contact Info Card -->
                    <div class="rounded-3xl bg-neutral-950 p-8 text-white shadow-xl">
                        <h3 class="mb-6 text-xl font-bold">Contact Information</h3>
                        <div class="space-y-5">
                            <div class="flex items-start gap-4">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white/20">
                                    <Mail class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="mb-0.5 text-sm text-neutral-400">Email</p>
                                    <a href="mailto:support@tutorsark.com" class="font-medium hover:underline">support@tutorsark.com</a>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white/20">
                                    <Phone class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="mb-0.5 text-sm text-neutral-400">Phone</p>
                                    <a href="tel:+2348101300226" class="font-medium hover:underline">+234 810 130 0226</a>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white/20">
                                    <MapPin class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="mb-0.5 text-sm text-neutral-400">Address</p>
                                    <p class="font-medium">Abuja, Nigeria</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white/20">
                                    <Clock class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="mb-0.5 text-sm text-neutral-400">Business Hours</p>
                                    <p class="font-medium">Mon – Fri: 9:00 AM – 6:00 PM</p>
                                    <p class="text-sm text-neutral-400">GMT+1 (WAT)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick FAQ -->
                    <div class="rounded-3xl border border-gray-200 bg-white p-7 shadow-lg dark:border-neutral-700 dark:bg-neutral-900">
                        <h3 class="mb-5 text-lg font-bold text-gray-900 dark:text-white">Quick Answers</h3>
                        <div class="space-y-4 text-sm">
                            <div class="border-l-4 border-emerald-600 pl-3">
                                <p class="mb-1 font-semibold text-gray-900 dark:text-white">Response Time</p>
                                <p class="text-gray-600 dark:text-gray-400">We typically respond within 24 hours on business days.</p>
                            </div>
                            <div class="border-l-4 border-emerald-600 pl-3">
                                <p class="mb-1 font-semibold text-gray-900 dark:text-white">Technical Support</p>
                                <p class="text-gray-600 dark:text-gray-400">Urgent issues? Email <a href="mailto:support@tutorsark.com" class="text-emerald-600 hover:underline dark:text-emerald-400">support@tutorsark.com</a>.</p>
                            </div>
                            <div class="border-l-4 border-emerald-600 pl-3">
                                <p class="mb-1 font-semibold text-gray-900 dark:text-white">Request a Demo</p>
                                <p class="text-gray-600 dark:text-gray-400">Select "Request a Demo" as your subject and we'll set one up.</p>
                            </div>
                        </div>
                        <div class="mt-5 border-t border-gray-200 pt-5 dark:border-neutral-700">
                            <Link href="/faq" class="flex items-center justify-center gap-1 text-sm font-semibold text-emerald-600 transition-colors hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300">
                                View all FAQs
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </Link>
                        </div>
                    </div>

                    <!-- Social Links -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-md dark:border-neutral-700 dark:bg-neutral-900">
                        <h3 class="mb-4 text-base font-bold text-gray-900 dark:text-white">Connect With Us</h3>
                        <div class="flex justify-center gap-3">
                            <a href="#" aria-label="Facebook" class="flex h-11 w-11 items-center justify-center rounded-lg bg-gray-100 text-gray-600 transition-colors hover:bg-emerald-100 hover:text-emerald-600 dark:bg-neutral-800 dark:text-gray-400 dark:hover:bg-emerald-900/30 dark:hover:text-emerald-400">
                                <Facebook class="h-5 w-5" />
                            </a>
                            <a href="#" aria-label="Twitter / X" class="flex h-11 w-11 items-center justify-center rounded-lg bg-gray-100 text-gray-600 transition-colors hover:bg-emerald-100 hover:text-emerald-600 dark:bg-neutral-800 dark:text-gray-400 dark:hover:bg-emerald-900/30 dark:hover:text-emerald-400">
                                <Twitter class="h-5 w-5" />
                            </a>
                            <a href="#" aria-label="LinkedIn" class="flex h-11 w-11 items-center justify-center rounded-lg bg-gray-100 text-gray-600 transition-colors hover:bg-emerald-100 hover:text-emerald-600 dark:bg-neutral-800 dark:text-gray-400 dark:hover:bg-emerald-900/30 dark:hover:text-emerald-400">
                                <Linkedin class="h-5 w-5" />
                            </a>
                            <a href="#" aria-label="Instagram" class="flex h-11 w-11 items-center justify-center rounded-lg bg-gray-100 text-gray-600 transition-colors hover:bg-emerald-100 hover:text-emerald-600 dark:bg-neutral-800 dark:text-gray-400 dark:hover:bg-emerald-900/30 dark:hover:text-emerald-400">
                                <Instagram class="h-5 w-5" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

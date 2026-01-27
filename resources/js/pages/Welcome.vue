<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Toaster } from '@/components/ui/sonner';
import { dashboard, login, register } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';
import { useEchoPublic } from '@laravel/echo-vue';
import { toast } from 'vue-sonner';
import {
    Award,
    BarChart3,
    Calendar,
    CheckCircle2,
    Globe,
    GraduationCap,
    MessageSquare,
    Shield,
    Star,
    TrendingUp,
    Users,
    Zap,
} from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);

const features = [
    {
        icon: GraduationCap,
        title: 'Student Management',
        description:
            'Track student progress, attendance, and performance with comprehensive tools designed for excellence.',
    },
    {
        icon: Users,
        title: 'Teacher Portal',
        description:
            'Empower your educators with intuitive tools for course management, grading, and student engagement.',
    },
    {
        icon: Calendar,
        title: 'Schedule & Timetables',
        description:
            'Create and manage class schedules, events, and academic calendars effortlessly.',
    },
    {
        icon: BarChart3,
        title: 'Analytics & Reports',
        description:
            'Make data-driven decisions with comprehensive analytics and customizable reports.',
    },
    {
        icon: MessageSquare,
        title: 'Communication Hub',
        description:
            'Stay connected with students, teachers, and parents through integrated messaging and notifications.',
    },
    {
        icon: Shield,
        title: 'Secure & Compliant',
        description:
            'Enterprise-grade security with regular backups and compliance with education data regulations.',
    },
];

const benefits = [
    'Reduce administrative workload by up to 70%',
    'Improve student engagement and outcomes',
    'Real-time insights and reporting',
    'Multi-tenant architecture for data isolation',
    'Custom domain for your school',
    'Mobile-responsive design',
];

const stats = [
    { label: 'Schools Trust Us', value: '500+', icon: Award },
    { label: 'Students Managed', value: '50K+', icon: Users },
    { label: 'Uptime', value: '99.9%', icon: Zap },
    { label: 'Support Response', value: '<2hrs', icon: MessageSquare },
];

const testimonials = [
    {
        quote: 'TutorsArk has revolutionized how we manage our school. The time saved on admin work is incredible!',
        author: 'Sarah Johnson',
        role: 'Principal, Greenwood Academy',
        rating: 5,
    },
    {
        quote: 'The analytics features help us identify struggling students early and provide targeted support.',
        author: 'Michael Chen',
        role: 'Academic Director, Brighton School',
        rating: 5,
    },
    {
        quote: 'Easy to use, powerful features, and excellent support. Highly recommended for any educational institution.',
        author: 'Emma Williams',
        role: 'Administrator, Sunrise Learning Center',
        rating: 5,
    },
];

const isVisible = ref(false);

const scrollToFeatures = () => {
    document.getElementById('features')?.scrollIntoView({ behavior: 'smooth' });
};

onMounted(() => {
    isVisible.value = true;
});

useEchoPublic('tutorsark', 'SchoolRegistered', (event: any) => {
    toast.success('New School Registered! 🎉', {
        description: `${event.school.name} just joined TutorsArk`,
        duration: 5000,
    });
});
</script>

<template>
    <Head title="Welcome to TutorsArk - Modern School Management System">
        <meta
            name="description"
            content="Transform your school with TutorsArk - the complete school management solution for modern educational institutions."
        />
    </Head>

    <!-- Toast Notifications -->
    <Toaster position="top-left" />

    <div
        class="min-h-screen bg-linear-to-br from-background via-muted/20 to-background"
    >
        <!-- Navigation Header -->
        <header
            class="sticky top-0 z-50 border-b bg-background/95 shadow-sm backdrop-blur supports-backdrop-filter:bg-background/60"
        >
            <div
                class="container mx-auto flex h-16 items-center justify-between px-4"
            >
                <div class="flex items-center gap-3">
                    <AppLogo class="h-8 w-auto" />
                </div>

                <nav class="flex items-center gap-2">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="inline-block"
                    >
                        <Button variant="default" size="default">
                            Dashboard
                        </Button>
                    </Link>
                    <template v-else>
                        <Link :href="login()">
                            <Button variant="ghost" size="default">
                                Log in
                            </Button>
                        </Link>
                        <Link v-if="canRegister" :href="register()">
                            <Button
                                variant="default"
                                size="default"
                                class="shadow-sm"
                            >
                                Get Started Free
                            </Button>
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero Section -->
        <section class="relative overflow-hidden py-20 md:py-32">
            <!-- Background decoration -->
            <div class="absolute inset-0 -z-10 opacity-20">
                <div
                    class="absolute top-20 left-10 h-72 w-72 rounded-full bg-primary blur-3xl"
                ></div>
                <div
                    class="absolute right-10 bottom-20 h-96 w-96 rounded-full bg-primary/50 blur-3xl"
                ></div>
            </div>

            <div class="container mx-auto px-4">
                <div class="mx-auto max-w-4xl text-center">
                    <div
                        class="mb-6 inline-flex items-center gap-2 rounded-full border bg-muted/50 px-4 py-1.5 text-sm font-medium backdrop-blur transition-all hover:shadow-md"
                        :class="{
                            'animate-in duration-500 fade-in slide-in-from-bottom-3':
                                isVisible,
                        }"
                    >
                        <TrendingUp class="h-4 w-4 text-primary" />
                        <span>Join 500+ Schools Already Using TutorsArk</span>
                    </div>

                    <h1
                        class="mb-6 text-4xl font-bold tracking-tight sm:text-5xl md:text-6xl lg:text-7xl"
                        :class="{
                            'animate-in delay-100 duration-700 fade-in slide-in-from-bottom-4':
                                isVisible,
                        }"
                    >
                        Transform Your School with
                        <span
                            class="bg-linear-to-r from-primary to-primary/60 bg-clip-text text-transparent"
                        >
                            Modern Management</span
                        >
                    </h1>

                    <p
                        class="mx-auto mb-8 max-w-3xl text-lg leading-relaxed text-muted-foreground sm:text-xl md:text-2xl"
                        :class="{
                            'animate-in delay-200 duration-700 slide-in-from-bottom-5 fade-in':
                                isVisible,
                        }"
                    >
                        The all-in-one platform for schools, tutoring centers,
                        and educational institutions. Streamline operations,
                        enhance learning, and drive excellence.
                    </p>

                    <div
                        class="flex flex-col items-center justify-center gap-4 sm:flex-row"
                        :class="{
                            'animate-in delay-300 duration-700 fade-in slide-in-from-bottom-6':
                                isVisible,
                        }"
                    >
                        <Link v-if="canRegister" :href="register()">
                            <Button
                                size="lg"
                                class="px-8 text-base shadow-lg transition-shadow hover:shadow-xl"
                            >
                                Start Your Free Trial
                                <span class="ml-2">→</span>
                            </Button>
                        </Link>
                        <Button
                            variant="outline"
                            size="lg"
                            class="px-8 text-base"
                            @click="scrollToFeatures"
                        >
                            Explore Features
                        </Button>
                    </div>

                    <div
                        class="mt-8 flex flex-wrap items-center justify-center gap-6 text-sm text-muted-foreground"
                        :class="{
                            'animate-in delay-500 duration-700 fade-in':
                                isVisible,
                        }"
                    >
                        <div class="flex items-center gap-2">
                            <CheckCircle2 class="h-4 w-4 text-primary" />
                            <span>No credit card required</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <CheckCircle2 class="h-4 w-4 text-primary" />
                            <span>14-day free trial</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <CheckCircle2 class="h-4 w-4 text-primary" />
                            <span>Setup in minutes</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats Section -->
        <section class="border-y bg-muted/50 py-12 backdrop-blur">
            <div class="container mx-auto px-4">
                <div class="grid grid-cols-2 gap-8 md:grid-cols-4">
                    <div
                        v-for="(stat) in stats"
                        :key="stat.label"
                        class="group text-center"
                    >
                        <div
                            class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 transition-colors group-hover:bg-primary/20"
                        >
                            <component
                                :is="stat.icon"
                                class="h-6 w-6 text-primary"
                            />
                        </div>
                        <div
                            class="mb-2 text-3xl font-bold text-primary transition-transform group-hover:scale-110 md:text-4xl"
                        >
                            {{ stat.value }}
                        </div>
                        <div class="text-sm font-medium text-muted-foreground">
                            {{ stat.label }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="scroll-mt-16 py-16 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mb-12 text-center">
                    <div
                        class="mb-4 inline-block rounded-full bg-primary/10 px-4 py-1.5 text-sm font-medium text-primary"
                    >
                        Powerful Features
                    </div>
                    <h2 class="mb-4 text-3xl font-bold sm:text-4xl md:text-5xl">
                        Everything Your School Needs
                    </h2>
                    <p class="mx-auto max-w-2xl text-lg text-muted-foreground">
                        Powerful features designed to simplify school management
                        and enhance the educational experience
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <Card
                        v-for="(feature) in features"
                        :key="feature.title"
                        class="group border-2 transition-all hover:border-primary hover:shadow-lg"
                    >
                        <CardHeader>
                            <div
                                class="mb-4 inline-flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10 transition-colors group-hover:bg-primary group-hover:text-primary-foreground"
                            >
                                <component
                                    :is="feature.icon"
                                    class="h-6 w-6 text-primary transition-colors group-hover:text-primary-foreground"
                                />
                            </div>
                            <CardTitle class="text-xl">{{
                                feature.title
                            }}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-base leading-relaxed">
                                {{ feature.description }}
                            </CardDescription>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </section>

        <!-- Benefits Section -->
        <section class="border-y bg-muted/50 py-16 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mx-auto max-w-5xl">
                    <div class="grid items-center gap-12 md:grid-cols-2">
                        <div>
                            <div
                                class="mb-4 inline-block rounded-full bg-primary/10 px-4 py-1.5 text-sm font-medium text-primary"
                            >
                                Why Choose Us
                            </div>
                            <h2 class="mb-6 text-3xl font-bold sm:text-4xl">
                                Why Schools Choose TutorsArk
                            </h2>
                            <p
                                class="mb-8 text-lg leading-relaxed text-muted-foreground"
                            >
                                Built by educators, for educators. We understand
                                the unique challenges of managing a modern
                                educational institution.
                            </p>

                            <div class="space-y-4">
                                <div
                                    v-for="(benefit) in benefits"
                                    :key="benefit"
                                    class="group flex items-start gap-3"
                                >
                                    <CheckCircle2
                                        class="mt-1 h-5 w-5 shrink-0 text-primary transition-transform group-hover:scale-110"
                                    />
                                    <span class="text-base">{{ benefit }}</span>
                                </div>
                            </div>
                        </div>

                        <Card class="border-2 bg-background shadow-lg">
                            <CardHeader>
                                <div
                                    class="mb-2 inline-flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10"
                                >
                                    <Globe class="h-6 w-6 text-primary" />
                                </div>
                                <CardTitle class="text-2xl"
                                    >Multi-Tenant Architecture</CardTitle
                                >
                                <CardDescription class="text-base">
                                    Each school gets its own isolated
                                    environment
                                </CardDescription>
                            </CardHeader>
                            <CardContent class="space-y-4">
                                <div
                                    class="flex items-start gap-3 rounded-lg p-3 transition-colors hover:bg-muted/50"
                                >
                                    <Globe
                                        class="mt-1 h-5 w-5 shrink-0 text-primary"
                                    />
                                    <div>
                                        <div class="font-medium">
                                            Custom Domain
                                        </div>
                                        <div
                                            class="text-sm text-muted-foreground"
                                        >
                                            yourschool.tutorsark.com
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="flex items-start gap-3 rounded-lg p-3 transition-colors hover:bg-muted/50"
                                >
                                    <Shield
                                        class="mt-1 h-5 w-5 shrink-0 text-primary"
                                    />
                                    <div>
                                        <div class="font-medium">
                                            Complete Data Isolation
                                        </div>
                                        <div
                                            class="text-sm text-muted-foreground"
                                        >
                                            Your data stays private and secure
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="flex items-start gap-3 rounded-lg p-3 transition-colors hover:bg-muted/50"
                                >
                                    <Users
                                        class="mt-1 h-5 w-5 shrink-0 text-primary"
                                    />
                                    <div>
                                        <div class="font-medium">
                                            Unlimited Users
                                        </div>
                                        <div
                                            class="text-sm text-muted-foreground"
                                        >
                                            Add staff, teachers, and students
                                        </div>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials Section -->
        <section class="py-16 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mb-12 text-center">
                    <div
                        class="mb-4 inline-block rounded-full bg-primary/10 px-4 py-1.5 text-sm font-medium text-primary"
                    >
                        Testimonials
                    </div>
                    <h2 class="mb-4 text-3xl font-bold sm:text-4xl">
                        Trusted by Schools Worldwide
                    </h2>
                    <p class="mx-auto max-w-2xl text-lg text-muted-foreground">
                        See what educators are saying about TutorsArk
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-3">
                    <Card
                        v-for="(testimonial, index) in testimonials"
                        :key="index"
                        class="border-2 transition-shadow hover:shadow-lg"
                    >
                        <CardHeader>
                            <div class="mb-2 flex gap-1">
                                <Star
                                    v-for="i in testimonial.rating"
                                    :key="i"
                                    class="h-4 w-4 fill-primary text-primary"
                                />
                            </div>
                            <CardDescription
                                class="text-base leading-relaxed italic"
                            >
                                "{{ testimonial.quote }}"
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div class="font-medium">
                                {{ testimonial.author }}
                            </div>
                            <div class="text-sm text-muted-foreground">
                                {{ testimonial.role }}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="bg-muted/50 py-16 md:py-24">
            <div class="container mx-auto px-4">
                <Card
                    class="mx-auto max-w-4xl border-2 bg-linear-to-br from-primary/5 to-primary/10 shadow-xl"
                >
                    <CardHeader class="pb-6 text-center">
                        <CardTitle
                            class="mb-2 text-3xl sm:text-4xl md:text-5xl"
                        >
                            Ready to Transform Your School?
                        </CardTitle>
                        <CardDescription
                            class="mx-auto max-w-2xl text-base sm:text-lg"
                        >
                            Join hundreds of schools already using TutorsArk to
                            streamline operations and improve outcomes
                        </CardDescription>
                    </CardHeader>
                    <CardContent
                        class="flex flex-col items-center justify-center gap-4 pt-6 sm:flex-row"
                    >
                        <Link v-if="canRegister" :href="register()">
                            <Button
                                size="lg"
                                class="px-8 text-base shadow-lg transition-shadow hover:shadow-xl"
                            >
                                Start Your Free Trial
                                <span class="ml-2">→</span>
                            </Button>
                        </Link>
                        <a href="/contact">
                            <Button
                                variant="outline"
                                size="lg"
                                class="px-8 text-base"
                            >
                                Schedule a Demo
                            </Button>
                        </a>
                    </CardContent>
                </Card>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t bg-background py-12">
            <div class="container mx-auto px-4">
                <div
                    class="flex flex-col items-center justify-between gap-6 md:flex-row"
                >
                    <div class="flex items-center gap-2">
                        <AppLogo class="h-6 w-auto" />
                    </div>
                    <div class="text-sm text-muted-foreground">
                        © {{ new Date().getFullYear() }} TutorsArk. All rights
                        reserved.
                    </div>
                    <div class="flex gap-6 text-sm">
                        <a
                            href="/privacy-policy"
                            class="text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline"
                            >Privacy</a
                        >
                        <a
                            href="/terms-of-service"
                            class="text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline"
                            >Terms</a
                        >
                        <a
                            href="/faq"
                            class="text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline"
                            >FAQ</a
                        >
                        <a
                            href="/contact"
                            class="text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline"
                            >Contact</a
                        >
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>

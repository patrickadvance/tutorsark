<script setup lang="ts">
import { dashboard, login, register } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLogo from '@/components/AppLogo.vue';
import {
    Users,
    Calendar,
    BarChart3,
    MessageSquare,
    Shield,
    GraduationCap,
    CheckCircle2,
    TrendingUp,
    Globe,
    Star,
    Zap,
    Award,
} from 'lucide-vue-next';
import { ref, onMounted } from 'vue';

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
        description: 'Track student progress, attendance, and performance with comprehensive tools designed for excellence.',
    },
    {
        icon: Users,
        title: 'Teacher Portal',
        description: 'Empower your educators with intuitive tools for course management, grading, and student engagement.',
    },
    {
        icon: Calendar,
        title: 'Schedule & Timetables',
        description: 'Create and manage class schedules, events, and academic calendars effortlessly.',
    },
    {
        icon: BarChart3,
        title: 'Analytics & Reports',
        description: 'Make data-driven decisions with comprehensive analytics and customizable reports.',
    },
    {
        icon: MessageSquare,
        title: 'Communication Hub',
        description: 'Stay connected with students, teachers, and parents through integrated messaging and notifications.',
    },
    {
        icon: Shield,
        title: 'Secure & Compliant',
        description: 'Enterprise-grade security with regular backups and compliance with education data regulations.',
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
        quote: "TutorsArk has revolutionized how we manage our school. The time saved on admin work is incredible!",
        author: "Sarah Johnson",
        role: "Principal, Greenwood Academy",
        rating: 5,
    },
    {
        quote: "The analytics features help us identify struggling students early and provide targeted support.",
        author: "Michael Chen",
        role: "Academic Director, Brighton School",
        rating: 5,
    },
    {
        quote: "Easy to use, powerful features, and excellent support. Highly recommended for any educational institution.",
        author: "Emma Williams",
        role: "Administrator, Sunrise Learning Center",
        rating: 5,
    },
];

const isVisible = ref(false);

onMounted(() => {
    isVisible.value = true;
});
</script>

<template>
    <Head title="Welcome to TutorsArk - Modern School Management System">
        <meta name="description" content="Transform your school with TutorsArk - the complete school management solution for modern educational institutions." />
    </Head>

    <div class="min-h-screen bg-linear-to-br from-background via-muted/20 to-background">
        <!-- Navigation Header -->
        <header class="border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60 sticky top-0 z-50 shadow-sm">
            <div class="container mx-auto flex h-16 items-center justify-between px-4">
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
                            <Button variant="default" size="default" class="shadow-sm">
                                Get Started Free
                            </Button>
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero Section -->
        <section class="py-20 md:py-32 relative overflow-hidden">
            <!-- Background decoration -->
            <div class="absolute inset-0 -z-10 opacity-20">
                <div class="absolute top-20 left-10 w-72 h-72 bg-primary rounded-full blur-3xl"></div>
                <div class="absolute bottom-20 right-10 w-96 h-96 bg-primary/50 rounded-full blur-3xl"></div>
            </div>

            <div class="container mx-auto px-4">
                <div class="mx-auto max-w-4xl text-center">
                    <div 
                        class="mb-6 inline-flex items-center gap-2 rounded-full border bg-muted/50 backdrop-blur px-4 py-1.5 text-sm font-medium transition-all hover:shadow-md"
                        :class="{ 'animate-in fade-in slide-in-from-bottom-3 duration-500': isVisible }"
                    >
                        <TrendingUp class="h-4 w-4 text-primary" />
                        <span>Join 500+ Schools Already Using TutorsArk</span>
                    </div>
                    
                    <h1 
                        class="mb-6 text-4xl font-bold tracking-tight sm:text-5xl md:text-6xl lg:text-7xl"
                        :class="{ 'animate-in fade-in slide-in-from-bottom-4 duration-700 delay-100': isVisible }"
                    >
                        Transform Your School with
                        <span class="bg-gradient-to-r from-primary to-primary/60 bg-clip-text text-transparent"> Modern Management</span>
                    </h1>
                    
                    <p 
                        class="mb-8 text-lg text-muted-foreground sm:text-xl md:text-2xl max-w-3xl mx-auto leading-relaxed"
                        :class="{ 'animate-in fade-in slide-in-from-bottom-5 duration-700 delay-200': isVisible }"
                    >
                        The all-in-one platform for schools, tutoring centers, and educational institutions.
                        Streamline operations, enhance learning, and drive excellence.
                    </p>

                    <div 
                        class="flex flex-col items-center justify-center gap-4 sm:flex-row"
                        :class="{ 'animate-in fade-in slide-in-from-bottom-6 duration-700 delay-300': isVisible }"
                    >
                        <Link v-if="canRegister" :href="register()">
                            <Button size="lg" class="text-base px-8 shadow-lg hover:shadow-xl transition-shadow">
                                Start Your Free Trial
                                <span class="ml-2">→</span>
                            </Button>
                        </Link>
                        <Button variant="outline" size="lg" class="text-base px-8" @click="() => document.getElementById('features')?.scrollIntoView({ behavior: 'smooth' })">
                            Explore Features
                        </Button>
                    </div>

                    <div 
                        class="mt-8 flex flex-wrap items-center justify-center gap-6 text-sm text-muted-foreground"
                        :class="{ 'animate-in fade-in duration-700 delay-500': isVisible }"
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
        <section class="border-y bg-muted/50 backdrop-blur py-12">
            <div class="container mx-auto px-4">
                <div class="grid grid-cols-2 gap-8 md:grid-cols-4">
                    <div v-for="(stat, index) in stats" :key="stat.label" class="text-center group">
                        <div class="mb-3 inline-flex items-center justify-center w-12 h-12 rounded-full bg-primary/10 group-hover:bg-primary/20 transition-colors">
                            <component :is="stat.icon" class="h-6 w-6 text-primary" />
                        </div>
                        <div class="mb-2 text-3xl font-bold text-primary md:text-4xl group-hover:scale-110 transition-transform">
                            {{ stat.value }}
                        </div>
                        <div class="text-sm text-muted-foreground font-medium">
                            {{ stat.label }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="py-16 md:py-24 scroll-mt-16">
            <div class="container mx-auto px-4">
                <div class="mb-12 text-center">
                    <div class="mb-4 inline-block rounded-full bg-primary/10 px-4 py-1.5 text-sm font-medium text-primary">
                        Powerful Features
                    </div>
                    <h2 class="mb-4 text-3xl font-bold sm:text-4xl md:text-5xl">
                        Everything Your School Needs
                    </h2>
                    <p class="mx-auto max-w-2xl text-lg text-muted-foreground">
                        Powerful features designed to simplify school management and enhance the educational experience
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <Card v-for="(feature, index) in features" :key="feature.title" class="border-2 transition-all hover:border-primary hover:shadow-lg group">
                        <CardHeader>
                            <div class="mb-4 inline-flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10 group-hover:bg-primary group-hover:text-primary-foreground transition-colors">
                                <component
                                    :is="feature.icon"
                                    class="h-6 w-6 text-primary group-hover:text-primary-foreground transition-colors"
                                />
                            </div>
                            <CardTitle class="text-xl">{{ feature.title }}</CardTitle>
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
                    <div class="grid gap-12 md:grid-cols-2 items-center">
                        <div>
                            <div class="mb-4 inline-block rounded-full bg-primary/10 px-4 py-1.5 text-sm font-medium text-primary">
                                Why Choose Us
                            </div>
                            <h2 class="mb-6 text-3xl font-bold sm:text-4xl">
                                Why Schools Choose TutorsArk
                            </h2>
                            <p class="mb-8 text-lg text-muted-foreground leading-relaxed">
                                Built by educators, for educators. We understand the unique challenges of managing a modern educational institution.
                            </p>
                            
                            <div class="space-y-4">
                                <div v-for="(benefit, index) in benefits" :key="benefit" class="flex items-start gap-3 group">
                                    <CheckCircle2 class="mt-1 h-5 w-5 shrink-0 text-primary group-hover:scale-110 transition-transform" />
                                    <span class="text-base">{{ benefit }}</span>
                                </div>
                            </div>
                        </div>

                        <Card class="border-2 bg-background shadow-lg">
                            <CardHeader>
                                <div class="mb-2 inline-flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10">
                                    <Globe class="h-6 w-6 text-primary" />
                                </div>
                                <CardTitle class="text-2xl">Multi-Tenant Architecture</CardTitle>
                                <CardDescription class="text-base">
                                    Each school gets its own isolated environment
                                </CardDescription>
                            </CardHeader>
                            <CardContent class="space-y-4">
                                <div class="flex items-start gap-3 p-3 rounded-lg hover:bg-muted/50 transition-colors">
                                    <Globe class="mt-1 h-5 w-5 text-primary shrink-0" />
                                    <div>
                                        <div class="font-medium">Custom Domain</div>
                                        <div class="text-sm text-muted-foreground">yourschool.tutorsark.com</div>
                                    </div>
                                </div>
                                <div class="flex items-start gap-3 p-3 rounded-lg hover:bg-muted/50 transition-colors">
                                    <Shield class="mt-1 h-5 w-5 text-primary shrink-0" />
                                    <div>
                                        <div class="font-medium">Complete Data Isolation</div>
                                        <div class="text-sm text-muted-foreground">Your data stays private and secure</div>
                                    </div>
                                </div>
                                <div class="flex items-start gap-3 p-3 rounded-lg hover:bg-muted/50 transition-colors">
                                    <Users class="mt-1 h-5 w-5 text-primary shrink-0" />
                                    <div>
                                        <div class="font-medium">Unlimited Users</div>
                                        <div class="text-sm text-muted-foreground">Add staff, teachers, and students</div>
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
                    <div class="mb-4 inline-block rounded-full bg-primary/10 px-4 py-1.5 text-sm font-medium text-primary">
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
                    <Card v-for="(testimonial, index) in testimonials" :key="index" class="border-2 hover:shadow-lg transition-shadow">
                        <CardHeader>
                            <div class="flex gap-1 mb-2">
                                <Star v-for="i in testimonial.rating" :key="i" class="h-4 w-4 fill-primary text-primary" />
                            </div>
                            <CardDescription class="text-base leading-relaxed italic">
                                "{{ testimonial.quote }}"
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div class="font-medium">{{ testimonial.author }}</div>
                            <div class="text-sm text-muted-foreground">{{ testimonial.role }}</div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="py-16 md:py-24 bg-muted/50">
            <div class="container mx-auto px-4">
                <Card class="mx-auto max-w-4xl border-2 bg-linear-to-br from-primary/5 to-primary/10 shadow-xl">
                    <CardHeader class="text-center pb-6">
                        <CardTitle class="mb-2 text-3xl sm:text-4xl md:text-5xl">
                            Ready to Transform Your School?
                        </CardTitle>
                        <CardDescription class="text-base sm:text-lg max-w-2xl mx-auto">
                            Join hundreds of schools already using TutorsArk to streamline operations and improve outcomes
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="flex flex-col items-center justify-center gap-4 pt-6 sm:flex-row">
                        <Link v-if="canRegister" :href="register()">
                            <Button size="lg" class="text-base px-8 shadow-lg hover:shadow-xl transition-shadow">
                                Start Your Free Trial
                                <span class="ml-2">→</span>
                            </Button>
                        </Link>
                        <Button variant="outline" size="lg" class="text-base px-8">
                            Schedule a Demo
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t py-12 bg-background">
            <div class="container mx-auto px-4">
                <div class="flex flex-col items-center justify-between gap-6 md:flex-row">
                    <div class="flex items-center gap-2">
                        <AppLogo class="h-6 w-auto" />
                    </div>
                    <div class="text-sm text-muted-foreground">
                        © {{ new Date().getFullYear() }} TutorsArk. All rights reserved.
                    </div>
                    <div class="flex gap-6 text-sm">
                        <a href="/privacy-policy" class="text-muted-foreground hover:text-foreground transition-colors underline-offset-4 hover:underline">Privacy</a>
                        <a href="/terms-of-service" class="text-muted-foreground hover:text-foreground transition-colors underline-offset-4 hover:underline">Terms</a>
                        <a href="/faq" class="text-muted-foreground hover:text-foreground transition-colors underline-offset-4 hover:underline">FAQ</a>
                        <a href="/contact" class="text-muted-foreground hover:text-foreground transition-colors underline-offset-4 hover:underline">Contact</a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>

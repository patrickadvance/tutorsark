<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import {
    BookOpen,
    Users,
    Calendar,
    BarChart3,
    MessageSquare,
    Shield,
    GraduationCap,
} from 'lucide-vue-next';

interface Props {
    canRegister?: boolean;
    school?: any
}

const props = withDefaults(defineProps<Props>(), {
    canRegister: false,
});

const school = computed(() => props.school || null);

const features = [
    {
        icon: 'BookOpen',
        title: 'Course Management',
        description: 'Organize and manage courses, assignments, and learning materials efficiently.',
    },
    {
        icon: 'Users',
        title: 'Student Management',
        description: 'Track student progress, attendance, and performance with ease.',
    },
    {
        icon: 'Calendar',
        title: 'Schedule & Timetables',
        description: 'Create and manage class schedules, events, and academic calendars.',
    },
    {
        icon: 'BarChart',
        title: 'Analytics & Reports',
        description: 'Get insights into school performance with comprehensive analytics.',
    },
    {
        icon: 'MessageSquare',
        title: 'Communication',
        description: 'Stay connected with students, teachers, and parents through integrated messaging.',
    },
    {
        icon: 'Shield',
        title: 'Secure & Reliable',
        description: 'Your data is protected with enterprise-grade security and regular backups.',
    },
];
</script>

<template>
    <Head title="Welcome" />

    <div class="min-h-screen bg-linear-to-br from-background via-muted/20 to-background">
        <!-- Navigation Header -->
        <header class="border-b bg-background/95 backdrop-blur supports-backdrop-filter:bg-background/60">
            <div class="container mx-auto flex h-16 items-center justify-between px-4">
                <div class="flex items-center gap-3">
                    <div class="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                        <AppLogoIcon class="size-5 fill-current text-white dark:text-black" />
                    </div>
                    <div class="flex flex-col">
                        <span class="text-lg font-semibold">{{ school.name }}</span>
                    </div>
                </div>

                <nav class="flex items-center gap-2">
                    <template v-if="$page.props.auth.user">
                        <Button as-child variant="default">
                            <Link href="/dashboard">
                                Dashboard
                            </Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button as-child variant="ghost">
                            <Link href="/login">
                                Log in
                            </Link>
                        </Button>
                        <Button v-if="canRegister" as-child variant="default">
                            <Link href="/register">
                                Register
                            </Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero Section -->
        <section class="container mx-auto px-4 py-16 md:py-24 lg:py-32">
            <div class="mx-auto max-w-4xl text-center">
                <div class="mb-8 inline-flex items-center rounded-full border bg-muted px-4 py-2 text-sm">
                    <GraduationCap class="mr-2 h-4 w-4" />
                    <span class="font-medium">Welcome to Your School Portal</span>
                </div>

                <h1 class="mb-6 text-4xl font-bold tracking-tight sm:text-5xl md:text-6xl lg:text-7xl">
                    Empowering Education Through
                    <span class="bg-linear-to-r from-primary to-primary/60 bg-clip-text text-transparent">
                        Technology
                    </span>
                </h1>

                <p class="mb-10 text-lg text-muted-foreground md:text-xl">
                    A comprehensive school management system designed to streamline
                    administration, enhance learning, and foster collaboration between
                    students, teachers, and parents.
                </p>

                <div class="flex flex-col items-center justify-center gap-4 sm:flex-row">
                    <Button
                        v-if="!$page.props.auth.user"
                        as-child
                        size="lg"
                        class="min-w-[200px]"
                    >
                        <Link href="/login">
                            Get Started
                        </Link>
                    </Button>
                    <Button
                        v-else
                        as-child
                        size="lg"
                        class="min-w-[200px]"
                    >
                        <Link href="/dashboard">
                            Go to Dashboard
                        </Link>
                    </Button>
                    <Button
                        as-child
                        size="lg"
                        variant="outline"
                        class="min-w-[200px]"
                    >
                        <a href="#features">
                            Learn More
                        </a>
                    </Button>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="border-t bg-muted/50 py-16 md:py-24">
            <div class="container mx-auto px-4">
                <div class="mb-12 text-center">
                    <h2 class="mb-4 text-3xl font-bold tracking-tight sm:text-4xl md:text-5xl">
                        Powerful Features
                    </h2>
                    <p class="mx-auto max-w-2xl text-lg text-muted-foreground">
                        Everything you need to manage your school efficiently and effectively
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <Card
                        v-for="(feature, index) in features"
                        :key="index"
                        class="transition-all hover:shadow-lg"
                    >
                        <CardHeader>
                            <div class="mb-2 flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10">
                                <component
                                    :is="feature.icon === 'BookOpen' ? BookOpen :
                                         feature.icon === 'Users' ? Users :
                                         feature.icon === 'Calendar' ? Calendar :
                                         feature.icon === 'BarChart' ? BarChart3 :
                                         feature.icon === 'MessageSquare' ? MessageSquare :
                                         Shield"
                                    class="h-6 w-6 text-primary"
                                />
                            </div>
                            <CardTitle>{{ feature.title }}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-base">
                                {{ feature.description }}
                            </CardDescription>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="border-t py-16 md:py-24">
            <div class="container mx-auto px-4">
                <Card class="mx-auto max-w-4xl border-2 bg-linear-to-br from-primary/5 to-primary/10">
                    <CardHeader class="text-center">
                        <CardTitle class="mb-2 text-3xl sm:text-4xl">
                            Ready to Get Started?
                        </CardTitle>
                        <CardDescription class="text-base">
                            Join thousands of schools already using Tutorsark to transform education
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="flex flex-col items-center justify-center gap-4 pt-6 sm:flex-row">
                        <Button
                            v-if="!$page.props.auth.user"
                            as-child
                            size="lg"
                            class="min-w-[200px]"
                        >
                            <Link href="/login">
                                Sign In Now
                            </Link>
                        </Button>
                        <Button
                            v-if="canRegister && !$page.props.auth.user"
                            as-child
                            size="lg"
                            variant="outline"
                            class="min-w-[200px]"
                        >
                            <Link href="/register">
                                Create Account
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t py-8">
            <div class="container mx-auto px-4">
                <div class="flex flex-col items-center justify-between gap-4 text-center text-sm text-muted-foreground md:flex-row md:text-left">
                    <p>
                        &copy; {{ new Date().getFullYear() }} Tutorsark. All rights reserved.
                    </p>
                    <div class="flex gap-4">
                        <a href="#" class="hover:text-foreground">Privacy Policy</a>
                        <a href="#" class="hover:text-foreground">Terms of Service</a>
                        <a href="#" class="hover:text-foreground">Contact</a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>

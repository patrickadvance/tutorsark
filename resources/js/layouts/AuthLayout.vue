<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { useUnsplash, type UnsplashPhoto } from '@/composables/useUnsplash';

defineProps<{
    title?: string;
    description?: string;
}>();

// Get quote from page props
const page = usePage();
const quote = computed(() => page.props.quote as { message: string; author: string });

// Initialize Unsplash composable
const { getRandomPhoto, trackDownload, getFallbackImage} = useUnsplash(); 

// State
const backgroundImageUrl = ref<string>('');
const isImageLoaded = ref(false);
const imageError = ref(false);
const currentPhoto = ref<UnsplashPhoto | null>(null);

// Curated collection of school/education-related keywords
const educationKeywords = [
    'university students',
    'classroom learning',
    'education',
    'library books',
    'college campus',
    'students studying',
    'school',
    'graduation',
    'learning',
    'reading'
];

// Get random keyword
const getRandomKeyword = () => {
    return educationKeywords[Math.floor(Math.random() * educationKeywords.length)];
};

// Fetch random education-related photo from Unsplash
const fetchUnsplashPhoto = async () => {
    isImageLoaded.value = false;
    imageError.value = false;
    
    try {
        const keyword = getRandomKeyword();
        const photo = await getRandomPhoto({
            query: keyword,
            orientation: 'landscape',
            content_filter: 'high',
        }) as UnsplashPhoto;

        // Preload image for smooth transition
        const img = new Image();
        img.onload = () => {
            backgroundImageUrl.value = photo.urls.regular;
            currentPhoto.value = photo;
            isImageLoaded.value = true;
            trackDownload(photo.links.download_location);
        };
        img.onerror = () => {
            imageError.value = true;
            useFallbackImage();
        };
        img.src = photo.urls.regular;
    } catch (error: any) {
        console.warn('Unsplash API error:', error.message);
        imageError.value = true;
        useFallbackImage();
    }
};

// Use fallback image when API fails or is rate limited
const useFallbackImage = () => {
    const fallbackUrl = getFallbackImage();
    const img = new Image();
    img.onload = () => {
        backgroundImageUrl.value = fallbackUrl;
        currentPhoto.value = null; // No attribution for fallback
        isImageLoaded.value = true;
    };
    img.onerror = () => {
        // If even fallback fails, just show gradient
        isImageLoaded.value = false;
    };
    img.src = fallbackUrl;
};

// Optional: Change photo periodically
// Set to true to enable background rotation every 30 seconds
const ENABLE_AUTO_ROTATION = true;
const ROTATION_INTERVAL = 30000; // 30 seconds
let photoInterval: number | null = null;

onMounted(() => {
    fetchUnsplashPhoto();
    
    // Enable auto-rotation if configured
    if (ENABLE_AUTO_ROTATION) {
        photoInterval = window.setInterval(() => {
            fetchUnsplashPhoto();
        }, ROTATION_INTERVAL);
    }
});

onUnmounted(() => {
    if (photoInterval) {
        clearInterval(photoInterval);
    }
});
</script>

<template>
    <div class="relative flex min-h-svh overflow-hidden bg-background">
        <!-- Left Side - Branding with Background Image (Hidden on mobile) -->
        <div class="hidden lg:flex lg:w-1/2 xl:w-2/5 relative overflow-hidden">
            <!-- Gradient Background (Fallback) -->
            <div class="absolute inset-0 bg-linear-to-br from-blue-600 via-indigo-700 to-purple-800"></div>
            
            <!-- Loading Indicator -->
            <div 
                v-if="!isImageLoaded && !imageError"
                class="absolute inset-0 bg-linear-to-br from-blue-600/50 via-indigo-700/50 to-purple-800/50 animate-pulse"
            ></div>
            
            <!-- Dynamic Unsplash Background Image -->
            <transition name="fade-image">
                <div 
                    v-if="backgroundImageUrl && isImageLoaded"
                    class="absolute inset-0 bg-cover bg-center bg-no-repeat"
                    :style="{ backgroundImage: `url('${backgroundImageUrl}')` }"
                />
            </transition>
            
            <!-- Gradient Overlay for better text readability -->
            <div class="absolute inset-0 bg-linear-to-br from-primary/80 via-primary/70 to-primary/60 dark:from-slate-950/90 dark:via-slate-900/80 dark:to-slate-800/70"></div>

            <!-- Content -->
            <div class="relative z-10 flex flex-col justify-between p-12 w-full text-white">
                <!-- Logo and Branding -->
                <div class="space-y-6">
                    <Link
                        :href="home()"
                        class="inline-flex items-center gap-3 group transition-transform hover:scale-105"
                    >
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-white/30 bg-white/10 backdrop-blur-sm shadow-lg group-hover:border-white/50 transition-colors">
                            <AppLogoIcon class="size-8 fill-current text-white" />
                        </div>
                        <div class="flex flex-col">
                            <span class="text-xl font-bold text-white">TutorsArk</span>
                            <span class="text-xs text-white/80">Smart School Management</span>
                        </div>
                    </Link>
                </div>

                <!-- Feature Highlights -->
                <div class="space-y-8 py-12">
                    <h2 class="text-3xl font-bold leading-tight text-white lg:text-4xl">
                        Empower Education with<br />
                        Intelligent Management
                    </h2>
                    <div class="space-y-4">
                        <div class="flex items-start gap-3 group">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 text-white transition-colors group-hover:bg-white/30 backdrop-blur-sm">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-white">Comprehensive Academics</p>
                                <p class="text-sm text-white/80">Streamline curriculum planning, assessments, and student progress tracking in one platform</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 group">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 text-white transition-colors group-hover:bg-white/30 backdrop-blur-sm">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-white">Connected Community</p>
                                <p class="text-sm text-white/80">Unite students, educators, parents, and staff through seamless collaboration tools</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 group">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 text-white transition-colors group-hover:bg-white/30 backdrop-blur-sm">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-white">Data-Driven Insights</p>
                                <p class="text-sm text-white/80">Make informed decisions with powerful analytics and actionable intelligence</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Quote -->
                <div class="space-y-2">
                    <blockquote class="border-l-4 border-white/30 pl-4">
                        <p class="text-base italic text-white/95 leading-relaxed">
                            "{{ quote.message }}"
                        </p>
                        <footer class="mt-2 text-sm text-white/70">
                            — {{ quote.author }}
                        </footer>
                    </blockquote>
                </div>
            </div>
        </div>

        <!-- Right Side - Auth Form -->
        <div class="flex flex-1 items-center justify-center p-6 md:p-10 lg:p-12 relative">
            <!-- Subtle Background Pattern for right side -->
            <div class="absolute inset-0 -z-10 bg-[linear-gradient(to_right,#80808008_1px,transparent_1px),linear-gradient(to_bottom,#80808008_1px,transparent_1px)] bg-size-[24px_24px]"></div>
            
            <div class="w-full max-w-md animate-in fade-in slide-in-from-bottom-4 duration-1000">
                <!-- Mobile Logo (Visible only on small screens) -->
                <div class="mb-8 flex justify-center lg:hidden">
                    <Link
                        :href="home()"
                        class="inline-flex items-center gap-3 group"
                    >
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-primary/20 bg-background shadow-lg group-hover:border-primary/40 transition-all group-hover:scale-105">
                            <AppLogoIcon class="size-8 fill-current text-primary" />
                        </div>
                        <div class="flex flex-col">
                            <span class="text-xl font-bold text-foreground">TutorsArk</span>
                            <span class="text-xs text-muted-foreground">Smart School Management</span>
                        </div>
                    </Link>
                </div>

                <!-- Auth Card -->
                <div class="rounded-2xl border bg-card p-8 shadow-2xl shadow-primary/5 backdrop-blur-sm md:p-10">
                    <div class="space-y-6">
                        <!-- Header -->
                        <div class="space-y-2 text-center">
                            <h1 class="text-2xl font-bold tracking-tight text-foreground md:text-3xl">
                                {{ title }}
                            </h1>
                            <p class="text-sm text-muted-foreground md:text-base">
                                {{ description }}
                            </p>
                        </div>

                        <!-- Form Slot -->
                        <div class="pt-2">
                            <slot />
                        </div>
                    </div>
                </div>

                <!-- Additional Links/Info -->
                <div class="mt-6 text-center">
                    <p class="text-xs text-muted-foreground">
                        Secure • Reliable • Trusted by schools worldwide
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes fade-in {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes slide-in-from-bottom {
    from {
        transform: translateY(1rem);
    }
    to {
        transform: translateY(0);
    }
}

.animate-in {
    animation: fade-in 0.5s ease-out, slide-in-from-bottom 0.5s ease-out;
}

/* Smooth transition for background image changes */
.fade-image-enter-active,
.fade-image-leave-active {
    transition: opacity 1s ease-in-out;
}

.fade-image-enter-from,
.fade-image-leave-to {
    opacity: 0;
}

.fade-image-enter-to,
.fade-image-leave-from {
    opacity: 1;
}

/* Quick fade transition for attribution overlay */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.fade-enter-to,
.fade-leave-from {
    opacity: 1;
}
</style>

<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
// import { useEcho } from '@laravel/echo-vue';
import {
    ResizableHandle,
    ResizablePanel,
    ResizablePanelGroup,
} from '@/components/ui/resizable';
import { Toaster } from '@/components/ui/sonner';
import { useFlashToasts } from '@/composables/useFlashToasts';
import { usePushNotifications } from '@/composables/usePushNotifications';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SchoolHeader from '@/layouts/headers/SchoolHeader.vue';
import AppScrollBar from '@/layouts/scrollbars/AppScrollBar.vue';
import SchoolSidebar from '@/layouts/sidebars/SchoolSidebar.vue';
import PwaInstallBanner from '@/components/PwaInstallBanner.vue';
import NavigationLoader from '@/components/NavigationLoader.vue';
import type { BreadcrumbItemType } from '@/types';
import 'vue-sonner/style.css'; // vue-sonner v2 requires this import

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
    class?: string;
    container?: boolean;
    title?: string;
}

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    class: () => '',
    container: () => true,
});

// Sidebar state
const sidebarOpen = ref(true); // Default open for desktop
const isMobile = ref(false);
const sidebarWidth = ref(20); // Default sidebar width as percentage (20%)
const minSidebarWidth = ref(15); // Minimum width (15%)
const maxSidebarWidth = ref(35); // Maximum width (35%)

const toggleSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value;
};

// Handle resize to detect mobile
const handleResize = () => {
    const wasMobile = isMobile.value;
    isMobile.value = window.innerWidth < 1024;

    // When switching from desktop to mobile, close sidebar
    if (isMobile.value && !wasMobile) {
        sidebarOpen.value = false;
    }
    // When switching from mobile to desktop, open sidebar
    else if (!isMobile.value && wasMobile) {
        sidebarOpen.value = true;
    }
};

onMounted(() => {
    handleResize();
    window.addEventListener('resize', handleResize);

    // Initialize sidebar state based on screen size
    isMobile.value = window.innerWidth < 1024;
    sidebarOpen.value = !isMobile.value; // Open on desktop, closed on mobile

    // Auto-subscribe to push notifications if supported and user is authenticated
    if (pushConfigured && page.props.auth?.user) {
        checkSubscription().then(() => {
            // Only auto-subscribe when permission was already granted in a previous session;
            // never auto-prompt — the user must opt in via the notification settings UI.
            if (permission.value === 'granted') {
                subscribe();
            }
        });
    }
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
});

// Initialize flash toasts
useFlashToasts();

// Auto-subscribe to push notifications for logged-in users
const { isConfigured: pushConfigured, permission, checkSubscription, subscribe } = usePushNotifications();
const page = usePage();

// Use Echo composable for private channels
// useEcho(
//     'App.Models.User.1',
//     'SchoolRegistered',
//     (e: any) => {
//         console.log('SchoolRegistered event received:', e);
//     },
//     [], // dependencies
//     'private', // channel type
// );
</script>

<template>
    <div class="h-screen overflow-hidden bg-background">
        <!-- Page title -->
        <Head>
            <title v-if="title">{{ title }}</title>
        </Head>

        <!-- Toast Notifications -->
        <Toaster position="top-right" expand richColors />

        <!-- Mobile Layout with Traditional Sidebar -->
        <div v-if="isMobile" class="flex h-screen flex-col overflow-hidden">
            <!-- Mobile Sidebar: Toggleable overlay -->
            <aside
                v-if="sidebarOpen"
                class="fixed inset-y-0 left-0 z-50 w-72 overflow-y-auto bg-card shadow-2xl"
            >
                <SchoolSidebar @toggle-sidebar="toggleSidebar" />
            </aside>

            <!-- Mobile Overlay -->
            <div
                v-if="sidebarOpen"
                class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm"
                @click="toggleSidebar"
            ></div>

            <!-- Mobile Main Content -->
            <div class="flex h-full min-h-0 flex-1 flex-col">
                <!-- Sticky Header -->
                <div class="sticky top-0 z-30 bg-background/95 backdrop-blur supports-backdrop-filter:bg-background/80">
                    <SchoolHeader @toggle-sidebar="toggleSidebar" />
                    <div v-if="breadcrumbs.length" class="px-4 py-2">
                        <Breadcrumbs :breadcrumbs="breadcrumbs" />
                    </div>
                </div>

                <!-- Scrollable Content -->
                <main class="flex-1 overflow-y-auto">
                    <!-- Page Content -->
                    <section
                        class="min-h-full"
                        :class="[
                            container
                                ? 'container mx-auto px-4 py-6 sm:px-6 lg:px-8'
                                : '',
                            props.class,
                        ]"
                    >
                        <slot />
                    </section>

                    
                </main>
                <div class="sticky left-0 bottom-0 border-t z-20 h-10 py-2">
                    <!-- Footer with Weather -->
                    <AppScrollBar />
                </div>
            </div>
        </div>

        <!-- Desktop Layout with Resizable Panels -->
        <ResizablePanelGroup v-else direction="horizontal" class="h-screen">
            <!-- Resizable Sidebar Panel -->
            <ResizablePanel
                v-if="sidebarOpen"
                :default-size="sidebarWidth"
                :min-size="minSidebarWidth"
                :max-size="maxSidebarWidth"
                class="bg-card border-r"
            >
                <div class="sticky top-0 h-screen overflow-y-auto">
                    <SchoolSidebar @toggle-sidebar="toggleSidebar" />
                </div>
            </ResizablePanel>

            <!-- Resizable Handle -->
            <ResizableHandle
                v-if="sidebarOpen"
                with-handle
                class="transition-colors duration-200 hover:bg-primary/20 active:bg-primary/30"
            />

            <!-- Main Content Panel -->
            <ResizablePanel
                :default-size="sidebarOpen ? 100 - sidebarWidth : 100"
                class="bg-background flex flex-col h-screen overflow-hidden"
            >
                <!-- Sticky Header -->
                <div class="sticky top-0 z-30 bg-background/95 backdrop-blur supports-backdrop-filter:bg-background/80">
                    <SchoolHeader @toggle-sidebar="toggleSidebar" />
                    <div v-if="breadcrumbs.length" class="px-4 py-2">
                        <Breadcrumbs :breadcrumbs="breadcrumbs" />
                    </div>
                </div>

                <!-- Scrollable Content -->
                <div class="flex-1 overflow-y-auto">
                    <!-- Page Content -->
                    <section
                        class="min-h-full"
                        :class="[
                            container
                                ? 'container mx-auto px-4 py-6 sm:px-6 lg:px-8'
                                : '',
                            props.class,
                        ]"
                    >
                        <slot />
                    </section>
                </div>
                <div class="sticky left-0 bottom-0 border-t z-20 h-10 py-2"> 
                    <!-- Footer with Weather -->
                    <AppScrollBar/>
                </div>
            </ResizablePanel>
        </ResizablePanelGroup>

        <!-- PWA install prompt -->
        <PwaInstallBanner />

        <!-- Navigation loading overlay -->
        <NavigationLoader />
    </div>
</template>

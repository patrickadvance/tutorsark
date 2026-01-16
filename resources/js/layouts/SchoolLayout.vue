<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
// import { useEcho } from '@laravel/echo-vue';
import {
    ResizableHandle,
    ResizablePanel,
    ResizablePanelGroup,
} from '@/components/ui/resizable';
import { Toaster } from '@/components/ui/sonner';
import { useFlashToasts } from '@/composables/useFlashToasts';
import SchoolHeader from '@/layouts/headers/SchoolHeader.vue';
import AppScrollBar from '@/layouts/scrollbars/AppScrollBar.vue';
import AppSidebar from '@/layouts/sidebars/AppSidebar.vue';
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
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
});

// Initialize flash toasts
useFlashToasts();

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
    <div class="h-screen max-h-screen overflow-hidden bg-background">
        <!-- Page title -->
        <Head>
            <title v-if="title">{{ title }}</title>
        </Head>

        <!-- Toast Notifications -->
        <Toaster position="top-left" />

        <!-- Mobile Layout with Traditional Sidebar -->
        <div v-if="isMobile" class="flex h-full">
            <!-- Mobile Sidebar: Toggleable overlay -->
            <aside
                v-if="sidebarOpen"
                class="fixed inset-y-0 left-0 z-50 w-72 bg-card shadow-2xl"
            >
                <AppSidebar @toggle-sidebar="toggleSidebar" />
            </aside>

            <!-- Mobile Overlay -->
            <div
                v-if="sidebarOpen"
                class="fixed inset-0 z-40 bg-black/50"
                @click="toggleSidebar"
            ></div>

            <!-- Mobile Main Content -->
            <main class="h-full min-w-0 flex-1 overflow-y-auto bg-background">
                <!-- Header -->
                <SchoolHeader
                    :breadcrumbs="breadcrumbs"
                    @toggle-sidebar="toggleSidebar"
                />

                <!-- Page Content -->
                <section
                    class="min-h-screen py-6"
                    :class="[
                        container
                            ? 'container mx-auto px-4 py-6 sm:px-6 lg:px-8'
                            : '',
                        props.class,
                    ]"
                >
                    <slot />
                </section>

                <!-- Footer with Weather -->
                <AppScrollBar />
            </main>
        </div>

        <!-- Desktop Layout with Resizable Panels -->
        <ResizablePanelGroup v-else direction="horizontal" class="h-full">
            <!-- Resizable Sidebar Panel -->
            <ResizablePanel
                v-if="sidebarOpen"
                :default-size="sidebarWidth"
                :min-size="minSidebarWidth"
                :max-size="maxSidebarWidth"
                class="bg-card"
            >
                <AppSidebar @toggle-sidebar="toggleSidebar" />
            </ResizablePanel>

            <!-- Resizable Handle -->
            <ResizableHandle
                v-if="sidebarOpen"
                with-handle
                class="transition-colors duration-200 hover:bg-primary/20"
            />

            <!-- Main Content Panel -->
            <ResizablePanel
                :default-size="sidebarOpen ? 100 - sidebarWidth : 100"
                class="bg-background h-full"
            >
                <!-- Header -->
                <SchoolHeader
                    :breadcrumbs="breadcrumbs"
                    @toggle-sidebar="toggleSidebar"
                />

                <!-- Page Content -->
                <section
                    class="h-[calc(100vh-120px)] overflow-y-auto py-6"
                    :class="[
                        container
                            ? 'container mx-auto px-4 py-6 sm:px-6 lg:px-8'
                            : '',
                        props.class,
                    ]"
                >
                    <slot/>
                </section>

                <!-- Footer with Weather -->
                <AppScrollBar />
            </ResizablePanel>
        </ResizablePanelGroup>
    </div>
</template>

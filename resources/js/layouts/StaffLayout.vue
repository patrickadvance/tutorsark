<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import {
    ResizableHandle,
    ResizablePanel,
    ResizablePanelGroup,
} from '@/components/ui/resizable';
import { Toaster } from '@/components/ui/sonner';
import { useFlashToasts } from '@/composables/useFlashToasts';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import StaffHeader from '@/layouts/headers/StaffHeader.vue';
import AppScrollBar from '@/layouts/scrollbars/AppScrollBar.vue';
import StaffSidebar from '@/layouts/sidebars/StaffSidebar.vue';
import type { BreadcrumbItemType } from '@/types';
import 'vue-sonner/style.css';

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
const sidebarOpen = ref(true);
const isMobile = ref(false);
const sidebarWidth = ref(20);
const minSidebarWidth = ref(15);
const maxSidebarWidth = ref(35);

const toggleSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value;
};

const handleResize = () => {
    const wasMobile = isMobile.value;
    isMobile.value = window.innerWidth < 1024;

    if (isMobile.value && !wasMobile) {
        sidebarOpen.value = false;
    } else if (!isMobile.value && wasMobile) {
        sidebarOpen.value = true;
    }
};

onMounted(() => {
    handleResize();
    window.addEventListener('resize', handleResize);
    isMobile.value = window.innerWidth < 1024;
    sidebarOpen.value = !isMobile.value;
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
});

useFlashToasts();
</script>

<template>
    <div class="h-screen overflow-hidden bg-background">
        <!-- Page title -->
        <Head>
            <title v-if="title">{{ title }} — TutorsArk Staff</title>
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
                <StaffSidebar @toggle-sidebar="toggleSidebar" />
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
                    <StaffHeader @toggle-sidebar="toggleSidebar" />
                    <div v-if="breadcrumbs.length" class="px-4 py-2">
                        <Breadcrumbs :breadcrumbs="breadcrumbs" />
                    </div>
                </div>

                <!-- Scrollable Content -->
                <main class="flex-1 overflow-y-auto">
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

                <div class="sticky bottom-0 left-0 z-20 h-10 border-t py-2">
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
                class="border-r bg-card"
            >
                <div class="sticky top-0 h-screen overflow-y-auto">
                    <StaffSidebar @toggle-sidebar="toggleSidebar" />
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
                class="flex h-screen flex-col overflow-hidden bg-background"
            >
                <!-- Sticky Header -->
                <div class="sticky top-0 z-30 bg-background/95 backdrop-blur supports-backdrop-filter:bg-background/80">
                    <StaffHeader @toggle-sidebar="toggleSidebar" />
                    <div v-if="breadcrumbs.length" class="px-4 py-2">
                        <Breadcrumbs :breadcrumbs="breadcrumbs" />
                    </div>
                </div>

                <!-- Scrollable Content -->
                <div class="flex-1 overflow-y-auto">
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

                <div class="sticky bottom-0 left-0 z-20 h-10 border-t py-2">
                    <AppScrollBar />
                </div>
            </ResizablePanel>
        </ResizablePanelGroup>
    </div>
</template>

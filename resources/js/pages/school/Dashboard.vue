<script setup lang="ts">
import PortalHero from '@/components/dashboard/PortalHero.vue';
import WidgetGrid from '@/components/dashboard/WidgetGrid.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];
</script>

<template>
    <SchoolLayout container title="Dashboard" :breadcrumbs="breadcrumbs" class="space-y-6">
        <PortalHero />
        <WidgetGrid />
    </SchoolLayout>
</template>

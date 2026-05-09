<script setup lang="ts">
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '#' },
];
</script>

<template>
    <StaffLayout title="Dashboard" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Dashboard</h1>
                <p class="text-muted-foreground">Welcome to the TutorsArk staff portal.</p>
            </div>
        </div>
    </StaffLayout>
</template>
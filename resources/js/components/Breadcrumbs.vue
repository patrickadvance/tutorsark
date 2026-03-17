<script setup lang="ts">
import {
    Breadcrumb,
    BreadcrumbEllipsis,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Link } from '@inertiajs/vue3';
import { House } from 'lucide-vue-next';

interface BreadcrumbItemType {
    title: string;
    href?: string;
}

defineProps<{
    breadcrumbs: BreadcrumbItemType[];
}>();
</script>

<template>
    <!-- Desktop: all items, single line, scrolls horizontally if needed -->
    <Breadcrumb class="hidden md:block">
        <BreadcrumbList class="flex-nowrap overflow-x-auto whitespace-nowrap [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <template v-for="(item, index) in breadcrumbs" :key="index">
                <BreadcrumbItem class="shrink-0">
                    <template v-if="index === breadcrumbs.length - 1">
                        <BreadcrumbPage class="flex items-center gap-1.5">
                            <House v-if="index === 0" class="h-3.5 w-3.5 shrink-0" />
                            {{ item.title }}
                        </BreadcrumbPage>
                    </template>
                    <template v-else>
                        <BreadcrumbLink as-child>
                            <Link :href="item.href ?? '#'" class="flex items-center gap-1.5">
                                <House v-if="index === 0" class="h-3.5 w-3.5 shrink-0" />
                                {{ item.title }}
                            </Link>
                        </BreadcrumbLink>
                    </template>
                </BreadcrumbItem>
                <BreadcrumbSeparator v-if="index !== breadcrumbs.length - 1" class="shrink-0" />
            </template>
        </BreadcrumbList>
    </Breadcrumb>

    <!-- Mobile: home + ellipsis dropdown (middle items) + current page -->
    <Breadcrumb class="md:hidden">
        <BreadcrumbList class="flex-nowrap whitespace-nowrap">
            <!-- Always show first item -->
            <BreadcrumbItem class="shrink-0">
                <BreadcrumbLink as-child>
                    <Link :href="breadcrumbs[0]?.href ?? '#'" class="flex items-center gap-1.5">
                        <House class="h-3.5 w-3.5 shrink-0" />
                        <span v-if="breadcrumbs.length === 1">{{ breadcrumbs[0].title }}</span>
                    </Link>
                </BreadcrumbLink>
            </BreadcrumbItem>

            <!-- If only 2 items: separator + last -->
            <template v-if="breadcrumbs.length === 2">
                <BreadcrumbSeparator class="shrink-0" />
                <BreadcrumbItem class="shrink-0 min-w-0">
                    <BreadcrumbPage class="truncate max-w-[180px]">{{ breadcrumbs[1].title }}</BreadcrumbPage>
                </BreadcrumbItem>
            </template>

            <!-- If 3+ items: separator + ellipsis dropdown + separator + last -->
            <template v-if="breadcrumbs.length >= 3">
                <BreadcrumbSeparator class="shrink-0" />
                <BreadcrumbItem class="shrink-0">
                    <DropdownMenu>
                        <DropdownMenuTrigger class="flex items-center" aria-label="Show more pages">
                            <BreadcrumbEllipsis class="h-4 w-4" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start">
                            <DropdownMenuItem
                                v-for="(item, idx) in breadcrumbs.slice(1, -1)"
                                :key="idx"
                                as-child
                            >
                                <Link :href="item.href ?? '#'">{{ item.title }}</Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </BreadcrumbItem>
                <BreadcrumbSeparator class="shrink-0" />
                <BreadcrumbItem class="shrink-0 min-w-0">
                    <BreadcrumbPage class="truncate max-w-[180px]">{{ breadcrumbs[breadcrumbs.length - 1].title }}</BreadcrumbPage>
                </BreadcrumbItem>
            </template>
        </BreadcrumbList>
    </Breadcrumb>
</template>

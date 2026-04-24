<script setup lang="ts">
import { usePermission } from '@/composables/usePermission';
import { usePortalContext } from '@/composables/usePortalContext';
import { widgetRegistry, type WidgetDefinition, type PortalKey } from '@/widgets/registry';
import { computed, defineAsyncComponent } from 'vue';

const { portal } = usePortalContext();
const { can }    = usePermission();

const activeWidgets = computed<WidgetDefinition[]>(() => {
    if (! portal.value) return [];

    return widgetRegistry.filter((w) => {
        const portalMatch      = w.portals.includes(portal.value as PortalKey);
        const permissionPassed = ! w.permission || can(w.permission);
        return portalMatch && permissionPassed;
    });
});

const spanClass = (size: WidgetDefinition['size']): string => {
    if (size === 'lg') return 'col-span-1 sm:col-span-2 lg:col-span-4';
    if (size === 'md') return 'col-span-1 lg:col-span-2';
    return 'col-span-1';
};
</script>

<template>
    <div v-if="activeWidgets.length > 0" class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div
            v-for="widget in activeWidgets"
            :key="widget.key"
            :class="spanClass(widget.size)"
        >
            <Suspense>
                <component :is="defineAsyncComponent(widget.component)" />

                <template #fallback>
                    <div class="h-40 animate-pulse rounded-xl bg-muted" />
                </template>
            </Suspense>
        </div>
    </div>

    <div v-else class="rounded-xl border bg-muted/20 py-12 text-center text-sm text-muted-foreground">
        No widgets available for this portal.
    </div>
</template>

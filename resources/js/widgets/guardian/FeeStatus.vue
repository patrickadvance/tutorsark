<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/fee-status';
import { Badge } from '@/components/ui/badge';
import { AlertCircle } from 'lucide-vue-next';

interface InvoiceItem {
    uuid:     string;
    student:  string | null;
    class:    string | null;
    term:     string | null;
    status:   'pending' | 'partial' | 'paid' | 'cancelled';
    due_date: string | null;
}

interface FeeStatus {
    invoices:          InvoiceItem[];
    outstanding_count: number;
}

const { data, loading, error } = useWidget<FeeStatus>(() => index.url());

const statusVariant = (status: string) => {
    if (status === 'paid')      return 'default' as const;
    if (status === 'partial')   return 'outline' as const;
    if (status === 'cancelled') return 'destructive' as const;
    return 'secondary' as const;
};
</script>

<template>
    <WidgetCard title="Fee Status" :loading="loading" :error="error">
        <!-- Outstanding alert -->
        <div
            v-if="data && data.outstanding_count > 0"
            class="mb-3 flex items-center gap-2 rounded-md bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
            <AlertCircle class="h-4 w-4 shrink-0" />
            <span>{{ data.outstanding_count }} outstanding invoice{{ data.outstanding_count > 1 ? 's' : '' }}</span>
        </div>

        <div v-if="!data?.invoices.length" class="py-4 text-center text-sm text-muted-foreground">
            No fee invoices found.
        </div>

        <div v-else class="divide-y">
            <div
                v-for="inv in data?.invoices"
                :key="inv.uuid"
                class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0"
            >
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ inv.student }}</p>
                    <p class="text-xs text-muted-foreground">{{ inv.term }} · {{ inv.class }}</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                    <Badge :variant="statusVariant(inv.status)" class="text-xs capitalize">
                        {{ inv.status }}
                    </Badge>
                    <span v-if="inv.due_date" class="text-xs text-muted-foreground">Due {{ inv.due_date }}</span>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>

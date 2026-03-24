<template>
    <Head title="Track Application" />

    <div class="min-h-screen bg-linear-to-br from-slate-50 via-background to-primary/5 dark:from-slate-950 dark:via-background dark:to-primary/10">

        <!-- Header -->
        <header class="border-b bg-background/80 backdrop-blur-sm">
            <div class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-4 sm:px-6">
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <GraduationCap class="h-5 w-5" />
                </div>
                <span class="font-semibold">{{ school?.name }}</span>
            </div>
        </header>

        <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
            <!-- Header -->
            <div class="mb-8 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10">
                    <Search class="h-7 w-7 text-primary" />
                </div>
                <h1 class="text-2xl font-bold tracking-tight">Track Your Application</h1>
                <p class="mt-2 text-muted-foreground">
                    Enter your reference code to check the current status of your admission application.
                </p>
            </div>

            <!-- Search form -->
            <div class="rounded-lg border bg-background p-6 shadow-sm" :class="{ 'mb-6': application || notFound }">
                <form @submit.prevent="handleTrack" class="flex gap-3">
                    <Input
                        v-model="referenceCode"
                        placeholder="e.g. REF-2025-XXXXX"
                        class="flex-1 font-mono"
                        autofocus
                    />
                    <Button type="submit" :disabled="loading || !referenceCode.trim()">
                        <Loader2 v-if="loading" class="mr-2 h-4 w-4 animate-spin" />
                        <Search v-else class="mr-2 h-4 w-4" />
                        {{ loading ? 'Searching…' : 'Track' }}
                    </Button>
                </form>
                <p v-if="notFound" class="mt-3 text-sm text-destructive">
                    No application found with that reference code. Please check and try again.
                </p>
                <p v-if="!application && !notFound" class="mt-3 text-xs text-muted-foreground">
                    Your reference code was included in the confirmation message you received after submitting.
                </p>
            </div>

            <!-- Results -->
            <template v-if="application">
                <!-- Status summary card -->
                <div class="mb-6 rounded-lg border bg-background p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Reference Code</p>
                            <p class="mt-1 font-mono text-xl font-semibold">{{ application.reference_code }}</p>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ application.first_name }} {{ application.last_name }}
                            </p>
                        </div>
                        <Badge :variant="(application.status_variant as any)" class="shrink-0 px-3 py-1.5 text-sm">
                            {{ application.status_label }}
                        </Badge>
                    </div>
                    <div v-if="application.submitted_at" class="mt-4 flex items-center gap-2 border-t pt-4 text-sm text-muted-foreground">
                        <Calendar class="h-4 w-4 shrink-0" />
                        <span>Submitted {{ formatDate(application.submitted_at) }}</span>
                    </div>
                </div>

                <!-- Status timeline -->
                <div class="rounded-lg border bg-background p-6 shadow-sm">
                    <h2 class="mb-5 text-sm font-semibold uppercase tracking-wide text-muted-foreground">Status History</h2>

                    <div v-if="!statusChanges || statusChanges.length === 0" class="text-sm text-muted-foreground">
                        No status changes recorded yet.
                    </div>

                    <ol v-else class="relative ml-3 space-y-0 border-l border-border">
                        <li
                            v-for="(change, i) in statusChanges"
                            :key="i"
                            class="mb-8 ml-6 last:mb-0"
                        >
                            <span
                                class="absolute -left-3 flex h-6 w-6 items-center justify-center rounded-full ring-4 ring-background"
                                :class="i === 0 ? 'bg-primary' : 'bg-muted'"
                            >
                                <CheckCircle v-if="i === 0" class="h-3.5 w-3.5 text-primary-foreground" />
                                <Circle v-else class="h-3.5 w-3.5 text-muted-foreground" />
                            </span>

                            <div class="rounded-lg border bg-muted/30 px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-medium">{{ change.to_status }}</span>
                                    <span v-if="change.from_status" class="text-xs text-muted-foreground">
                                        (from {{ change.from_status }})
                                    </span>
                                </div>
                                <p v-if="change.reason" class="mt-1 text-sm text-muted-foreground">{{ change.reason }}</p>
                                <time class="mt-1 block text-xs text-muted-foreground">{{ formatDate(change.changed_at) }}</time>
                            </div>
                        </li>
                    </ol>
                </div>
            </template>
        </div>
    </div>
</template>

<script setup lang="ts">
import { trackIndex } from '@/actions/App/Modules/School/AdmissionManagement/Http/Controllers/AdmissionApplicationController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Calendar, CheckCircle, Circle, GraduationCap, Loader2, Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface StatusChange {
    from_status: string | null;
    to_status: string;
    reason: string | null;
    changed_at: string;
}

interface Application {
    reference_code: string;
    status: string;
    status_label: string;
    status_variant: string;
    first_name: string;
    last_name: string;
    submitted_at: string | null;
}

const props = defineProps<{
    application: Application | null;
    statusChanges: StatusChange[] | null;
    notFound: boolean;
    queriedCode: string;
}>();

const referenceCode = ref(props.queriedCode);
const loading = ref(false);

const school = computed(() => (usePage().props.school as { name: string } | null) ?? null);

const handleTrack = () => {
    const code = referenceCode.value.trim();
    if (!code) return;

    loading.value = true;

    router.get(trackIndex.url(), { reference_code: code }, {
        preserveState: false,
        onFinish: () => { loading.value = false; },
    });
};

const formatDate = (dateStr: string) =>
    new Date(dateStr).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
</script>

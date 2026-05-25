<template>
    <PublicLayout title="Track Your Submission">
        <div class="mx-auto max-w-2xl">
            <!-- Header -->
            <div class="mb-8 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10">
                    <Search class="h-7 w-7 text-primary" />
                </div>
                <h1 class="text-2xl font-bold tracking-tight">Track Your Submission</h1>
                <p class="mt-2 text-muted-foreground">
                    Enter your reference code to check the current status of your submission.
                </p>
            </div>

            <!-- Search form -->
            <div class="rounded-lg border bg-background p-6 shadow-sm" :class="{ 'mb-6': submission || notFound }">
                <form @submit.prevent="handleTrack" class="flex gap-3">
                    <Input
                        v-model="referenceCode"
                        placeholder="e.g. REF-2024-XXXXX"
                        class="font-mono flex-1"
                        autofocus
                    />
                    <Button type="submit" :disabled="loading || !referenceCode.trim()">
                        <Loader2 v-if="loading" class="mr-2 h-4 w-4 animate-spin" />
                        <Search v-else class="mr-2 h-4 w-4" />
                        {{ loading ? 'Searching…' : 'Track' }}
                    </Button>
                </form>
                <p v-if="notFound" class="mt-3 text-sm text-destructive">
                    No submission found with that reference code. Please check and try again.
                </p>
                <p v-if="!submission && !notFound" class="mt-3 text-xs text-muted-foreground">
                    Your reference code was included in the confirmation email you received after submitting.
                </p>
            </div>

            <!-- Results -->
            <template v-if="submission">
                <!-- Status summary card -->
                <div class="mb-6 rounded-lg border bg-background p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Reference Code</p>
                            <p class="mt-1 font-mono text-xl font-semibold">{{ submission.reference_code }}</p>
                            <p v-if="submission.form_title" class="mt-1 text-sm text-muted-foreground">{{ submission.form_title }}</p>
                        </div>
                        <Badge :variant="(submission.status_color as any)" class="shrink-0 text-sm px-3 py-1.5">
                            {{ submission.status_label }}
                        </Badge>
                    </div>
                    <div class="mt-4 flex items-center gap-2 text-sm text-muted-foreground border-t pt-4">
                        <Calendar class="h-4 w-4 shrink-0" />
                        <span>Submitted {{ formatDate(submission.submitted_at) }}</span>
                    </div>
                </div>

                <!-- Status timeline -->
                <div class="rounded-lg border bg-background p-6 shadow-sm">
                    <h2 class="mb-5 text-sm font-semibold uppercase tracking-wide text-muted-foreground">Status History</h2>

                    <div v-if="!statusChanges || statusChanges.length === 0" class="text-sm text-muted-foreground">
                        No status changes recorded yet.
                    </div>

                    <ol v-else class="relative border-l border-border ml-3 space-y-0">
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
    </PublicLayout>
</template>

<script setup lang="ts">
import { trackIndex } from '@/actions/App/Modules/Universal/FormManagement/Https/Controllers/FormSubmissionController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { router } from '@inertiajs/vue3';
import { Calendar, CheckCircle, Circle, Loader2, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface StatusChange {
    from_status: string | null;
    to_status: string;
    reason: string | null;
    changed_at: string;
}

interface Submission {
    reference_code: string;
    status: string;
    status_label: string;
    status_color: string;
    submitted_at: string;
    form_title: string | null;
}

const props = defineProps<{
    submission: Submission | null;
    statusChanges: StatusChange[] | null;
    notFound: boolean;
    queriedCode: string;
}>();

const referenceCode = ref(props.queriedCode);
const loading = ref(false);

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

<template>
    <Head :title="`Admission Offer — ${school.name}`" />

    <div class="min-h-screen bg-linear-to-br from-slate-50 via-background to-primary/5 dark:from-slate-950 dark:via-background dark:to-primary/10">

        <!-- Header -->
        <header class="border-b bg-background/80 backdrop-blur-sm">
            <div class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-4 sm:px-6">
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <GraduationCap class="h-5 w-5" />
                </div>
                <span class="font-semibold">{{ school.name }}</span>
            </div>
        </header>

        <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">

            <!-- Flash messages -->
            <div v-if="flash.success" class="mb-6 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800/40 dark:bg-green-900/20 dark:text-green-300">
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ flash.success }}</span>
            </div>
            <div v-if="flash.error" class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800/40 dark:bg-red-900/20 dark:text-red-300">
                <XCircle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ flash.error }}</span>
            </div>
            <div v-if="flash.info" class="mb-6 flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:border-blue-800/40 dark:bg-blue-900/20 dark:text-blue-300">
                <Info class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ flash.info }}</span>
            </div>

            <!-- State: Accepted -->
            <div v-if="admission.status === 'accepted'" class="rounded-2xl border bg-card p-8 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30">
                    <CheckCircle2 class="h-8 w-8 text-green-600 dark:text-green-400" />
                </div>
                <h1 class="text-2xl font-bold">Admission Accepted!</h1>
                <p class="mt-2 text-muted-foreground">
                    You have successfully accepted your admission to <strong>{{ school.name }}</strong>.
                </p>
                <div class="mt-6 rounded-xl border bg-muted/40 px-5 py-4 text-left text-sm space-y-2">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Admission No.</span>
                        <span class="font-mono font-semibold">{{ admission.admission_number }}</span>
                    </div>
                    <div v-if="admission.school_class" class="flex justify-between">
                        <span class="text-muted-foreground">Class</span>
                        <span class="font-medium">{{ admission.school_class.name }}</span>
                    </div>
                    <div v-if="admission.academic_session" class="flex justify-between">
                        <span class="text-muted-foreground">Session</span>
                        <span class="font-medium">{{ admission.academic_session.name ?? admission.academic_session.code }}</span>
                    </div>
                </div>
                <p class="mt-6 text-sm text-muted-foreground">
                    Your student account has been created. Check your email inbox for a link to set your password and access the portal.
                </p>
                <div v-if="school.email || school.phone" class="mt-4 text-xs text-muted-foreground">
                    Questions? Contact us
                    <template v-if="school.email"> at <a :href="`mailto:${school.email}`" class="underline hover:text-foreground">{{ school.email }}</a></template>
                    <template v-if="school.phone"> or call <strong>{{ school.phone }}</strong></template>.
                </div>
            </div>

            <!-- State: Declined by student -->
            <div v-else-if="admission.status === 'rejected'" class="rounded-2xl border bg-card p-8 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-muted">
                    <XCircle class="h-8 w-8 text-muted-foreground" />
                </div>
                <h1 class="text-2xl font-bold">Offer Declined</h1>
                <p class="mt-2 text-muted-foreground">
                    You have declined the admission offer from <strong>{{ school.name }}</strong>.
                </p>
                <p class="mt-4 text-sm text-muted-foreground">
                    If you believe this was a mistake, please contact the school directly.
                </p>
                <div v-if="school.email || school.phone" class="mt-4 text-xs text-muted-foreground">
                    <template v-if="school.email">Email: <a :href="`mailto:${school.email}`" class="underline hover:text-foreground">{{ school.email }}</a></template>
                    <template v-if="school.phone"> · Phone: <strong>{{ school.phone }}</strong></template>
                </div>
            </div>

            <!-- State: Expired -->
            <div v-else-if="isExpiredNow" class="rounded-2xl border bg-card p-8 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/30">
                    <Clock class="h-8 w-8 text-amber-600 dark:text-amber-400" />
                </div>
                <h1 class="text-2xl font-bold">Offer Expired</h1>
                <p class="mt-2 text-muted-foreground">
                    The acceptance deadline for this admission offer has passed.
                </p>
                <p class="mt-4 text-sm text-muted-foreground">Please contact the school to discuss your options.</p>
                <div v-if="school.email || school.phone" class="mt-4 text-xs text-muted-foreground">
                    <template v-if="school.email">Email: <a :href="`mailto:${school.email}`" class="underline hover:text-foreground">{{ school.email }}</a></template>
                    <template v-if="school.phone"> · Phone: <strong>{{ school.phone }}</strong></template>
                </div>
            </div>

            <!-- State: Offered — student has to accept/reject -->
            <div v-else class="space-y-5">
                <!-- Congrats header -->
                <div class="rounded-2xl border bg-card p-6 text-center shadow-sm">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <GraduationCap class="h-8 w-8" />
                    </div>
                    <h1 class="text-2xl font-bold">You've Been Offered Admission!</h1>
                    <p v-if="admission.applicant" class="mt-1 text-muted-foreground">
                        Congratulations, <strong>{{ admission.applicant.first_name }} {{ admission.applicant.last_name }}</strong>.
                        <strong>{{ school.name }}</strong> is delighted to offer you a place.
                    </p>
                </div>

                <!-- Admission details -->
                <div class="rounded-2xl border bg-card shadow-sm">
                    <div class="border-b px-5 py-3">
                        <h2 class="text-sm font-semibold">Admission Details</h2>
                    </div>
                    <dl class="divide-y text-sm">
                        <div class="flex items-center justify-between px-5 py-3">
                            <dt class="text-muted-foreground">Admission No.</dt>
                            <dd class="font-mono font-semibold">{{ admission.admission_number }}</dd>
                        </div>
                        <div v-if="admission.school_class" class="flex items-center justify-between px-5 py-3">
                            <dt class="text-muted-foreground">Class</dt>
                            <dd class="font-medium">{{ admission.school_class.name }}</dd>
                        </div>
                        <div v-if="admission.academic_session" class="flex items-center justify-between px-5 py-3">
                            <dt class="text-muted-foreground">Academic Session</dt>
                            <dd class="font-medium">{{ admission.academic_session.name ?? admission.academic_session.code }}</dd>
                        </div>
                        <div v-if="admission.acceptance_deadline" class="flex items-center justify-between px-5 py-3">
                            <dt class="text-muted-foreground">Acceptance Deadline</dt>
                            <dd :class="['font-medium', isDeadlineSoon ? 'text-amber-600 dark:text-amber-400' : '']">
                                {{ new Date(admission.acceptance_deadline).toLocaleDateString(undefined, { dateStyle: 'long' }) }}
                                <span v-if="isDeadlineSoon" class="ml-1 text-xs">({{ daysUntilDeadline }} day{{ daysUntilDeadline !== 1 ? 's' : '' }} left)</span>
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- Action buttons -->
                <div class="rounded-2xl border bg-card p-5 shadow-sm">
                    <p class="mb-4 text-sm text-muted-foreground">
                        Please confirm whether you wish to accept or decline this admission offer.
                        <template v-if="admission.acceptance_deadline">
                            You must respond by <strong>{{ new Date(admission.acceptance_deadline).toLocaleDateString(undefined, { dateStyle: 'long' }) }}</strong>.
                        </template>
                    </p>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <!-- Accept -->
                        <AlertDialog>
                            <AlertDialogTrigger as-child>
                                <button
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground shadow transition-colors hover:bg-primary/90 disabled:opacity-50 disabled:cursor-not-allowed"
                                    :disabled="accepting || isExpiredNow"
                                >
                                    <CheckCircle2 class="h-4 w-4" />
                                    {{ accepting ? 'Processing…' : 'Accept Admission' }}
                                </button>
                            </AlertDialogTrigger>
                            <AlertDialogContent>
                                <AlertDialogHeader>
                                    <AlertDialogTitle>Accept Admission?</AlertDialogTitle>
                                    <AlertDialogDescription>
                                        By accepting, a student account will be created for you at <strong>{{ school.name }}</strong>.
                                        You will receive an email to set your password and access the portal.
                                        This action cannot be undone.
                                    </AlertDialogDescription>
                                </AlertDialogHeader>
                                <AlertDialogFooter>
                                    <AlertDialogCancel>Back</AlertDialogCancel>
                                    <AlertDialogAction :disabled="accepting" @click="submitAccept">
                                        <CheckCircle2 class="mr-2 h-4 w-4" />
                                        {{ accepting ? 'Processing…' : 'Yes, Accept' }}
                                    </AlertDialogAction>
                                </AlertDialogFooter>
                            </AlertDialogContent>
                        </AlertDialog>

                        <!-- Reject -->
                        <AlertDialog>
                            <AlertDialogTrigger as-child>
                                <button
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg border border-destructive px-5 py-2.5 text-sm font-medium text-destructive transition-colors hover:bg-destructive/10"
                                    :disabled="rejecting || isExpiredNow"
                                >
                                    <XCircle class="h-4 w-4" />
                                    {{ rejecting ? 'Processing…' : 'Decline Offer' }}
                                </button>
                            </AlertDialogTrigger>
                            <AlertDialogContent>
                                <AlertDialogHeader>
                                    <AlertDialogTitle>Decline Admission?</AlertDialogTitle>
                                    <AlertDialogDescription>
                                        Are you sure you want to decline this admission offer from <strong>{{ school.name }}</strong>?
                                        This action is difficult to reverse — please contact the school if needed.
                                    </AlertDialogDescription>
                                </AlertDialogHeader>
                                <div class="px-1 pb-2">
                                    <Textarea
                                        v-model="rejectReason"
                                        placeholder="Reason for declining (optional)"
                                        :rows="3"
                                        class="resize-none"
                                    />
                                </div>
                                <AlertDialogFooter>
                                    <AlertDialogCancel>Back</AlertDialogCancel>
                                    <AlertDialogAction
                                        :disabled="rejecting"
                                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                        @click="submitReject"
                                    >
                                        <XCircle class="mr-2 h-4 w-4" />
                                        {{ rejecting ? 'Processing…' : 'Yes, Decline' }}
                                    </AlertDialogAction>
                                </AlertDialogFooter>
                            </AlertDialogContent>
                        </AlertDialog>
                    </div>
                </div>

                <!-- School contact -->
                <p v-if="school.email || school.phone" class="text-center text-xs text-muted-foreground">
                    Questions? Contact {{ school.name }}
                    <template v-if="school.email"> at <a :href="`mailto:${school.email}`" class="underline hover:text-foreground">{{ school.email }}</a></template>
                    <template v-if="school.phone"> or call <strong>{{ school.phone }}</strong></template>.
                </p>
            </div>

        </div>
    </div>
</template>

<script setup lang="ts">
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Textarea } from '@/components/ui/textarea';
import { Head, router, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Clock, GraduationCap, Info, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Admission {
    uuid: string;
    admission_number: string;
    status: 'offered' | 'accepted' | 'rejected' | 'expired';
    status_at?: string;
    acceptance_deadline?: string;
    is_expired: boolean;
    school_class?: { id: number; name: string };
    academic_session?: { id: number; name?: string; code: string };
    applicant?: { first_name: string; last_name: string; email?: string };
}

interface School {
    name: string;
    email?: string;
    phone?: string;
    address?: string;
}

interface Props {
    admission: Admission;
    school: School;
}

const props = defineProps<Props>();

const flash = computed(() => (usePage().props.flash as { success?: string; error?: string; info?: string }) ?? {});

const accepting = ref(false);
const rejecting = ref(false);
const rejectReason = ref('');

const daysUntilDeadline = computed(() => {
    if (!props.admission.acceptance_deadline) return null;
    const diff = new Date(props.admission.acceptance_deadline + 'T23:59:59').getTime() - Date.now();
    return Math.ceil(diff / (1000 * 60 * 60 * 24));
});

const isDeadlineSoon = computed(() => daysUntilDeadline.value !== null && daysUntilDeadline.value >= 0 && daysUntilDeadline.value <= 5);

// Treat the deadline as end-of-day. Combine server flag (page-load time) with
// a client-side check so the UI updates even if the page was left open.
const isExpiredNow = computed(() =>
    props.admission.is_expired ||
    props.admission.status === 'expired' ||
    (daysUntilDeadline.value !== null && daysUntilDeadline.value < 0)
);

const submitAccept = () => {
    accepting.value = true;
    router.post(
        window.location.pathname.replace('/respond', '/accept'),
        {},
        { onFinish: () => { accepting.value = false; } },
    );
};

const submitReject = () => {
    rejecting.value = true;
    router.post(
        window.location.pathname.replace('/respond', '/reject'),
        { reason: rejectReason.value || null },
        { onFinish: () => { rejecting.value = false; } },
    );
};
</script>

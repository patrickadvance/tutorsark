<template>
    <SchoolLayout container :title="`Submission ${submission.reference_code}`" class="space-y-6" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ submission.reference_code }}</h2>
                    <Badge :variant="statusVariant(submission.status)">{{ capitalize(submission.status) }}</Badge>
                </div>
                <p class="text-muted-foreground">Submission for <strong>{{ submission.form?.title }}</strong></p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <a :href="submissionsExportCsv.url({ formSubmission: submission.uuid })">
                    <Button variant="outline" size="sm">
                        <Download class="mr-2 h-4 w-4" />Export CSV
                    </Button>
                </a>
                <Button variant="outline" size="sm" @click="statusDialogOpen = true">
                    <RefreshCw class="mr-2 h-4 w-4" />Change Status
                </Button>
                <Link :href="submissionsIndex.url({ form: submission.form!.uuid })">
                    <Button variant="outline"><ArrowLeft class="mr-2 h-4 w-4" />Back</Button>
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Main content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Responses -->
                <Card>
                    <CardHeader>
                        <CardTitle>Responses</CardTitle>
                        <CardDescription>{{ submission.responses?.length ?? 0 }} field responses</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-6">
                        <div v-if="!submission.responses || submission.responses.length === 0" class="py-4 text-center text-muted-foreground">
                            No responses recorded.
                        </div>
                        <div v-for="resp in submission.responses" :key="resp.uuid" class="space-y-1 border-b pb-4 last:border-b-0">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-medium">{{ resp.field?.label ?? 'Unknown Field' }}</p>
                                <Badge v-if="resp.field?.input_type" variant="outline" class="text-xs">{{ resp.field.input_type.label }}</Badge>
                            </div>

                            <!-- File field: show download chips -->
                            <template v-if="resp.field?.input_type?.name === 'file'">
                                <div v-if="!resp.value" class="text-sm text-muted-foreground">—</div>
                                <div v-else class="flex flex-wrap gap-2 mt-1">
                                    <a
                                        v-for="(file, i) in parseFiles(resp.value)"
                                        :key="i"
                                        :href="submissionsDownloadFile.url({ formSubmission: submission.uuid }, { query: { response: resp.uuid, file: i } })"
                                        class="inline-flex items-center gap-1.5 rounded-md border bg-muted px-3 py-1.5 text-xs font-medium hover:bg-accent transition-colors"
                                    >
                                        <FileDown class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                                        <span class="max-w-[200px] truncate">{{ file.original_name }}</span>
                                        <span class="text-muted-foreground">({{ formatFileSize(file.size) }})</span>
                                    </a>
                                </div>
                            </template>

                            <!-- Regular field: show text + copy button -->
                            <template v-else>
                                <div class="flex items-start gap-2">
                                    <p class="flex-1 whitespace-pre-wrap text-sm">{{ resp.value || '—' }}</p>
                                    <Button
                                        v-if="resp.value"
                                        variant="ghost"
                                        size="icon"
                                        class="h-6 w-6 shrink-0 text-muted-foreground hover:text-foreground"
                                        @click="copyValue(resp.uuid, resp.value)"
                                    >
                                        <Check v-if="copiedId === resp.uuid" class="h-3.5 w-3.5 text-green-500" />
                                        <Copy v-else class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </template>
                        </div>
                    </CardContent>
                </Card>

                <!-- Status History -->
                <Card v-if="submission.status_changes && submission.status_changes.length > 0">
                    <CardHeader>
                        <CardTitle>Status History</CardTitle>
                        <CardDescription>{{ submission.status_changes.length }} status change(s)</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div class="relative space-y-0">
                            <div
                                v-for="(change, idx) in submission.status_changes"
                                :key="idx"
                                class="relative flex gap-4 pb-6 last:pb-0"
                            >
                                <!-- Timeline line -->
                                <div class="flex flex-col items-center">
                                    <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border bg-background">
                                        <History class="h-3 w-3 text-muted-foreground" />
                                    </div>
                                    <div v-if="idx < submission.status_changes.length - 1" class="w-px flex-1 bg-border" />
                                </div>
                                <!-- Content -->
                                <div class="flex-1 space-y-1 pb-2">
                                    <div class="flex items-center gap-2 text-sm">
                                        <Badge :variant="statusVariant(change.from_status)" class="text-xs">{{ capitalize(change.from_status) }}</Badge>
                                        <ArrowRight class="h-3 w-3 text-muted-foreground" />
                                        <Badge :variant="statusVariant(change.to_status)" class="text-xs">{{ capitalize(change.to_status) }}</Badge>
                                    </div>
                                    <p v-if="change.reason" class="text-sm text-muted-foreground">{{ change.reason }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        <span v-if="change.changed_by">{{ change.changed_by.name }} &mdash; </span>
                                        <DateTime :date="change.changed_at" format="datetime" />
                                    </p>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
                <!-- Reviews -->
                <ReviewCard
                    :reviews="submission.reviews"
                    :store-endpoint="submissionsStoreReview.url({ formSubmission: submission.uuid })"
                />
            </div>
            <div class="space-y-6">
                <!-- Details -->
                <Card>
                    <CardHeader><CardTitle class="text-base">Details</CardTitle></CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Applicant</span>
                            <span>{{ submission.applicant?.name ?? 'Anonymous' }}</span>
                        </div>
                        <div v-if="submission.applicant?.email" class="flex justify-between">
                            <span class="text-muted-foreground">Email</span>
                            <span class="text-xs">{{ submission.applicant.email }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Submitted</span>
                            <DateTime v-if="submission.submitted_at" :date="submission.submitted_at" format="datetime" />
                            <span v-else>—</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Form</span>
                            <Link v-if="submission.form" :href="formsShow.url({ form: submission.form.uuid })" class="hover:underline">
                                {{ submission.form.title }}
                            </Link>
                        </div>
                    </CardContent>
                </Card>

                <!-- Context Info -->
                <Card v-if="submission.context && Object.keys(submission.context).length > 0">
                    <CardHeader><CardTitle class="text-base">Context</CardTitle></CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <div v-if="submission.context.ip_address" class="flex justify-between">
                            <span class="text-muted-foreground">IP Address</span>
                            <span class="font-mono text-xs">{{ submission.context.ip_address }}</span>
                        </div>
                        <div v-if="submission.context.user_agent" class="space-y-1">
                            <span class="text-muted-foreground">User Agent</span>
                            <p class="break-all text-xs text-muted-foreground">{{ submission.context.user_agent }}</p>
                        </div>
                        <div v-if="submission.context.referrer" class="flex justify-between">
                            <span class="text-muted-foreground">Referrer</span>
                            <span class="truncate text-xs">{{ submission.context.referrer }}</span>
                        </div>
                        <div v-if="submission.context.page_url" class="space-y-1">
                            <span class="text-muted-foreground">Page URL</span>
                            <p class="break-all text-xs text-muted-foreground">{{ submission.context.page_url }}</p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Status -->
                <Card>
                    <CardHeader><CardTitle class="text-base">Status</CardTitle></CardHeader>
                    <CardContent>
                        <Button variant="outline" class="w-full justify-start" @click="statusDialogOpen = true">
                            <RefreshCw class="mr-2 h-4 w-4" />Change Status
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>

        <ChangeStatusDialog
            v-model:open="statusDialogOpen"
            :submit-url="submissionsChangeStatus.url({ formSubmission: submission.uuid })"
            :current-status="submission.status"
            :statuses="statuses"
            title="Change Submission Status"
            :description="`Update the status for submission <strong>${submission.reference_code}</strong>.`"
        />
    </SchoolLayout>
</template>

<script setup lang="ts">
import { show as formsShow } from '@/routes/school/form-management/forms';
import { index as submissionsIndex } from '@/routes/school/form-management/forms/submissions';
import { changeStatus as submissionsChangeStatus, storeReview as submissionsStoreReview, exportCsv as submissionsExportCsv, downloadFile as submissionsDownloadFile } from '@/routes/school/form-management/submissions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import DateTime from '@/components/DateTime.vue';
import ReviewCard from '@/components/ReviewCard.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Check, Copy, Download, FileDown, History, RefreshCw } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface ResponseItem {
    uuid: string;
    value: string;
    field?: {
        uuid: string;
        label: string;
        input_type?: { id: number; name: string; label: string };
    };
}

interface ReviewItem {
    uuid: string;
    rating: number;
    message: string;
    reviewer?: { id: number; name: string };
    created_at: string;
}

interface StatusChange {
    from_status: string;
    to_status: string;
    reason?: string;
    changed_at: string;
    changed_by?: { id: number; name: string };
}

interface SubmissionContext {
    ip_address?: string;
    user_agent?: string;
    referrer?: string;
    page_url?: string;
    [key: string]: unknown;
}

interface SubmissionData {
    uuid: string;
    reference_code: string;
    status: string;
    submitted_at?: string;
    form?: { uuid: string; title: string };
    applicant?: { id: number; name: string; email: string };
    responses?: ResponseItem[];
    status_changes?: StatusChange[];
    context?: SubmissionContext;
    reviews?: ReviewItem[];
}

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1).replace(/_/g, ' ');

const statusVariant = (status: string) => {
    const map: Record<string, string> = {
        submitted: 'secondary', in_review: 'default', reviewed: 'outline',
        accepted: 'default', rejected: 'destructive',
    };
    return (map[status] ?? 'secondary') as 'default' | 'secondary' | 'destructive' | 'outline';
};

const props = defineProps<{
    submission: SubmissionData;
    statuses: { value: string; label: string; variant?: 'default' | 'secondary' | 'destructive' | 'outline'; destructive?: boolean }[];
}>();

void props; // props are used in the template

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Forms', href: '/form-management/forms' },
    { title: props.submission.form?.title ?? 'Form', href: props.submission.form ? formsShow.url({ form: props.submission.form.uuid }) : '#' },
    { title: props.submission.reference_code, href: '#' },
]);

const statusDialogOpen = ref(false);

const copiedId = ref<string | null>(null);

const copyValue = (id: string, value: string) => {
    navigator.clipboard.writeText(value).then(() => {
        copiedId.value = id;
        setTimeout(() => { copiedId.value = null; }, 2000);
    });
};

interface FileData {
    path: string;
    original_name: string;
    size: number;
    mime_type: string;
}

const parseFiles = (value: string): FileData[] => {
    try {
        const parsed = JSON.parse(value);
        return Array.isArray(parsed) ? parsed : [parsed];
    } catch {
        return [];
    }
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};


</script>

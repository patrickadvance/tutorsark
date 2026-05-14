<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import SupportTicket from '@/components/support/SupportTicket.vue';
import TicketThread from '@/components/support/TicketThread.vue';
import { type BreadcrumbItem } from '@/types';
import type { BadgeVariants } from '@/components/ui/badge';

interface Author { id: number; name: string }
interface Attachment { uuid: string; original_name: string; size: number; mime_type: string; uploaded_by: number }
interface Reply { uuid: string; body: string; is_internal: boolean; created_at: string; author: Author; documents: Attachment[] }
interface Category { id: number; name: string }
interface Ticket {
    uuid: string; title: string; description: string; priority: string; status: string;
    created_at: string; due_at: string | null;
    is_overdue_flag: boolean; notify_via_email: boolean; category: Category | null; submitter: Author; assigned_agent: Author | null; replies: Reply[]; documents: Attachment[];
}
interface Option { value: string; label: string; variant: BadgeVariants['variant'] }

const props = defineProps<{
    ticket: Ticket;
    statuses: Option[];
    priorities: Option[];
    isStaff: boolean;
    attachmentDownloadBase: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Support Tickets', href: '/support/tickets' },
    { title: props.ticket.title, href: '#' },
];
</script>

<template>
    <Head :title="ticket.title" />

    <SchoolLayout container :title="ticket.title" :breadcrumbs="breadcrumbs">
        <SupportTicket
            :ticket="ticket"
            :statuses="statuses"
            :priorities="priorities"
            :is-staff="isStaff"
            :update-url="`/support/tickets/${ticket.uuid}`"
            :attachment-download-base="attachmentDownloadBase"
        />
        <TicketThread
            :ticket="ticket"
            :is-staff="isStaff"
            :reply-url="`/support/tickets/${ticket.uuid}/replies`"
            :attachment-download-base="attachmentDownloadBase"
        />
    </SchoolLayout>
</template>

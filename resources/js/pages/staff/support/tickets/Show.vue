<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import StaffLayout from '@/layouts/StaffLayout.vue';
import SupportTicket from '@/components/support/SupportTicket.vue';
import TicketThread from '@/components/support/TicketThread.vue';
import { type BreadcrumbItem } from '@/types';
import type { BadgeVariants } from '@/components/ui/badge';

interface Agent { id: number; name: string }
interface Category { id: number; name: string }
interface Attachment { uuid: string; original_name: string; size: number; mime_type: string; uploaded_by: number }
interface Reply { uuid: string; body: string; is_internal: boolean; created_at: string; author: Agent; documents: Attachment[] }
interface Ticket {
    uuid: string; title: string; description: string; priority: string; status: string;
    created_at: string; due_at: string | null;
    is_overdue_flag: boolean; notify_via_email: boolean; submitter: Agent; assigned_agent: Agent | null; category: Category | null; replies: Reply[]; documents: Attachment[];
}
interface Option { value: string; label: string; variant: BadgeVariants['variant'] }

const props = defineProps<{
    ticket: Ticket;
    statuses: Option[];
    priorities: Option[];
    agents: Agent[];
    isStaff: boolean;
    attachmentDownloadBase: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/staff/dashboard' },
    { title: 'Support Tickets', href: '//staff.tutorsark.test/support/tickets' },
    { title: props.ticket.title, href: '#' },
];
</script>

<template>
    <StaffLayout :breadcrumbs="breadcrumbs">
        <Head :title="ticket.title" />

        <div class="p-6 space-y-6">
            <SupportTicket
                :ticket="ticket"
                :statuses="statuses"
                :priorities="priorities"
                :agents="agents"
                :is-staff="isStaff"
                :status-url="`//staff.tutorsark.test/support/tickets/${ticket.uuid}/status`"
                :priority-url="`//staff.tutorsark.test/support/tickets/${ticket.uuid}/priority`"
                :assign-url="`//staff.tutorsark.test/support/tickets/${ticket.uuid}/assign`"
                :attachment-download-base="attachmentDownloadBase"
            />
            <TicketThread
                :ticket="ticket"
                :is-staff="isStaff"
                :reply-url="`//staff.tutorsark.test/support/tickets/${ticket.uuid}/replies`"
                :attachment-download-base="attachmentDownloadBase"
            />
        </div>
    </StaffLayout>
</template>

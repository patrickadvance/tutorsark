<script setup lang="ts">
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import { Label } from '@/components/ui/label';
import { RichTextEditor } from '@/components/ui/rich-text-editor';
import TicketAttachments from '@/components/support/TicketAttachments.vue';
import FileAttachmentInput from '@/components/support/FileAttachmentInput.vue';
import type { User } from '@/types';
import { Loader2, Lock, Paperclip, Send, XCircle } from 'lucide-vue-next';

const getInitials = (name: string) =>
    name.split(' ').slice(0, 2).map(n => n[0]).join('').toUpperCase();

interface Author { id: number; name: string; avatar?: string }
interface Attachment {
    uuid: string;
    original_name: string;
    size: number;
    mime_type: string;
    uploaded_by: number;
}
interface Reply {
    uuid: string;
    body: string;
    is_internal: boolean;
    created_at: string;
    author: Author;
    documents: Attachment[];
}
interface Category { id: number; name: string }
interface Ticket {
    uuid: string;
    title: string;
    description: string;
    status: string;
    priority: string;
    created_at: string;
    category: Category | null;
    submitter: Author;
    replies: Reply[];
}

const props = defineProps<{
    ticket: Ticket;
    isStaff: boolean;
    replyUrl: string;
    attachmentDownloadBase?: string;
}>();

const page = usePage();
const authUser = computed(() => page.props.auth?.user as User | undefined);

const form = useForm({ body: '', is_internal: false, attachments: [] as File[] });
const isClosed     = computed(() => props.ticket.status === 'closed');
const isUnassigned = computed(() => props.ticket.status === 'open');
const canReply     = computed(() => !isClosed.value && !isUnassigned.value);
const isEmpty      = computed(() => !form.body || form.body === '<p></p>' || form.body.trim() === '');

function submit() {
    form.post(props.replyUrl, { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <div>
        <!-- ─── Replies ─────────────────────────────────────────────────────── -->
        <div
            v-for="(reply, index) in ticket.replies"
            :key="reply.uuid"
            class="flex gap-3 sm:gap-4"
        >
            <div class="flex flex-col items-center">
                <Avatar
                    size="sm"
                    class="ring-2 ring-background"
                    :class="reply.is_internal ? 'ring-amber-300' : ''"
                >
                    <AvatarImage v-if="reply.author.avatar" :src="reply.author.avatar" :alt="reply.author.name" />
                    <AvatarFallback
                        class="text-xs font-bold"
                        :class="reply.is_internal
                            ? 'bg-amber-400 text-amber-900'
                            : 'bg-secondary text-secondary-foreground'"
                    >
                        {{ getInitials(reply.author.name) }}
                    </AvatarFallback>
                </Avatar>
                <div
                    v-if="index < ticket.replies.length - 1 || canReply"
                    class="mt-1.5 w-px flex-1 bg-border"
                />
            </div>

            <Card
                class="mb-4 flex-1 min-w-0"
                :class="reply.is_internal
                    ? 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/30'
                    : ''"
            >
                <CardHeader
                    class="flex flex-row flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b px-4 py-2.5 space-y-0"
                    :class="reply.is_internal ? 'border-amber-200 dark:border-amber-800' : ''"
                >
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold">{{ reply.author.name }}</span>
                        <span
                            v-if="reply.is_internal && isStaff"
                            class="flex items-center gap-1 rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300"
                        >
                            <Lock class="h-2.5 w-2.5" /> Internal note
                        </span>
                    </div>
                    <time class="text-xs text-muted-foreground">{{ reply.created_at }}</time>
                </CardHeader>
                <CardContent class="px-4 py-3">
                    <div
                        class="prose prose-sm dark:prose-invert max-w-none"
                        v-html="reply.body"
                    />
                    <!-- Reply attachments -->
                    <div v-if="reply.documents?.length && attachmentDownloadBase" class="mt-3 border-t pt-3">
                        <p class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                            <Paperclip class="h-3 w-3" /> Attachments
                        </p>
                        <TicketAttachments
                            :documents="reply.documents"
                            :download-base="attachmentDownloadBase"
                        />
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ─── Reply form ──────────────────────────────────────────────────── -->
        <div v-if="canReply" class="flex gap-3 sm:gap-4">
            <Card
                class="flex-1 min-w-0 transition-colors"
                :class="form.is_internal
                    ? 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/30'
                    : ''"
            >
                <!-- Internal note toggle (staff only) -->
                <CardHeader
                    class="flex flex-row items-center justify-between gap-3 px-4 py-2.5"
                    :class="form.is_internal ? 'border-amber-200 dark:border-amber-800' : ''"
                >
                    <div class="flex items-center gap-3">
                        <!-- Auth user avatar -->
                        <Avatar
                            size="sm"
                            class="shrink-0 ring-2 ring-background"
                            :class="form.is_internal ? 'ring-amber-300' : ''"
                        >
                            <AvatarImage v-if="authUser?.avatar" :src="authUser.avatar" :alt="authUser.name" />
                            <AvatarFallback
                                class="text-xs font-bold"
                                :class="form.is_internal
                                    ? 'bg-amber-400 text-amber-900'
                                    : 'bg-primary text-primary-foreground'"
                            >
                                <span v-if="authUser">{{ getInitials(authUser.name) }}</span>
                                <Send v-else class="h-3.5 w-3.5" />
                            </AvatarFallback>
                        </Avatar>
                        <div v-if="isStaff" class="flex items-center gap-3">
                            <Switch
                                id="is_internal"
                                v-model:model-value="form.is_internal"
                                :class="form.is_internal ? 'data-[state=checked]:bg-amber-400' : ''"
                            />
                            <Label
                                for="is_internal"
                                class="flex cursor-pointer items-center gap-1.5 text-xs font-medium"
                                :class="form.is_internal ? 'text-amber-700 dark:text-amber-400' : 'text-muted-foreground'"
                            >
                                <Lock class="h-3 w-3" />
                                {{ form.is_internal ? 'Internal note — hidden from submitter' : 'Mark as internal note' }}
                            </Label>
                        </div>
                    </div>

                    <Button
                        type="button"
                        size="sm"
                        :disabled="form.processing || isEmpty"
                        :variant="form.is_internal ? 'outline' : 'default'"
                        class="ml-auto gap-1.5"
                        :class="form.is_internal ? 'border-amber-400 text-amber-700 hover:bg-amber-100 dark:border-amber-700 dark:text-amber-400' : ''"
                        @click="submit"
                    >
                        <Loader2 v-if="form.processing" class="h-3.5 w-3.5 animate-spin" />
                        <Send v-else class="h-3.5 w-3.5" />
                        {{ form.is_internal ? 'Post Internal Note' : 'Post Reply' }}
                    </Button>
                </CardHeader>

                <CardContent class="p-0">
                    <RichTextEditor
                        class="rounded-none"
                        v-model="form.body"
                        placeholder="Write your reply…"
                        :max-length="5000"
                        :disabled="form.processing"
                        :class="form.is_internal ? 'border-amber-300 focus-within:ring-amber-400 dark:border-amber-800' : ''"
                    />
                    <p v-if="form.errors.body" class="flex items-center gap-1 px-3 pb-1 text-xs text-destructive">
                        <XCircle class="h-3.5 w-3.5" /> {{ form.errors.body }}
                    </p>
                    <!-- File attachment input -->
                    <div class="border-t px-3 py-3">
                        <FileAttachmentInput
                            v-model="form.attachments"
                            :disabled="form.processing"
                        />
                        <p v-for="(_, i) in form.attachments" :key="i">
                            <span v-if="form.errors[`attachments.${i}`]" class="text-xs text-destructive">{{ form.errors[`attachments.${i}`] }}</span>
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ─── Unassigned notice ────────────────────────────────────────────── -->
        <div v-else-if="isUnassigned" class="flex gap-3 sm:gap-4">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center" aria-hidden="true">
                <div class="h-2 w-2 rounded-full bg-border" />
            </div>
            <Card class="flex-1">
                <CardContent class="px-4 py-3 text-sm text-muted-foreground">
                    <span v-if="isStaff">Assign this ticket to an agent before posting a reply.</span>
                    <span v-else>This ticket hasn't been assigned to an agent yet. You'll be notified once it's picked up.</span>
                </CardContent>
            </Card>
        </div>

        <!-- ─── Closed notice ───────────────────────────────────────────────── -->
        <div v-else class="flex gap-3 sm:gap-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center" aria-hidden="true">
                <div class="h-2 w-2 rounded-full bg-border" />
            </div>
            <Card class="flex-1">
                <CardContent class="px-4 py-3 text-sm text-muted-foreground">
                    This ticket is closed. No further replies can be added.
                </CardContent>
            </Card>
        </div>
    </div>
</template>

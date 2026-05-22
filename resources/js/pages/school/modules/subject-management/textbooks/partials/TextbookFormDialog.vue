<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-h-[90vh] max-w-2xl overflow-y-auto">
            <DialogHeader>
                <DialogTitle>{{ textbook ? 'Edit Textbook' : 'New Textbook' }}</DialogTitle>
                <DialogDescription>
                    {{ textbook ? 'Update textbook details' : 'Add a new textbook to the library' }}
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5 py-1" @submit.prevent="submit">

                <!-- Title -->
                <div class="space-y-2">
                    <Label for="dlg-title">Title <span class="text-destructive">*</span></Label>
                    <Input id="dlg-title" v-model="form.title" type="text" placeholder="e.g. New General Mathematics" :class="{ 'border-destructive': form.errors.title }" />
                    <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
                </div>

                <!-- Grid fields -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="dlg-author">Author <span class="text-destructive">*</span></Label>
                        <Input id="dlg-author" v-model="form.author" type="text" placeholder="e.g. J. B. Channon" :class="{ 'border-destructive': form.errors.author }" />
                        <p v-if="form.errors.author" class="text-sm text-destructive">{{ form.errors.author }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="dlg-isbn">ISBN <span class="text-destructive">*</span></Label>
                        <Input id="dlg-isbn" v-model="form.isbn" type="text" placeholder="e.g. 978-3-16-148410-0" :class="{ 'border-destructive': form.errors.isbn }" />
                        <p v-if="form.errors.isbn" class="text-sm text-destructive">{{ form.errors.isbn }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="dlg-edition">Edition <span class="text-destructive">*</span></Label>
                        <Input id="dlg-edition" v-model="form.edition" type="text" placeholder="e.g. 3rd Edition" :class="{ 'border-destructive': form.errors.edition }" />
                        <p v-if="form.errors.edition" class="text-sm text-destructive">{{ form.errors.edition }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="dlg-publisher">Publisher <span class="text-destructive">*</span></Label>
                        <Input id="dlg-publisher" v-model="form.publisher" type="text" placeholder="e.g. Longman" :class="{ 'border-destructive': form.errors.publisher }" />
                        <p v-if="form.errors.publisher" class="text-sm text-destructive">{{ form.errors.publisher }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="dlg-published_year">Year Published <span class="text-destructive">*</span></Label>
                        <Input id="dlg-published_year" v-model="form.published_year" type="number" placeholder="e.g. 2020" min="1900" :max="currentYear + 1" :class="{ 'border-destructive': form.errors.published_year }" />
                        <p v-if="form.errors.published_year" class="text-sm text-destructive">{{ form.errors.published_year }}</p>
                    </div>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="dlg-description">Description</Label>
                    <Textarea id="dlg-description" v-model="form.description" placeholder="Optional notes about this textbook..." :rows="3" />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>

                <!-- Active toggle -->
                <div class="flex items-center space-x-3">
                    <Switch id="dlg-is_active" v-model:model-value="form.is_active" />
                    <Label for="dlg-is_active">Active</Label>
                </div>

                <Separator />

                <!-- Resources -->
                <div class="space-y-4">
                    <div>
                        <p class="text-sm font-medium">Resources</p>
                        <p class="text-xs text-muted-foreground">Attach an external link — optional.</p>
                    </div>

                    <!-- External URL -->
                    <div class="space-y-2">
                        <Label for="dlg-external_url">External URL</Label>
                        <div class="flex items-center gap-2">
                            <Link2 class="h-4 w-4 shrink-0 text-muted-foreground" />
                            <Input id="dlg-external_url" v-model="form.external_url" type="url" placeholder="https://..." class="flex-1" />
                        </div>
                        <p v-if="form.errors.external_url" class="text-sm text-destructive">{{ form.errors.external_url }}</p>
                    </div>
                </div>

                <DialogFooter class="pt-2">
                    <Button type="button" variant="ghost" :disabled="form.processing" @click="$emit('update:open', false)">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ textbook ? 'Update Textbook' : 'Create Textbook' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/subject-management/textbooks';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Link2, Loader2 } from 'lucide-vue-next';
import { watch } from 'vue';

interface Textbook {
    uuid: string;
    title: string;
    author?: string;
    isbn?: string;
    edition?: string;
    publisher?: string;
    published_year?: number | null;
    description?: string;
    external_url?: string;
    is_active: boolean;
}

interface Props {
    open: boolean;
    textbook?: Textbook;
}

const props = defineProps<Props>();
const emit = defineEmits<{ (e: 'update:open', value: boolean): void }>();

const currentYear = new Date().getFullYear();

const form = useForm({
    title:          '',
    author:         '',
    isbn:           '',
    edition:        '',
    publisher:      '',
    published_year: '',
    description:    '',
    external_url:   '',
    is_active:      true,
});

const populateForm = (book?: Textbook) => {
    form.title          = book?.title ?? '';
    form.author         = book?.author ?? '';
    form.isbn           = book?.isbn ?? '';
    form.edition        = book?.edition ?? '';
    form.publisher      = book?.publisher ?? '';
    form.published_year = book?.published_year?.toString() ?? '';
    form.description    = book?.description ?? '';
    form.external_url   = book?.external_url ?? '';
    form.is_active      = book?.is_active ?? true;
    form.clearErrors();
};

watch(() => props.open, (isOpen) => {
    if (isOpen) {
        populateForm(props.textbook);
    }
});

const submit = () => {
    if (props.textbook) {
        form.put(update.url({ textbook: props.textbook.uuid }), {
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url(), {
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>

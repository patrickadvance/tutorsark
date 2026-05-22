<template>
    <Card>
        <CardHeader>
            <div class="flex items-center justify-between">
                <div>
                    <CardTitle>{{ title }}</CardTitle>
                    <CardDescription>{{ description }}</CardDescription>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Average Rating -->
                    <div v-if="reviews && reviews.length > 0" class="text-right">
                        <div class="flex items-center gap-1">
                            <Star class="h-4 w-4 fill-amber-400 text-amber-400" />
                            <span class="text-sm font-medium">{{ averageRating.toFixed(1) }}</span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ reviews.length }} review{{ reviews.length !== 1 ? 's' : '' }}
                        </p>
                    </div>
                    <!-- Add Review Button -->
                    <Button size="sm" @click="isDialogOpen = true">
                        <Plus class="mr-1 h-4 w-4" />
                        Add Review
                    </Button>
                </div>
            </div>
        </CardHeader>

        <CardContent class="p-4">
            <!-- Reviews List -->
            <div v-if="reviews && reviews.length > 0" class="space-y-3">
                <div
                    v-for="review in reviews"
                    :key="review.id ?? review.uuid"
                    class="rounded-lg border p-4 transition-colors hover:bg-muted/50"
                >
                    <div class="mb-3 flex items-start justify-between">
                        <div class="flex items-center gap-2">
                            <div class="flex">
                                <Star
                                    v-for="i in 5"
                                    :key="i"
                                    class="h-4 w-4"
                                    :class="i <= review.rating ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground/30'"
                                />
                            </div>
                            <span class="text-sm font-medium text-muted-foreground">{{ review.rating }}/5</span>
                        </div>
                        <DateTime :date="review.created_at" format="datetime" class="text-xs text-muted-foreground" />
                    </div>

                    <p class="mb-3 text-sm leading-relaxed">{{ review.message }}</p>

                    <div class="flex items-center gap-2">
                        <Avatar class="h-7 w-7 text-xs">
                            <AvatarImage
                                v-if="review.reviewer?.avatar"
                                :src="review.reviewer.avatar"
                                :alt="getReviewerName(review)"
                            />
                            <AvatarFallback>{{ getInitials(getReviewerName(review)) }}</AvatarFallback>
                        </Avatar>
                        <span class="text-sm text-muted-foreground">{{ getReviewerName(review) }}</span>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="flex flex-col items-center gap-3 py-8 text-center">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                    <MessageSquare class="h-6 w-6 text-muted-foreground" />
                </div>
                <div class="space-y-1">
                    <p class="font-medium">{{ emptyStateMessage }}</p>
                    <p class="text-sm text-muted-foreground">{{ emptyStateSubMessage }}</p>
                </div>
                <Button @click="isDialogOpen = true">
                    <Plus class="mr-2 h-4 w-4" />
                    Write First Review
                </Button>
            </div>
        </CardContent>

        <!-- Add Review Dialog -->
        <Dialog v-model:open="isDialogOpen">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <div class="flex h-6 w-6 items-center justify-center rounded-md bg-yellow-500">
                            <Star class="h-3 w-3 text-white" />
                        </div>
                        Add Your Review
                    </DialogTitle>
                    <DialogDescription>
                        Share your experience and help others make informed decisions.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-4">
                    <!-- Rating -->
                    <div class="space-y-2">
                        <Label>Rating</Label>
                        <div class="flex flex-col items-center gap-2 rounded-lg bg-muted p-3">
                            <div class="flex items-center gap-1">
                                <button
                                    v-for="star in 5"
                                    :key="star"
                                    type="button"
                                    class="transition-transform hover:scale-110 focus:outline-none"
                                    @click="form.rating = star"
                                    @mouseover="hoverRating = star"
                                    @mouseleave="hoverRating = 0"
                                >
                                    <Star
                                        class="h-6 w-6"
                                        :class="(hoverRating > 0 ? star <= hoverRating : star <= form.rating)
                                            ? 'fill-amber-400 text-amber-400'
                                            : 'text-muted-foreground/30'"
                                    />
                                </button>
                            </div>
                            <p class="text-sm text-muted-foreground">{{ ratingText }}</p>
                        </div>
                        <p v-if="form.errors.rating" class="text-xs text-destructive">{{ form.errors.rating }}</p>
                    </div>

                    <!-- Message -->
                    <div class="space-y-2">
                        <Label for="review-message">Your Review</Label>
                        <Textarea
                            id="review-message"
                            v-model="form.message"
                            :placeholder="messagePlaceholder"
                            :rows="4"
                            class="resize-none"
                            :class="{ 'border-destructive': form.errors.message }"
                        />
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-muted-foreground">Minimum 10 characters</span>
                            <span :class="form.message.length > maxCharacters ? 'text-destructive' : 'text-muted-foreground'">
                                {{ form.message.length }}/{{ maxCharacters }}
                            </span>
                        </div>
                        <p v-if="form.errors.message" class="text-xs text-destructive">{{ form.errors.message }}</p>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button variant="outline" class="flex-1" :disabled="form.processing" @click="isDialogOpen = false">
                        Cancel
                    </Button>
                    <Button class="flex-1" :disabled="!canSubmit || form.processing" @click="submitReview">
                        <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        <Star v-else class="mr-2 h-4 w-4" />
                        {{ form.processing ? 'Submitting...' : 'Submit Review' }}
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>
    </Card>
</template>

<script setup lang="ts">
import DateTime from '@/components/DateTime.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2, MessageSquare, Plus, Star } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Review {
    id?: number;
    uuid?: string;
    rating: number;
    message: string;
    created_at: string;
    reviewer?: {
        name?: string;
        avatar?: string;
    };
    [key: string]: any;
}

interface Props {
    reviews?: Review[];
    storeEndpoint: string;
    title?: string;
    description?: string;
    messagePlaceholder?: string;
    maxCharacters?: number;
    emptyStateMessage?: string;
    emptyStateSubMessage?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Reviews',
    description: 'Add your review and view previous feedback',
    messagePlaceholder: 'Write your review or feedback...',
    maxCharacters: 2000,
    emptyStateMessage: 'No reviews yet',
    emptyStateSubMessage: 'Be the first to add a review',
});

const isDialogOpen = ref(false);
const hoverRating = ref(0);

const form = useForm({ rating: 0, message: '' });

const canSubmit = computed(() =>
    form.rating > 0 &&
    form.message.trim().length >= 10 &&
    form.message.length <= props.maxCharacters!,
);

const averageRating = computed(() => {
    if (!props.reviews?.length) return 0;
    return props.reviews.reduce((sum, r) => sum + r.rating, 0) / props.reviews.length;
});

const ratingText = computed(() => {
    const active = hoverRating.value > 0 ? hoverRating.value : form.rating;
    return (['Select a rating', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'])[active] ?? '';
});

const getReviewerName = (review: Review) => review.reviewer?.name ?? 'Anonymous';

const getInitials = (name: string) => {
    if (name === 'Anonymous') return 'A';
    return name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2);
};

const submitReview = () => {
    form.post(props.storeEndpoint, {
        onSuccess: () => {
            form.reset();
            isDialogOpen.value = false;
        },
    });
};
</script>

<template>
    <Card class="border-gray-200 shadow-sm">
        <CardHeader class="bg-white border-b border-gray-100 pb-4">
            <div class="flex items-center justify-between">
                <div>
                    <CardTitle class="text-lg font-semibold text-gray-900">{{ title }}</CardTitle>
                    <CardDescription class="text-gray-600 text-sm">{{ description }}</CardDescription>
                </div>
                <div class="flex items-center space-x-3">
                    <!-- Average Rating Display -->
                    <div v-if="reviews && reviews.length > 0" class="text-right">
                        <div class="flex items-center space-x-1">
                            <Star class="h-4 w-4 text-amber-400 fill-current" />
                            <span class="text-sm font-medium text-gray-900">{{ averageRating.toFixed(1) }}</span>
                        </div>
                        <p class="text-xs text-gray-500">{{ reviews.length }} review{{ reviews.length !== 1 ? 's' : '' }}</p>
                    </div>
                    <!-- Add Review Button -->
                    <Button
                        @click="openDialog"
                        size="sm"
                        class="text-white"
                    >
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
                    :key="review.id" 
                    class="border border-gray-200 rounded-lg p-4 bg-white hover:border-gray-300 transition-colors"
                >
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center space-x-2">
                            <div class="flex">
                                <Star 
                                    v-for="i in 5" 
                                    :key="i" 
                                    class="h-4 w-4"
                                    :class="i <= review.rating ? 'text-amber-400 fill-current' : 'text-gray-300'"
                                />
                            </div>
                            <span class="text-sm font-medium text-gray-600">
                                {{ review.rating }}/5
                            </span>
                        </div>
                        <time class="text-xs text-gray-500">
                            {{ formatDate(review.created_at) }}
                        </time>
                    </div>
                    
                    <!-- Review Message -->
                    <p class="text-gray-700 text-sm mb-3 leading-relaxed">{{ review.message }}</p>
                    
                    <!-- Reviewer Info -->
                    <div class="flex items-center gap-x-2">
                        <Avatar>
                            <AvatarImage 
                                v-if="review.reviewer?.avatar_url" 
                                :src="review.reviewer.avatar_url" 
                                :alt="getReviewerName(review)" 
                            />
                            <AvatarFallback>{{ getReviewerInitials(review) }}</AvatarFallback>
                        </Avatar>
                        <span class="text-sm text-gray-600">{{ getReviewerName(review) }}</span>
                    </div>
                </div>
            </div>

            <!-- No Reviews State -->
            <div v-else class="text-center py-8">
                <div class="flex flex-col items-center space-y-3">
                    <div class="h-12 w-12 bg-gray-100 rounded-full flex items-center justify-center">
                        <MessageSquare class="h-6 w-6 text-gray-400" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-gray-600 font-medium">{{ emptyStateMessage }}</p>
                        <p class="text-sm text-gray-500">{{ emptyStateSubMessage }}</p>
                    </div>
                    <Button
                        @click="openDialog"
                        class="text-white"
                    >
                        <Plus class="mr-2 h-4 w-4" />
                        Write First Review
                    </Button>
                </div>
            </div>
        </CardContent>

        <!-- Review Dialog -->
        <Dialog :open="isDialogOpen" @update:open="setDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center space-x-2">
                        <div class="h-6 w-6 bg-yellow-600 rounded-md flex items-center justify-center">
                            <Star class="h-3 w-3 text-white" />
                        </div>
                        <span>Add Your Review</span>
                    </DialogTitle>
                    <DialogDescription>
                        Share your experience and help others make informed decisions.
                    </DialogDescription>
                </DialogHeader>
                
                <div class="space-y-4 py-4">
                    <!-- Rating Selection -->
                    <div class="space-y-2">
                        <Label class="text-sm font-medium text-gray-700">Rating</Label>
                        <div class="flex flex-col items-center space-y-2 p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center space-x-1">
                                <button
                                    v-for="star in 5"
                                    :key="star"
                                    @click="newReview.rating = star"
                                    @mouseover="hoverRating = star"
                                    @mouseleave="hoverRating = 0"
                                    class="focus:outline-none transition-all duration-150 hover:scale-105"
                                    type="button"
                                >
                                    <Star
                                        class="h-6 w-6"
                                        :class="(hoverRating > 0 ? star <= hoverRating : star <= newReview.rating) ? 'text-amber-400 fill-current' : 'text-gray-300'"
                                    />
                                </button>
                            </div>
                            <p class="text-sm text-gray-600">
                                {{ getRatingText(hoverRating > 0 ? hoverRating : newReview.rating) }}
                            </p>
                        </div>
                    </div>

                    <!-- Review Message -->
                    <div class="space-y-2">
                        <Label for="review-message" class="text-sm font-medium text-gray-700">Your Review</Label>
                        <Textarea 
                            id="review-message"
                            v-model="newReview.message" 
                            :placeholder="messagePlaceholder"
                            :rows="4" 
                            class="resize-none"
                        />
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-gray-500">Minimum 10 characters</span>
                            <span 
                                class="font-medium"
                                :class="newReview.message.length > props.maxCharacters ? 'text-red-500' : 'text-gray-500'"
                            >
                                {{ newReview.message.length }}/{{ maxCharacters }}
                            </span>
                        </div>
                    </div>
                </div>

                <DialogFooter class="flex space-x-2">
                    <Button
                        @click="setDialogOpen(false)"
                        variant="outline"
                        class="flex-1"
                        :disabled="isSubmitting"
                    >
                        Cancel
                    </Button>
                    <Button 
                        @click="submitReview" 
                        :disabled="!canSubmit || isSubmitting"
                        class="flex-1"
                    >
                        <Star v-if="!isSubmitting" class="mr-2 h-4 w-4" />
                        <div v-else class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></div>
                        {{ isSubmitting ? 'Submitting...' : 'Submit Review' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </Card>
</template>

<script setup lang="ts">
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { router } from '@inertiajs/vue3';
import { MessageSquare, Plus, Star } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// Props
interface Review {
    id: number;
    rating: number;
    message: string;
    created_at: string;
    reviewer?: {
        name?: string;
        avatar_url?: string;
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
    title: 'Reviews & Feedback',
    description: 'Add your review and view previous feedback',
    messagePlaceholder: 'Write your review or feedback...',
    maxCharacters: 2000,
    emptyStateMessage: 'No reviews yet',
    emptyStateSubMessage: 'Be the first to add a review',
});

// Emits
const emit = defineEmits<{
    reviewAdded: [review: any];
    error: [error: string];
}>();

// State
const newReview = ref({
    rating: 0,
    message: '',
});
const hoverRating = ref(0);
const isSubmitting = ref(false);
const isDialogOpen = ref(false);

// Computed
const canSubmit = computed(() => {
    return newReview.value.rating > 0 && 
           newReview.value.message.trim().length >= 10 && 
           newReview.value.message.length <= props.maxCharacters;
});

const averageRating = computed(() => {
    if (!props.reviews || props.reviews.length === 0) return 0;
    const total = props.reviews.reduce((sum, review) => sum + review.rating, 0);
    return total / props.reviews.length;
});

// Methods
const openDialog = () => {
    isDialogOpen.value = true;
};

const setDialogOpen = (open: boolean) => {
    isDialogOpen.value = open;
    if (!open) {
        // Reset form when dialog closes
        newReview.value = {
            rating: 0,
            message: '',
        };
        hoverRating.value = 0;
    }
};

const submitReview = async () => {
    if (!canSubmit.value || isSubmitting.value) return;

    isSubmitting.value = true;
    
    try {
        await router.post(
            props.storeEndpoint,
            {
                rating: newReview.value.rating,
                message: newReview.value.message.trim(),
            },
            {
                onSuccess: (page) => {
                    // Reset form and close dialog
                    setDialogOpen(false);
                    
                    // Emit success event
                    emit('reviewAdded', page.props);
                    console.log('Review added successfully');
                },
                onError: (errors) => {
                    console.error('Failed to add review:', errors);
                    emit('error', 'Failed to add review. Please try again.');
                },
                onFinish: () => {
                    isSubmitting.value = false;
                }
            },
        );
    } catch (error) {
        console.error('Failed to add review:', error);
        emit('error', 'Failed to add review. Please try again.');
        isSubmitting.value = false;
    }
};

const getReviewerName = (review: Review) => {
    return review.reviewer?.name || 'Anonymous';
};

const getReviewerInitials = (review: Review) => {
    const name = getReviewerName(review);
    if (name === 'Anonymous') return 'A';
    return name.split(' ').map(word => word.charAt(0)).join('').toUpperCase().slice(0, 2);
};

const getRatingText = (rating: number) => {
    const texts = {
        0: 'Select a rating',
        1: 'Poor',
        2: 'Fair',
        3: 'Good',
        4: 'Very Good',
        5: 'Excellent'
    };
    return texts[rating as keyof typeof texts] || 'Unknown';
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<script setup lang="ts">
import { computed } from 'vue';
import { Quote } from 'lucide-vue-next';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

// Get motivational quote from page props
const quote = computed(() => page.props.quote as { message: string; author: string } | undefined);

// Scroll speed scales with the quote length (about a quarter second per character, 30–180 s).
const animationDuration = computed(() => {
    const contentLength = quote.value ? quote.value.message.length + quote.value.author.length : 0;

    return Math.round(Math.max(30, Math.min(180, contentLength * 0.25)));
});
</script>

<template>
    <footer v-if="quote" class="overflow-hidden">
        <div class="flex h-full items-center">
            <!-- Edge fade masks -->
            <div class="ticker-mask pointer-events-none absolute inset-y-0 left-0 right-0 z-10"></div>

            <!-- Scrolling track -->
            <div
                class="flex items-center gap-3 animate-scroll-infinite whitespace-nowrap"
                :style="{ '--animation-duration': `${animationDuration}s` }"
            >
                <div class="flex items-center gap-1.5 rounded border border-primary/20 bg-primary/10 px-3 py-1 ml-8">
                    <Quote class="h-3 w-3 shrink-0 text-primary" />
                    <span class="text-xs font-bold uppercase tracking-widest text-primary">Daily Inspiration</span>
                </div>
                <div class="flex items-center gap-2">
                    <Quote class="h-3 w-3 shrink-0 text-primary/60" />
                    <span class="text-xs font-medium italic text-foreground">"{{ quote.message }}" — {{ quote.author }}</span>
                </div>
                <span class="inline-block w-16"></span>
            </div>
        </div>
    </footer>
</template>

<style scoped>
@keyframes scroll-infinite {
    0%   { transform: translateX(100vw); }
    100% { transform: translateX(-100%); }
}

.animate-scroll-infinite {
    --animation-duration: 60s;
    animation: scroll-infinite var(--animation-duration) linear infinite;
}

.animate-scroll-infinite:hover {
    animation-play-state: paused;
}

/* Left + right edge fade using the sidebar background colour */
.ticker-mask {
    background: linear-gradient(
        to right,
        hsl(var(--sidebar)) 0%,
        transparent 8%,
        transparent 82%,
        hsl(var(--sidebar)) 100%
    );
}
</style>

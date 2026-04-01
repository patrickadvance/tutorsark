<template>
    <div>

        <!-- ── Idle ───────────────────────────────────────────────────────── -->
        <button
            v-if="!active"
            type="button"
            class="group relative flex aspect-video w-full flex-col items-center justify-center gap-4 overflow-hidden rounded-xl border-2 border-dashed transition-all"
            :class="permissionError
                ? 'border-destructive/40 bg-destructive/5 cursor-default'
                : 'border-border bg-slate-950/3 hover:border-primary/50 hover:bg-primary/2 dark:bg-slate-800/20 dark:hover:bg-primary/4'"
            @click="!permissionError && startCamera()"
        >
            <!-- Icon circle -->
            <div
                class="flex h-16 w-16 items-center justify-center rounded-full transition-colors"
                :class="permissionError ? 'bg-destructive/10' : 'bg-muted group-hover:bg-primary/10'"
            >
                <Camera
                    class="h-7 w-7 transition-colors"
                    :class="permissionError ? 'text-destructive' : 'text-muted-foreground group-hover:text-primary'"
                />
            </div>

            <!-- Label -->
            <div class="text-center px-4">
                <p class="text-sm font-semibold" :class="permissionError ? 'text-destructive' : 'text-foreground'">
                    {{ permissionError ? 'Camera access denied' : 'Start Camera' }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ permissionError ? permissionError : 'Click to activate the scanner' }}
                </p>
            </div>
        </button>

        <!-- ── Active camera ───────────────────────────────────────────────── -->
        <div v-else class="relative aspect-video overflow-hidden rounded-xl bg-black">
            <video
                ref="videoEl"
                autoplay
                muted
                playsinline
                class="absolute inset-0 h-full w-full object-cover"
            />
            <canvas ref="canvasEl" class="hidden" />

            <!-- Vignette + viewfinder cut-out -->
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div
                    class="h-52 w-52 rounded-2xl border-2 border-white/70"
                    style="box-shadow: 0 0 0 9999px rgba(0,0,0,0.45);"
                />
            </div>

            <!-- Corner accents -->
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div class="relative h-52 w-52">
                    <span class="absolute -top-px -left-px h-6 w-6 rounded-tl-xl border-l-[3px] border-t-[3px] border-white" />
                    <span class="absolute -top-px -right-px h-6 w-6 rounded-tr-xl border-r-[3px] border-t-[3px] border-white" />
                    <span class="absolute -bottom-px -left-px h-6 w-6 rounded-bl-xl border-b-[3px] border-l-[3px] border-white" />
                    <span class="absolute -bottom-px -right-px h-6 w-6 rounded-br-xl border-b-[3px] border-r-[3px] border-white" />
                </div>
            </div>

            <!-- Animated scan line (clipped to viewfinder box) -->
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div class="relative h-52 w-52 overflow-hidden rounded-xl">
                    <div class="scan-line absolute left-0 h-0.5 w-full bg-linear-to-r from-transparent via-indigo-400 to-transparent opacity-90" />
                </div>
            </div>

            <!-- Stop button — overlaid inside video, top-right -->
            <button
                type="button"
                class="absolute right-2 top-2 inline-flex items-center gap-1.5 rounded-full bg-black/50 px-3 py-1.5 text-xs font-medium text-white/90 backdrop-blur-sm transition-colors hover:bg-black/75"
                @click="stopCamera"
            >
                <X class="h-3 w-3" />
                Stop
            </button>

            <!-- Bottom gradient status bar -->
            <div class="pointer-events-none absolute bottom-0 left-0 right-0 bg-linear-to-t from-black/65 to-transparent px-4 pb-3 pt-10">
                <div class="flex items-center gap-2 text-xs text-white/80">
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-green-400" />
                    Scanning for QR code…
                </div>
            </div>
        </div>

    </div>
</template>

<script setup lang="ts">
import { Camera, X } from 'lucide-vue-next';
import jsQR from 'jsqr';
import { nextTick, onUnmounted, ref } from 'vue';

// ── Emits ─────────────────────────────────────────────────────────────────────

const emit = defineEmits<{
    scanned: [data: string];
}>();

// ── State ─────────────────────────────────────────────────────────────────────

const videoEl       = ref<HTMLVideoElement | null>(null);
const canvasEl      = ref<HTMLCanvasElement | null>(null);
const active        = ref(false);
const permissionError = ref('');

let stream:      MediaStream | null = null;
let rafId:       number             = 0;
let lastData:    string             = '';
let lastAt:      number             = 0;

// ── Camera start / stop ───────────────────────────────────────────────────────

const startCamera = async () => {
    permissionError.value = '';
    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
        });
    } catch (e: any) {
        permissionError.value =
            e?.name === 'NotAllowedError'
                ? 'Camera permission denied. Please allow access and try again.'
                : 'Could not access the camera.';
        return;
    }

    active.value = true;
    await nextTick();

    if (videoEl.value) {
        videoEl.value.srcObject = stream;
        await videoEl.value.play().catch(() => null);
    }

    rafId = requestAnimationFrame(tick);
};

const stopCamera = () => {
    cancelAnimationFrame(rafId);
    stream?.getTracks().forEach(t => t.stop());
    stream       = null;
    active.value = false;
    lastData     = '';
    lastAt       = 0;
};

// ── Scanning loop ─────────────────────────────────────────────────────────────

const tick = () => {
    if (!active.value || !videoEl.value || !canvasEl.value) return;

    const video  = videoEl.value;
    const canvas = canvasEl.value;

    // Video not ready yet
    if (video.readyState < 2 || video.videoWidth === 0) {
        rafId = requestAnimationFrame(tick);
        return;
    }

    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;

    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    if (!ctx) return;

    ctx.drawImage(video, 0, 0);

    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const code = jsQR(imageData.data, imageData.width, imageData.height, {
        inversionAttempts: 'dontInvert',
    });

    if (code?.data) {
        const now = Date.now();
        // 3-second cooldown per unique code to prevent duplicate firings
        if (code.data !== lastData || now - lastAt > 3000) {
            lastData = code.data;
            lastAt   = now;
            emit('scanned', code.data);
        }
    }

    rafId = requestAnimationFrame(tick);
};

// ── Cleanup ───────────────────────────────────────────────────────────────────

onUnmounted(stopCamera);
</script>

<style scoped>
@keyframes scan {
    0%, 100% { top: 0; }
    50%       { top: calc(100% - 2px); }
}
.scan-line {
    animation: scan 2.5s ease-in-out infinite;
}
</style>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Separator } from '@/components/ui/separator';
import { Calculator, Minus, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const calcPlan = ref<'scholar' | 'prestige'>('scholar');
const calcClasses = ref(10);
const calcYear1 = ref(true);

function clampClasses(val: number) {
    calcClasses.value = Math.max(1, Math.min(200, val));
}

const perClassRate = computed(() => {
    const n = calcClasses.value;
    if (calcPlan.value === 'scholar') {
        if (n <= 15) return 60_000;
        if (n <= 25) return 54_000;
        return 51_000;
    } else {
        if (n <= 15) return 90_000;
        if (n <= 25) return 81_000;
        return 76_500;
    }
});

const discountLabel = computed(() => {
    const n = calcClasses.value;
    if (n <= 15) return null;
    if (n <= 25) return '10% volume discount applied';
    return '15% volume discount applied';
});

const sessionFee = computed(() => (calcPlan.value === 'scholar' ? 100_000 : 150_000));
const onboardingFee = computed(() => (calcPlan.value === 'scholar' ? 150_000 : 200_000));
const classTotal = computed(() => perClassRate.value * calcClasses.value);
const grandTotal = computed(
    () => sessionFee.value + classTotal.value + (calcYear1.value ? onboardingFee.value : 0),
);
const renewalTotal = computed(() => sessionFee.value + classTotal.value);

function fmt(n: number) {
    return '₦' + n.toLocaleString('en-NG');
}
</script>

<template>
    <Dialog>
        <DialogTrigger as-child>
            <Button size="lg" class="gap-2 bg-emerald-600 px-8 text-base text-white hover:bg-emerald-700">
                <Calculator class="h-5 w-5" />
                Calculate Your Cost
            </Button>
        </DialogTrigger>

        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2 text-xl">
                    <Calculator class="h-5 w-5 text-emerald-600" />
                    Pricing Calculator
                </DialogTitle>
            </DialogHeader>

            <div class="space-y-6 py-2">
                <!-- Plan Toggle -->
                <div>
                    <p class="mb-2 text-sm font-semibold text-muted-foreground">Select Plan</p>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            :class="[
                                'rounded-xl border-2 p-3 text-sm font-semibold transition-all',
                                calcPlan === 'scholar'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300'
                                    : 'border-neutral-200 text-muted-foreground hover:border-neutral-300 dark:border-neutral-700',
                            ]"
                            @click="calcPlan = 'scholar'"
                        >
                            Scholar
                            <div class="mt-0.5 text-xs font-normal opacity-70">Core Operations</div>
                        </button>
                        <button
                            :class="[
                                'rounded-xl border-2 p-3 text-sm font-semibold transition-all',
                                calcPlan === 'prestige'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300'
                                    : 'border-neutral-200 text-muted-foreground hover:border-neutral-300 dark:border-neutral-700',
                            ]"
                            @click="calcPlan = 'prestige'"
                        >
                            Prestige
                            <div class="mt-0.5 text-xs font-normal opacity-70">Full Suite</div>
                        </button>
                    </div>
                </div>

                <!-- Class Arms Input -->
                <div>
                    <p class="mb-2 text-sm font-semibold text-muted-foreground">Number of Class Arms</p>
                    <div class="flex items-center gap-3">
                        <button
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-neutral-200 text-neutral-600 transition hover:bg-neutral-100 disabled:opacity-40 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                            :disabled="calcClasses <= 1"
                            @click="clampClasses(calcClasses - 1)"
                        >
                            <Minus class="h-4 w-4" />
                        </button>
                        <input
                            type="number"
                            min="1"
                            max="200"
                            :value="calcClasses"
                            class="h-10 w-full rounded-lg border border-neutral-200 bg-background text-center text-lg font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500 dark:border-neutral-700"
                            @input="clampClasses(+($event.target as HTMLInputElement).value)"
                        />
                        <button
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-neutral-200 text-neutral-600 transition hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                            @click="clampClasses(calcClasses + 1)"
                        >
                            <Plus class="h-4 w-4" />
                        </button>
                    </div>
                    <p v-if="discountLabel" class="mt-2 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                        ✓ {{ discountLabel }}
                    </p>
                </div>

                <!-- Year 1 Toggle -->
                <div class="flex items-center justify-between rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                    <div>
                        <p class="text-sm font-semibold">Include Onboarding Fee</p>
                        <p class="text-xs text-muted-foreground">One-time charge for Year 1 only</p>
                    </div>
                    <button
                        :class="[
                            'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors focus:outline-none',
                            calcYear1 ? 'bg-emerald-600' : 'bg-neutral-200 dark:bg-neutral-700',
                        ]"
                        role="switch"
                        :aria-checked="calcYear1"
                        @click="calcYear1 = !calcYear1"
                    >
                        <span
                            :class="[
                                'pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow transition-transform',
                                calcYear1 ? 'translate-x-5' : 'translate-x-0',
                            ]"
                        />
                    </button>
                </div>

                <!-- Breakdown -->
                <Separator />
                <div class="space-y-3 rounded-xl bg-neutral-50 p-5 dark:bg-neutral-900/60">
                    <p class="text-xs font-bold uppercase tracking-widest text-neutral-400">Cost Breakdown</p>
                    <div v-if="calcYear1" class="flex justify-between text-sm">
                        <span class="text-muted-foreground">Onboarding Fee (Year 1)</span>
                        <span class="font-medium">{{ fmt(onboardingFee) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-muted-foreground">Session Setup Fee</span>
                        <span class="font-medium">{{ fmt(sessionFee) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-muted-foreground">
                            {{ calcClasses }} class{{ calcClasses === 1 ? '' : 'es' }} × {{ fmt(perClassRate) }}
                        </span>
                        <span class="font-medium">{{ fmt(classTotal) }}</span>
                    </div>
                    <Separator />
                    <div class="flex justify-between text-base font-bold">
                        <span>Total{{ calcYear1 ? ' (Year 1)' : '' }}</span>
                        <span class="text-emerald-600 dark:text-emerald-400">{{ fmt(grandTotal) }}</span>
                    </div>
                    <div v-if="calcYear1" class="flex justify-between text-xs text-muted-foreground">
                        <span>Subsequent sessions (no onboarding)</span>
                        <span>{{ fmt(renewalTotal) }}</span>
                    </div>
                </div>

                <a href="/contact" class="block">
                    <Button class="w-full bg-emerald-600 text-white hover:bg-emerald-700" size="lg">
                        Get Started — Contact Us
                    </Button>
                </a>
            </div>
        </DialogContent>
    </Dialog>
</template>

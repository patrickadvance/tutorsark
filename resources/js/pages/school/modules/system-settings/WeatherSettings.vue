<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    Cloud, Droplets, MapPin, Search,
    Settings2, Thermometer, Wind, CheckCircle2, X, AlertTriangle,
} from 'lucide-vue-next';

import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type BreadcrumbItem } from '@/types';
import { update as weatherUpdate } from '@/routes/school/system-settings/weather';

// ─── Types ───────────────────────────────────────────────────────────────────

interface CityWeatherReport {
    id: number;
    uuid: string;
    name: string;
    country_code: string;
    temperature?: string;
    feels_like?: string;
    description?: string;
    icon?: string;
    main?: string;
    humidity?: number;
    wind_speed?: number;
    zone?: string;
    last_updated?: string;
}

interface Props {
    availableCities: CityWeatherReport[];
    selectedCities: number[];
}

// ─── Setup ───────────────────────────────────────────────────────────────────

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'System Settings', href: '/system-settings' },
    { title: 'Weather', href: '/system-settings/weather' },
];

const page = usePage();
const flash = computed(() => (page.props.flash as any));

const form = useForm({ selected_cities: [...props.selectedCities] });
const selectedIds = ref<number[]>([...props.selectedCities]);

const searchQuery = ref('');
const activeZone = ref('All');

// ─── Zone Config ─────────────────────────────────────────────────────────────

const ZONES = ['All', 'South-West', 'South-South', 'South-East', 'North-Central', 'North-West', 'North-East'];

// ─── Computed ─────────────────────────────────────────────────────────────────

const zoneCounts = computed(() => {
    const counts: Record<string, number> = { All: props.availableCities.length };
    for (const z of ZONES.slice(1)) {
        counts[z] = props.availableCities.filter(c => c.zone === z).length;
    }
    return counts;
});

const filteredCities = computed(() => {
    let list = props.availableCities;
    if (activeZone.value !== 'All') list = list.filter(c => c.zone === activeZone.value);
    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(c =>
            c.name.toLowerCase().includes(q) ||
            c.country_code.toLowerCase().includes(q) ||
            (c.description ?? '').toLowerCase().includes(q),
        );
    }
    return list;
});

const MAX_CITIES = 12;

const selectedCount = computed(() => selectedIds.value.length);
const atLimit = computed(() => selectedIds.value.length >= MAX_CITIES);
const isDirty = computed(
    () => JSON.stringify([...selectedIds.value].sort()) !== JSON.stringify([...props.selectedCities].sort()),
);

// Total cities in the current scope (zone or all) — used as the denominator in the results line
const filteredTotal = computed(() =>
    activeZone.value === 'All' ? props.availableCities.length : (zoneCounts.value[activeZone.value] ?? 0),
);

const filteredSelectedCount = computed(() =>
    filteredCities.value.filter(c => selectedIds.value.includes(c.id)).length,
);
const allFilteredSelected = computed(
    () => atLimit.value || (filteredCities.value.length > 0 && filteredSelectedCount.value === filteredCities.value.length),
);
const noneFilteredSelected = computed(() => filteredSelectedCount.value === 0);

// ─── Actions ─────────────────────────────────────────────────────────────────

const toggleCity = (id: number) => {
    const idx = selectedIds.value.indexOf(id);
    if (idx > -1) {
        selectedIds.value.splice(idx, 1);
    } else {
        if (selectedIds.value.length >= MAX_CITIES) return;
        selectedIds.value.push(id);
    }
    form.selected_cities = [...selectedIds.value];
};

const isSelected = (id: number) => selectedIds.value.includes(id);

const selectFiltered = () => {
    filteredCities.value.forEach(c => {
        if (!selectedIds.value.includes(c.id) && selectedIds.value.length < MAX_CITIES) {
            selectedIds.value.push(c.id);
        }
    });
    form.selected_cities = [...selectedIds.value];
};

const clearFiltered = () => {
    const filtered = new Set(filteredCities.value.map(c => c.id));
    selectedIds.value = selectedIds.value.filter(id => !filtered.has(id));
    form.selected_cities = [...selectedIds.value];
};

const submit = () => {
    form.patch(weatherUpdate().url, {
        preserveScroll: true,
        onSuccess: () => { selectedIds.value = [...form.selected_cities]; },
    });
};

// ─── Helpers ─────────────────────────────────────────────────────────────────

const iconUrl = (code?: string) =>
    code ? `https://openweathermap.org/img/wn/${code}@2x.png` : null;
</script>

<template>
    <Head title="Weather Settings" />

    <SchoolLayout container :breadcrumbs="breadcrumbItems" title="Weather Settings">
        <div class="space-y-5 pb-8">

            <!-- ── Page Header ──────────────────────────────────────── -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Weather Configuration</h1>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Select cities whose live weather data will appear on your school dashboard.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <div
                        class="rounded-lg border px-4 py-2 text-center transition-colors"
                        :class="atLimit ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/30' : 'bg-card'"
                    >
                        <p class="text-lg font-bold tabular-nums" :class="atLimit ? 'text-amber-600 dark:text-amber-400' : ''">
                            {{ selectedCount }} / {{ MAX_CITIES }}
                        </p>
                        <p class="text-[11px] text-muted-foreground">Selected</p>
                    </div>
                    <div class="rounded-lg border bg-card px-4 py-2 text-center">
                        <p class="text-lg font-bold tabular-nums">{{ availableCities.length }}</p>
                        <p class="text-[11px] text-muted-foreground">Available</p>
                    </div>
                </div>
            </div>

            <!-- ── Flash Messages ───────────────────────────────────── -->
            <Transition name="fade">
                <div
                    v-if="flash?.message"
                    class="flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                >
                    <CheckCircle2 class="h-4 w-4 shrink-0" />
                    <span class="text-sm font-medium">{{ flash.message }}</span>
                </div>
            </Transition>

            <Transition name="fade">
                <div
                    v-if="flash?.error"
                    class="flex items-center gap-3 rounded-lg border border-destructive/30 bg-destructive/5 px-4 py-3 text-destructive"
                >
                    <X class="h-4 w-4 shrink-0" />
                    <span class="text-sm font-medium">{{ flash.error }}</span>
                </div>
            </Transition>

            <!-- ── Filter Bar ───────────────────────────────────────── -->
            <div class="rounded-xl border bg-card p-4 shadow-sm space-y-3">

                <!-- Zone Pills -->
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="zone in ZONES"
                        :key="zone"
                        type="button"
                        @click="activeZone = zone"
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition-all duration-150"
                        :class="activeZone === zone
                            ? 'bg-emerald-600 text-white shadow-sm'
                            : 'bg-muted text-muted-foreground hover:bg-muted/70'"
                    >
                        {{ zone }}
                        <span
                            class="rounded-full px-1.5 py-px text-[10px] font-bold leading-none"
                            :class="activeZone === zone ? 'bg-white/20' : 'bg-background/80'"
                        >{{ zoneCounts[zone] }}</span>
                    </button>
                </div>

                <!-- Search + bulk actions -->
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <div class="relative min-w-0 flex-1">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            v-model="searchQuery"
                            placeholder="Search cities, weather conditions…"
                            class="border-0 bg-muted/50 pl-9 text-sm focus-visible:ring-1"
                        />
                    </div>
                    
                </div>
            </div>

            <!-- ── Limit Banner ──────────────────────────────────────── -->
            <Transition name="fade">
                <div
                    v-if="atLimit"
                    class="flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                >
                    <AlertTriangle class="h-4 w-4 shrink-0" />
                    <span class="text-sm font-medium">Maximum of {{ MAX_CITIES }} cities reached. Deselect a city to add another.</span>
                </div>
            </Transition>

            <!-- ── City Grid ────────────────────────────────────────── -->
            <form @submit.prevent="submit">

                <div class="flex items-center justify-between mb-3">
                    <!-- Results count line -->
                    <div class="flex items-center gap-2">
                        <p class="text-xs text-muted-foreground">
                            Showing
                            <strong class="text-foreground">{{ filteredCities.length }}</strong>
                            of
                            <strong class="text-foreground">{{ filteredTotal }}</strong>
                            cities<template v-if="activeZone !== 'All'"> in <strong class="text-foreground">{{ activeZone }}</strong></template>
                        </p>
                        <span
                            v-if="filteredSelectedCount > 0"
                            class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300"
                        >
                            {{ filteredSelectedCount }} selected
                        </span>
                    </div>

                    <div class="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-8 text-xs"
                            :disabled="allFilteredSelected"
                            @click="selectFiltered"
                        >
                            Select all {{ activeZone !== 'All' ? activeZone : '' }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-8 text-xs text-destructive hover:text-destructive"
                            :disabled="noneFilteredSelected"
                            @click="clearFiltered"
                        >
                            Deselect all
                        </Button>
                    </div>
                </div>
                

                <div v-if="filteredCities.length > 0" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <button
                        v-for="city in filteredCities"
                        :key="city.id"
                        type="button"
                        :disabled="atLimit && !isSelected(city.id)"
                        @click="toggleCity(city.id)"
                        class="group relative flex flex-col rounded-xl border p-4 text-left transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        :class="[
                            isSelected(city.id)
                                ? 'border-emerald-500/40 bg-emerald-50/50 shadow-sm ring-1 ring-emerald-500/20 dark:bg-emerald-950/20'
                                : 'border-border bg-card hover:border-border/80 hover:shadow-sm',
                            atLimit && !isSelected(city.id) ? 'opacity-40 cursor-not-allowed' : '',
                        ]"
                    >
                        <!-- Selection indicator -->
                        <div
                            class="absolute right-3 top-3 flex h-5 w-5 items-center justify-center rounded-full border-2 transition-all duration-150"
                            :class="isSelected(city.id)
                                ? 'border-emerald-600 bg-emerald-600'
                                : 'border-muted-foreground/25 group-hover:border-muted-foreground/50'"
                        >
                            <svg v-if="isSelected(city.id)" class="h-3 w-3 text-white" viewBox="0 0 12 12" fill="none">
                                <path d="M2 6l3 3 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>

                        <!-- Content -->
                        <div class="flex flex-col gap-2.5 pr-6">
                            <!-- Icon + City name -->
                            <div class="flex items-center gap-2">
                                <img
                                    v-if="iconUrl(city.icon)"
                                    :src="iconUrl(city.icon)!"
                                    :alt="city.description ?? 'weather'"
                                    class="h-12 w-12 -m-1"
                                />
                                <Cloud v-else class="h-9 w-9 p-1 text-muted-foreground/30" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold leading-tight">{{ city.name }}</p>
                                    <p class="text-xs text-muted-foreground">{{ city.country_code }}</p>
                                </div>
                            </div>

                            <!-- Temperature row -->
                            <div class="flex items-baseline justify-between">
                                <span v-if="city.temperature" class="text-xl font-bold tabular-nums tracking-tight">
                                    {{ city.temperature }}
                                </span>
                                <span v-else class="text-xs italic text-muted-foreground">No data yet</span>
                                <span v-if="city.description" class="text-xs capitalize text-muted-foreground">
                                    {{ city.description }}
                                </span>
                            </div>

                            <!-- Humidity + Wind row -->
                            <div v-if="city.humidity != null || city.wind_speed != null" class="flex items-center gap-3 text-xs text-muted-foreground">
                                <span v-if="city.humidity != null" class="flex items-center gap-1">
                                    <Droplets class="h-3 w-3" /> {{ city.humidity }}%
                                </span>
                                <span v-if="city.wind_speed != null" class="flex items-center gap-1">
                                    <Wind class="h-3 w-3" /> {{ city.wind_speed }} m/s
                                </span>
                                <span v-if="city.feels_like" class="ml-auto text-[10px]">
                                    Feels {{ city.feels_like }}
                                </span>
                            </div>

                            <!-- Zone badge -->
                            <div>
                                <span class="inline-flex items-center rounded-full border bg-muted/50 px-2 py-0.5 text-[10px] font-medium text-muted-foreground">
                                    {{ city.zone ?? 'Other' }}
                                </span>
                            </div>
                        </div>
                    </button>
                </div>

                <!-- Empty state -->
                <div v-else class="flex flex-col items-center justify-center rounded-xl border border-dashed py-16 text-center">
                    <Cloud class="mb-3 h-12 w-12 text-muted-foreground/25" />
                    <p class="font-medium text-muted-foreground">No cities found</p>
                    <p class="mt-1 text-sm text-muted-foreground/60">
                        Try adjusting your search or switching zone
                    </p>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="mt-3 text-xs"
                        @click="searchQuery = ''; activeZone = 'All';"
                    >
                        Clear filters
                    </Button>
                </div>

                <!-- ── Sticky Save Bar ──────────────────────────────── -->
                <Transition name="slide-up">
                    <div v-if="isDirty" class="sticky bottom-4 mt-6">
                        <div class="mx-auto flex max-w-2xl items-center justify-between gap-4 rounded-xl border bg-card/95 px-5 py-3.5 shadow-lg backdrop-blur-md">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/40">
                                    <MapPin class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold leading-tight">
                                        {{ selectedCount }} / {{ MAX_CITIES }} {{ selectedCount === 1 ? 'city' : 'cities' }} selected
                                    </p>
                                    <p class="truncate text-xs text-muted-foreground">
                                        {{ isDirty ? 'You have unsaved changes' : 'Weather data refreshes every 30 min' }}
                                    </p>
                                </div>
                            </div>

                            <Button type="submit" :disabled="form.processing" class="shrink-0">
                                <Settings2 v-if="!form.processing" class="mr-2 h-4 w-4" />
                                <span v-else class="inline-block h-4 w-4 mr-2 animate-spin rounded-full border-2 border-current border-t-transparent"></span>
                                {{ form.processing ? 'Saving…' : 'Save Settings' }}
                            </Button>
                        </div>
                    </div>
                </Transition>

            </form>

            <!-- ── Info Cards ────────────────────────────────────────── -->
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border bg-card p-4">
                    <div class="mb-2 flex items-center gap-2 text-muted-foreground">
                        <Cloud class="h-4 w-4" />
                        <span class="text-xs font-semibold uppercase tracking-wider">Auto-Updates</span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Background jobs refresh weather data every 30 minutes via OpenWeatherMap.
                    </p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="mb-2 flex items-center gap-2 text-muted-foreground">
                        <Thermometer class="h-4 w-4" />
                        <span class="text-xs font-semibold uppercase tracking-wider">Metric Units</span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        All temperatures are in Celsius (°C). Wind speed in m/s, pressure in hPa.
                    </p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="mb-2 flex items-center gap-2 text-muted-foreground">
                        <MapPin class="h-4 w-4" />
                        <span class="text-xs font-semibold uppercase tracking-wider">108 Cities</span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Choose up to <strong>12 cities</strong> from 108 major Nigerian cities across all 6 geopolitical zones.
                    </p>
                </div>
            </div>

        </div>
    </SchoolLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.slide-up-enter-active,
.slide-up-leave-active {
    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.25s ease;
}
.slide-up-enter-from,
.slide-up-leave-to {
    transform: translateY(16px);
    opacity: 0;
}
</style>

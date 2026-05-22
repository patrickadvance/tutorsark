<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue';
import axios from 'axios';
import { current as weatherApiCurrent } from '@/routes/school/api/system-settings/weather';
import { Cloud, CloudRain, Sun, RefreshCw, Quote, Droplets, Wind, Thermometer, MapPin, Eye, Gauge, CloudCog } from 'lucide-vue-next';
import { usePage } from '@inertiajs/vue3';
import {
    Dialog, DialogScrollContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/components/ui/dialog';
import WeatherStat from '@/components/WeatherStat.vue';

interface CityWeatherReport {
    id: number;
    uuid: string;
    name: string;
    country_code: string;
    zone?: string;
    temperature?: string;
    feels_like?: string;
    temp_min?: string;
    temp_max?: string;
    description?: string;
    icon?: string;
    main?: string;
    humidity?: number;
    pressure?: number;
    wind_speed?: number;
    wind_deg?: number;
    visibility?: number;
    clouds?: number;
    last_updated?: string;
}

const page = usePage();
const weatherData = ref<CityWeatherReport[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);
const refreshInterval = ref<number | null>(null);

// City detail dialog
const selectedCity = ref<CityWeatherReport | null>(null);
const dialogOpen = ref(false);

const openCity = (city: CityWeatherReport) => {
    selectedCity.value = city;
    dialogOpen.value = true;
};

// Get motivational quote from page props
const quote = computed(() => page.props.quote as { message: string; author: string });

// Smart animation duration based on content length
const animationDuration = computed(() => {
    let contentLength = 0;
    
    // Calculate quote length
    if (quote.value) {
        contentLength += quote.value.message.length + quote.value.author.length;
    }
    
    // Calculate weather data length
    weatherData.value.forEach(city => {
        contentLength += city.name.length;
        contentLength += city.country_code?.length || 0;
        contentLength += city.temperature?.length || 0;
        contentLength += city.description?.length || 0;
    });
    
    // Base duration: 30s for short content, up to 120s for very long content
    // Approximately 0.5 seconds per character for optimal reading speed
    const baseDuration = 30;
    const maxDuration = 180;
    const calculatedDuration = Math.max(baseDuration, Math.min(maxDuration, contentLength * 0.25));
    
    return Math.round(calculatedDuration);
});

// Helper function to get OpenWeatherMap icon URL
const getWeatherIconUrl = (iconCode: string | undefined) => {
    if (!iconCode) return null;
    return `https://openweathermap.org/img/wn/${iconCode}@2x.png`;
};

// Helper function to get fallback Lucide icon (as backup)
const getFallbackIcon = (iconCode: string) => {
    const iconMap: Record<string, any> = {
        '01d': Sun, '01n': Sun, // clear sky
        '02d': Cloud, '02n': Cloud, // few clouds
        '03d': Cloud, '03n': Cloud, // scattered clouds
        '04d': Cloud, '04n': Cloud, // broken clouds
        '09d': CloudRain, '09n': CloudRain, // shower rain
        '10d': CloudRain, '10n': CloudRain, // rain
        '11d': CloudRain, '11n': CloudRain, // thunderstorm
        '13d': Cloud, '13n': Cloud, // snow
        '50d': Cloud, '50n': Cloud, // mist
    };
    
    return iconMap[iconCode] || Cloud;
};

// Handle image error
const handleImageError = (event: Event) => {
    const target = event.target as HTMLImageElement;
    const fallback = target.nextElementSibling as HTMLElement;
    if (target && fallback) {
        target.style.display = 'none';
        fallback.classList.remove('hidden');
    }
};

// Wind degree → compass label
const windDirection = (deg?: number): string => {
    if (deg == null) return '—';
    const dirs = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
    return dirs[Math.round(deg / 45) % 8];
};

// Fetch weather data
const fetchWeatherData = async () => {
    if (loading.value) return; // Prevent multiple simultaneous requests
    
    loading.value = true;
    error.value = null;
    
    try {
        const { data } = await axios.get(weatherApiCurrent().url);
        weatherData.value = data.cities || [];
    } catch (err) {
        error.value = axios.isAxiosError(err)
            ? (err.response?.data?.message ?? err.message)
            : 'Failed to load weather data';
        console.error('Weather fetch error:', err);
    } finally {
        loading.value = false;
    }
};

// Setup auto-refresh
const startAutoRefresh = () => {
    // Refresh every 5 minutes (300,000 ms)
    refreshInterval.value = setInterval(fetchWeatherData, 300000);
};

const stopAutoRefresh = () => {
    if (refreshInterval.value) {
        clearInterval(refreshInterval.value);
        refreshInterval.value = null;
    }
};

const stats = computed(() => {
  if (!selectedCity.value) return []

  const c = selectedCity.value

  return [
    {
      icon: Droplets,
      label: 'Humidity',
      value: c.humidity != null ? `${c.humidity}%` : '—',
    },
    {
      icon: Wind,
      label: 'Wind',
      value: c.wind_speed != null ? `${c.wind_speed} m/s` : '—',
      sub:
        c.wind_deg != null
          ? `${windDirection(c.wind_deg)} · ${c.wind_deg}°`
          : undefined,
    },
    {
      icon: Thermometer,
      label: 'Feels Like',
      value: c.feels_like ?? '—',
    },
    {
      icon: Gauge,
      label: 'Pressure',
      value: c.pressure != null ? `${c.pressure} hPa` : '—',
    },
    {
      icon: Eye,
      label: 'Visibility',
      value: c.visibility != null ? `${c.visibility} km` : '—',
    },
    {
      icon: CloudCog,
      label: 'Cloud Cover',
      value: c.clouds != null ? `${c.clouds}%` : '—',
    },
  ]
})

// Lifecycle
onMounted(() => {
    fetchWeatherData();
    startAutoRefresh();
});

onUnmounted(() => {
    stopAutoRefresh();
});
</script>

<template>
    <footer v-if="quote || weatherData.length > 0" class="overflow-hidden">

        <!-- ── Ticker: weather + quote ──────────────────────────────── -->
        <div v-if="weatherData.length > 0" class="flex h-full items-center">

            <!-- Edge fade masks -->
            <div class="ticker-mask pointer-events-none absolute inset-y-0 left-0 right-0 z-10"></div>

            <!-- Scrolling track -->
            <div
                class="flex items-center gap-6 animate-scroll-infinite whitespace-nowrap"
                :style="{ '--animation-duration': `${animationDuration}s` }"
            >
                <!-- Daily Inspiration label -->
                <div class="flex items-center gap-1.5 rounded border border-primary/20 bg-primary/10 px-3 py-1 ml-8">
                    <Quote class="h-3 w-3 shrink-0 text-primary" />
                    <span class="text-xs font-bold uppercase tracking-widest text-primary">Daily Inspiration</span>
                </div>

                <!-- Quote -->
                <div v-if="quote" class="flex items-center gap-2">
                    <Quote class="h-3 w-3 shrink-0 text-primary/60" />
                    <span class="text-xs font-medium italic text-foreground">"{{ quote.message }}" — {{ quote.author }}</span>
                </div>

                <!-- Divider -->
                <span class="select-none text-border">·</span>

                <!-- Weather Updates label -->
                <div class="flex items-center gap-1.5 rounded border border-primary/20 bg-primary/10 px-3 py-1">
                    <Cloud class="h-3 w-3 shrink-0 text-primary" />
                    <span class="text-xs font-bold uppercase tracking-widest text-primary">Weather</span>
                </div>

                <!-- Weather Items -->
                <template v-for="(city, index) in weatherData" :key="city.id">
                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-md px-1.5 py-0.5 transition-colors hover:bg-primary/10 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        @click="openCity(city)"
                    >
                        <!-- Icon -->
                        <img
                            v-if="getWeatherIconUrl(city.icon)"
                            :src="getWeatherIconUrl(city.icon)!"
                            :alt="city.description || 'weather'"
                            class="h-6 w-6 shrink-0"
                            @error="handleImageError"
                        />
                        <component
                            v-else
                            :is="getFallbackIcon(city.icon || '')"
                            class="h-4 w-4 shrink-0 text-muted-foreground"
                        />

                        <!-- Name + code -->
                        <span class="text-xs font-semibold text-foreground">{{ city.name }}</span>
                        <span class="text-xs font-medium uppercase tracking-wider text-muted-foreground">{{ city.country_code }}</span>

                        <!-- Temp pill -->
                        <span class="rounded-full bg-primary px-2 py-0.5 text-xs font-bold text-primary-foreground">
                            {{ city.temperature ?? 'N/A' }}
                        </span>

                        <!-- Description -->
                        <span v-if="city.description" class="text-xs capitalize text-muted-foreground">
                            {{ city.description }}
                        </span>
                    </button>

                    <!-- Dot separator between cities -->
                    <span v-if="index < weatherData.length - 1" class="select-none text-border">·</span>
                </template>

                <!-- Trailing gap so end of track isn't clipped -->
                <span class="inline-block w-16"></span>
            </div>

            <!-- Right-side refresh control (outside the scrolling track) -->
            <div class="absolute right-0 top-0 flex h-full items-center gap-1.5 border-l bg-sidebar pl-3 pr-3">
                <button
                    type="button"
                    :disabled="loading"
                    class="flex h-6 w-6 items-center justify-center rounded text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:cursor-not-allowed disabled:opacity-50"
                    :title="loading ? 'Refreshing…' : 'Refresh weather'"
                    @click="fetchWeatherData"
                >
                    <RefreshCw :class="['h-3 w-3', loading && 'animate-spin text-primary']" />
                </button>
            </div>
        </div>

        <!-- ── Loading state ────────────────────────────────────────── -->
        <div v-else-if="loading" class="flex h-full items-center justify-center gap-3">
            <div class="flex gap-1">
                <span class="h-1.5 w-1.5 rounded-full bg-primary/60 animate-bounce [animation-delay:-0.2s]"></span>
                <span class="h-1.5 w-1.5 rounded-full bg-primary/80 animate-bounce [animation-delay:-0.1s]"></span>
                <span class="h-1.5 w-1.5 rounded-full bg-primary animate-bounce"></span>
            </div>
            <span class="text-xs text-muted-foreground">Loading weather…</span>
        </div>

        <!-- ── Error state ──────────────────────────────────────────── -->
        <div v-else-if="error" class="flex h-full items-center justify-center">
            <div class="flex items-center gap-2 rounded-full border border-destructive/20 bg-destructive/10 px-3 py-1 text-xs text-destructive">
                <Cloud class="h-3.5 w-3.5" />
                <span>Weather temporarily unavailable</span>
            </div>
        </div>

        <!-- ── Quote-only state (no weather data) ──────────────────── -->
        <div v-else class="flex h-full items-center">
            <div class="ticker-mask pointer-events-none absolute inset-y-0 left-0 right-0 z-10"></div>
            <div
                class="flex items-center gap-3 animate-scroll-infinite whitespace-nowrap"
                :style="{ '--animation-duration': `${animationDuration}s` }"
            >
                <div class="flex items-center gap-1.5 rounded border border-primary/20 bg-primary/10 px-3 py-1 ml-8">
                    <Quote class="h-3 w-3 shrink-0 text-primary" />
                    <span class="text-xs font-bold uppercase tracking-widest text-primary">Daily Inspiration</span>
                </div>
                <div v-if="quote" class="flex items-center gap-2">
                    <Quote class="h-3 w-3 shrink-0 text-primary/60" />
                    <span class="text-xs font-medium italic text-foreground">"{{ quote.message }}" — {{ quote.author }}</span>
                </div>
                <span class="inline-block w-16"></span>
            </div>
        </div>
    </footer>

    <!-- ── City Detail Dialog ──────────────────────────────────── -->
    <Dialog v-model:open="dialogOpen">
        <DialogScrollContent class="max-w-sm lg:max-w-md rounded-lg gap-0 p-0 overflow-hidden">
            <DialogHeader class="bg-primary/10 p-4">
                <DialogTitle class="text-sm font-semibold text-primary">Weather Details</DialogTitle>
            </DialogHeader>
            <template v-if="selectedCity">

                <!-- Hero band -->
                <div class="relative flex items-start gap-4 border-b bg-muted/30 px-6 py-5">
                    <!-- Big weather icon -->
                    <div class="mt-0.5 shrink-0">
                        <img
                            v-if="getWeatherIconUrl(selectedCity.icon)"
                            :src="getWeatherIconUrl(selectedCity.icon)!"
                            :alt="selectedCity.description ?? 'weather'"
                            class="h-16 w-16"
                        />
                        <component
                            v-else
                            :is="getFallbackIcon(selectedCity.icon || '')"
                            class="h-12 w-12 text-muted-foreground"
                        />
                    </div>

                    <!-- City info -->
                    <div class="min-w-0 flex-1">
                        <div class="font-bold space-y-0 text-lg leading-tight">
                          {{ selectedCity.name }}
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                <MapPin class="h-3 w-3" />
                                {{ selectedCity.country_code }}
                                <template v-if="selectedCity.zone"> · {{ selectedCity.zone }}</template>
                            </span>
                        </div>
                        <p v-if="selectedCity.description" class="mt-1.5 text-sm capitalize font-medium text-foreground">
                            {{ selectedCity.main }}
                            <span class="font-normal text-muted-foreground"> — {{ selectedCity.description }}</span>
                        </p>
                    </div>

                    <!-- Temperature block -->
                    <div class="shrink-0 text-right">
                        <p class="text-4xl font-bold tabular-nums leading-none tracking-tight">{{ selectedCity.temperature ?? '—' }}</p>
                        <p v-if="selectedCity.feels_like" class="mt-1 text-xs text-muted-foreground">Feels like {{ selectedCity.feels_like }}</p>
                        <!-- Min / Max row -->
                        <div v-if="selectedCity.temp_min || selectedCity.temp_max" class="mt-1.5 flex items-center justify-end gap-2 text-[11px]">
                            <span v-if="selectedCity.temp_min" class="text-muted-foreground">
                                ↓ {{ selectedCity.temp_min }}
                            </span>
                            <span v-if="selectedCity.temp_max" class="text-muted-foreground">
                                ↑ {{ selectedCity.temp_max }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-3 gap-px bg-border">
                    <WeatherStat
                        v-for="(stat, index) in stats"
                        :key="index"
                        :icon="stat.icon"
                        :label="stat.label"
                        :value="stat.value"
                        :sub="stat.sub"
                    />
                </div>
            </template>
            <!-- Footer -->
            <DialogFooter>
                <div class="flex w-full items-center justify-between border-t bg-muted/20 px-5 py-2">
                    <span class="text-[11px] text-muted-foreground">
                        Data via OpenWeatherMap
                    </span>
                    <span v-if="selectedCity.last_updated" class="text-[11px] text-muted-foreground">
                        Updated {{ selectedCity.last_updated }}
                    </span>
                </div>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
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
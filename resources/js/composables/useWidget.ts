import axios from '@/lib/axios';
import { onMounted, ref } from 'vue';

/**
 * Per-widget data fetching composable.
 * Each widget owns its own loading/error/data lifecycle.
 *
 * Usage:
 *   const { data, loading, error, refresh } = useWidget<SchoolStats>(
 *     () => index.url()
 *   );
 */
export const useWidget = <T>(urlFactory: () => string) => {
    const data    = ref<T | null>(null);
    const loading = ref(true);
    const error   = ref<string | null>(null);

    const fetch = async () => {
        loading.value = true;
        error.value   = null;

        try {
            const response = await axios.get<T>(urlFactory());
            data.value = response.data;
        } catch (e: any) {
            error.value = e?.response?.data?.message ?? 'Failed to load widget data.';
        } finally {
            loading.value = false;
        }
    };

    onMounted(fetch);

    return { data, loading, error, refresh: fetch };
};

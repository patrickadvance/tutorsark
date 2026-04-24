import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { AppPageProps, WidgetFilterSession, WidgetFilterTerm } from '@/types';

/**
 * Read-only access to session/term data from Inertia shared props.
 *
 * This composable holds NO mutable state. It is used by WidgetGrid to
 * initialise the provide/inject filter context. All reactive filter state
 * lives in WidgetGrid (via WIDGET_FILTER_KEY) and in each widget's local refs
 * (via useLocalWidgetFilter). There are no module-level singletons.
 */
export const useWidgetFilters = () => {
    const page = usePage<AppPageProps>();

    const sessions = computed<WidgetFilterSession[]>(
        () => page.props.widgetFilters?.sessions ?? [],
    );

    const defaultSessionId = computed(
        () => page.props.widgetFilters?.defaultSessionId ?? null,
    );

    const defaultTermId = computed(
        () => page.props.widgetFilters?.defaultTermId ?? null,
    );

    /** Returns the terms belonging to a given session id. */
    const getTermsForSession = (sessionId: number | null): WidgetFilterTerm[] =>
        sessions.value.find(s => s.id === sessionId)?.terms ?? [];

    return { sessions, defaultSessionId, defaultTermId, getTermsForSession };
};


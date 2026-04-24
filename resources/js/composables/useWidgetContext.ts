import {
    computed,
    inject,
    ref,
    type ComputedRef,
    type InjectionKey,
    type Ref,
} from 'vue';
import type { WidgetFilterSession, WidgetFilterTerm } from '@/types';
import { useWidgetFilters } from '@/composables/useWidgetFilters';

// ── Shared context shape ───────────────────────────────────────────────────────

export interface WidgetFilterContext {
    sessions:        ComputedRef<WidgetFilterSession[]>;
    globalTerms:     ComputedRef<WidgetFilterTerm[]>;
    globalSessionId: Ref<number | null>;
    globalTermId:    Ref<number | null>;
    setGlobalSession: (id: number) => void;
    setGlobalTerm:    (id: number) => void;
}

export const WIDGET_FILTER_KEY: InjectionKey<WidgetFilterContext> =
    Symbol('widget-filter-context');

// ── Per-widget helper ──────────────────────────────────────────────────────────

/**
 * Used inside filterable widgets.
 *
 * Sessions and default session/term come from Inertia shared props directly
 * (via useWidgetFilters). This means widgets are fully self-contained — they
 * work with or without a WidgetGrid provider in the component tree.
 *
 * Each widget owns its own local session / term ref. Changing one widget's
 * filter never affects any other widget.
 */
export const useLocalWidgetFilter = () => {
    const { sessions, defaultSessionId, defaultTermId, getTermsForSession } =
        useWidgetFilters();

    const localSessionId = ref<number | null>(defaultSessionId.value);
    const localTermId    = ref<number | null>(defaultTermId.value);

    const localTerms = computed<WidgetFilterTerm[]>(() =>
        getTermsForSession(localSessionId.value),
    );

    const setLocalSession = (id: number) => {
        localSessionId.value = id;
        const terms = getTermsForSession(id);
        const t = terms.find(t => t.status === 'active') ?? terms.at(-1) ?? null;
        localTermId.value = t?.id ?? null;
    };

    const setLocalTerm = (id: number) => {
        localTermId.value = id;
    };

    return {
        sessions,
        localTerms,
        localSessionId,
        localTermId,
        setLocalSession,
        setLocalTerm,
    };
};

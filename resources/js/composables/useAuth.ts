import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { AppPageProps, User } from '@/types';

/**
 * Composable for accessing the authenticated user and their session state.
 *
 * For permission checks use `usePermission()`.
 * For role checks use `useRole()`.
 *
 * Usage:
 *   const { user, isGuest, isAuthenticated } = useAuth();
 */
export const useAuth = () => {
    const page = usePage<AppPageProps>();

    const user = computed<User | null>(() => page.props.auth?.user ?? null);

    /** True when no user is authenticated. */
    const isGuest = computed(() => user.value === null);

    /** True when a user is authenticated. */
    const isAuthenticated = computed(() => user.value !== null);

    return { user, isGuest, isAuthenticated };
};

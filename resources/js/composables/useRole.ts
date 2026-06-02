import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { AppPageProps } from '@/types';

/**
 * Composable for checking global roles from server-shared Inertia props.
 * Roles are resolved once per request in HandleInertiaRequests — no extra API calls.
 *
 * Global roles:
 *   const { hasRole, hasAnyRole } = useRole();
 *   hasRole('school-admin')
 *   hasAnyRole(['school-admin', 'staff'])
 */
export const useRole = () => {
    const page = usePage<AppPageProps>();

    const roles = computed<Set<string>>(
        () => new Set<string>(page.props.auth?.roles ?? []),
    );

    // ─── Global roles ─────────────────────────────────────────────────────────

    /** True if the user holds the given global role. */
    const hasRole = (role: string): boolean => roles.value.has(role);

    /** True if the user holds ANY of the given global roles. */
    const hasAnyRole = (roleList: string[]): boolean => roleList.some((r) => roles.value.has(r));

    /** True if the user holds ALL of the given global roles. */
    const hasAllRoles = (roleList: string[]): boolean => roleList.every((r) => roles.value.has(r));

    return {
        hasRole,
        hasAnyRole,
        hasAllRoles,
    };
};

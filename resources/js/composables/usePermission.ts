import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { AppPageProps } from '@/types';

/**
 * Composable for checking global (tenant-wide) permissions from server-shared
 * Inertia props. Permissions are resolved once per request in HandleInertiaRequests
 * — no extra API calls.
 *
 * Usage:
 *   const { can, canAny, canAll, cannot } = usePermission();
 *   can('users.edit')
 *   canAny(['roles.edit', 'roles.create'])
 *   cannot('users.delete')
 */
export const usePermission = () => {
    const page = usePage<AppPageProps>();

    const permissions = computed<Set<string>>(
        () => new Set<string>(page.props.auth?.permissions ?? []),
    );

    /** True if the user has the given permission. */
    const can = (permission: string): boolean => permissions.value.has(permission);

    /** True if the user has ANY of the given permissions. */
    const canAny = (perms: string[]): boolean => perms.some((p) => permissions.value.has(p));

    /** True if the user has ALL of the given permissions. */
    const canAll = (perms: string[]): boolean => perms.every((p) => permissions.value.has(p));

    /** True if the user does NOT have the given permission. */
    const cannot = (permission: string): boolean => !can(permission);

    return { can, canAny, canAll, cannot };
};

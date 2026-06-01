import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { AppPageProps } from '@/types';
import { usePermission } from '@/composables/usePermission';
import { useRole } from '@/composables/useRole';

export interface PortalSchool {
    name: string;
    logo: string | null;
    email: string | null;
    address: string | null;
}

/**
 * Single source of truth for all portal-level context.
 * Reads from Inertia shared props — zero extra API calls.
 *
 * Usage in any component or widget:
 *   const { portal, user, school, can, hasRole } = usePortalContext();
 */
export const usePortalContext = () => {
    const page = usePage<AppPageProps>();

    const portal = computed(() => page.props.activePortal ?? null);
    const user   = computed(() => page.props.auth.user);
    const school = computed(() => page.props.school as PortalSchool | null);

    const { can, canAny, canAll, cannot } = usePermission();
    const { hasRole, hasAnyRole }         = useRole();

    const isAdmin     = computed(() => portal.value === 'admin');
    const isTeacher   = computed(() => portal.value === 'teacher');
    const isStudent   = computed(() => portal.value === 'student');
    const isGuardian  = computed(() => portal.value === 'guardian');
    const isStaff     = computed(() => portal.value === 'staff');
    const isFinance   = computed(() => portal.value === 'finance');
    const isTransport = computed(() => portal.value === 'transport');
    const isLibrary   = computed(() => portal.value === 'library');
    const isGuest     = computed(() => portal.value === 'general');

    return {
        portal,
        user,
        school,
        can,
        canAny,
        canAll,
        cannot,
        hasRole,
        hasAnyRole,
        isAdmin,
        isTeacher,
        isStudent,
        isGuardian,
        isStaff,
        isFinance,
        isTransport,
        isLibrary,
        isGuest,
    };
};

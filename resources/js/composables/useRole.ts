import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { AppPageProps, SharedScopedRole } from '@/types';

/**
 * Composable for checking global and scoped roles from server-shared Inertia props.
 * Both role sets are resolved once per request in HandleInertiaRequests — no extra API calls.
 *
 * Global roles:
 *   const { hasRole, hasAnyRole } = useRole();
 *   hasRole('school-admin')
 *   hasAnyRole(['school-admin', 'staff'])
 *
 * Scoped roles (role assigned in context of a specific model):
 *   hasScopedRole('department-head', { type: 'App\\Models\\Department', id: 5 })
 *   hasAnyScopedRole(['head', 'coordinator'], { type: 'App\\Models\\Department', id: 5 })
 *   getScopedRoles({ type: 'App\\Models\\Department', id: 5 })
 */
export const useRole = () => {
    const page = usePage<AppPageProps>();

    const roles = computed<Set<string>>(
        () => new Set<string>(page.props.auth?.roles ?? []),
    );

    /**
     * Nested lookup: scopedRoleMap[roleableType][roleableId] = Set<roleName>
     * Rebuilt reactively whenever auth.scopedRoles changes.
     */
    const scopedRoleMap = computed<Map<string, Map<number, Set<string>>>>(() => {
        const map = new Map<string, Map<number, Set<string>>>();
        for (const entry of (page.props.auth?.scopedRoles ?? []) as SharedScopedRole[]) {
            if (!map.has(entry.roleableType)) {
                map.set(entry.roleableType, new Map());
            }
            const inner = map.get(entry.roleableType)!;
            if (!inner.has(entry.roleableId)) {
                inner.set(entry.roleableId, new Set());
            }
            inner.get(entry.roleableId)!.add(entry.role);
        }
        return map;
    });

    // ─── Global roles ─────────────────────────────────────────────────────────

    /** True if the user holds the given global role. */
    const hasRole = (role: string): boolean => roles.value.has(role);

    /** True if the user holds ANY of the given global roles. */
    const hasAnyRole = (roleList: string[]): boolean => roleList.some((r) => roles.value.has(r));

    /** True if the user holds ALL of the given global roles. */
    const hasAllRoles = (roleList: string[]): boolean => roleList.every((r) => roles.value.has(r));

    // ─── Scoped roles ─────────────────────────────────────────────────────────

    /** True if the user holds a role scoped to the given model. */
    const hasScopedRole = (roleName: string, model: { type: string; id: number }): boolean =>
        scopedRoleMap.value.get(model.type)?.get(model.id)?.has(roleName) ?? false;

    /** True if the user holds ANY of the given roles scoped to the model. */
    const hasAnyScopedRole = (roleNames: string[], model: { type: string; id: number }): boolean => {
        const set = scopedRoleMap.value.get(model.type)?.get(model.id);
        return set ? roleNames.some((r) => set.has(r)) : false;
    };

    /** True if the user holds ALL of the given roles scoped to the model. */
    const hasAllScopedRoles = (roleNames: string[], model: { type: string; id: number }): boolean => {
        const set = scopedRoleMap.value.get(model.type)?.get(model.id);
        return set ? roleNames.every((r) => set.has(r)) : false;
    };

    /** Returns all role names the user holds scoped to the given model. */
    const getScopedRoles = (model: { type: string; id: number }): string[] =>
        Array.from(scopedRoleMap.value.get(model.type)?.get(model.id) ?? []);

    return {
        hasRole,
        hasAnyRole,
        hasAllRoles,
        hasScopedRole,
        hasAnyScopedRole,
        hasAllScopedRoles,
        getScopedRoles,
    };
};

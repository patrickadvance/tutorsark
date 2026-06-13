import { destroy, store } from '@/routes/school/staff-management/role-assignments';
import { router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { type Holder, type RoleSlot } from '../types';

interface AssignTarget {
    uuid: string | null;
    name: string;
}

export function useRoleAssignmentActions() {
    // ─── Assign ───────────────────────────────────────────────
    const showAssignDialog = ref(false);
    const assignDialogContext = reactive({
        roleLabel: '',
        itemName: '',
        holder: null as Holder | null,
    });

    const assignForm = useForm({
        user_id: undefined as number | undefined,
        role: '' as string,
        context_id: undefined as string | null | undefined,
    });

    const openAssign = (item: AssignTarget, role: RoleSlot) => {
        assignForm.reset();
        assignForm.role = role.role;
        assignForm.context_id = item.uuid;
        assignDialogContext.roleLabel = role.label;
        assignDialogContext.itemName = item.name;
        assignDialogContext.holder = role.single ? (role.holder ?? null) : null;
        showAssignDialog.value = true;
    };

    const submitAssign = () => {
        assignForm.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                showAssignDialog.value = false;
                assignForm.reset();
            },
        });
    };

    // ─── Revoke ───────────────────────────────────────────────
    const showRevokeDialog = ref(false);
    const revokeTarget = ref<{ assignmentUuid: string; roleLabel: string; userName: string } | null>(null);

    const confirmRevoke = (assignmentUuid: string, roleLabel: string, userName: string) => {
        revokeTarget.value = { assignmentUuid, roleLabel, userName };
        showRevokeDialog.value = true;
    };

    const submitRevoke = () => {
        if (!revokeTarget.value) return;
        router.delete(destroy.url({ role_assignment: revokeTarget.value.assignmentUuid }), {
            preserveScroll: true,
            onSuccess: () => {
                showRevokeDialog.value = false;
                revokeTarget.value = null;
            },
        });
    };

    return {
        showAssignDialog,
        assignDialogContext,
        assignForm,
        openAssign,
        submitAssign,
        showRevokeDialog,
        revokeTarget,
        confirmRevoke,
        submitRevoke,
    };
}

import { destroy, store } from '@/routes/school/staff-management/appointments';
import { router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { type Holder, type RoleSlot } from '../types';

interface AppointTarget {
    uuid: string | null;
    name: string;
}

export function useAppointmentActions() {
    // ─── Appoint ──────────────────────────────────────────────
    const showAppointDialog = ref(false);
    const appointDialogContext = reactive({
        roleLabel: '',
        itemName: '',
        holder: null as Holder | null,
    });

    const appointForm = useForm({
        user_id: undefined as number | undefined,
        role: '' as string,
        context_id: undefined as string | null | undefined,
    });

    const openAppoint = (item: AppointTarget, role: RoleSlot) => {
        appointForm.reset();
        appointForm.role = role.role;
        appointForm.context_id = item.uuid;
        appointDialogContext.roleLabel = role.label;
        appointDialogContext.itemName = item.name;
        appointDialogContext.holder = role.single ? (role.holder ?? null) : null;
        showAppointDialog.value = true;
    };

    const submitAppoint = () => {
        appointForm.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                showAppointDialog.value = false;
                appointForm.reset();
            },
        });
    };

    // ─── Revoke ───────────────────────────────────────────────
    const showRevokeDialog = ref(false);
    const revokeTarget = ref<{ appointmentUuid: string; roleLabel: string; userName: string } | null>(null);

    const confirmRevoke = (appointmentUuid: string, roleLabel: string, userName: string) => {
        revokeTarget.value = { appointmentUuid, roleLabel, userName };
        showRevokeDialog.value = true;
    };

    const submitRevoke = () => {
        if (!revokeTarget.value) return;
        router.delete(destroy.url({ appointment: revokeTarget.value.appointmentUuid }), {
            preserveScroll: true,
            onSuccess: () => {
                showRevokeDialog.value = false;
                revokeTarget.value = null;
            },
        });
    };

    return {
        showAppointDialog,
        appointDialogContext,
        appointForm,
        openAppoint,
        submitAppoint,
        showRevokeDialog,
        revokeTarget,
        confirmRevoke,
        submitRevoke,
    };
}

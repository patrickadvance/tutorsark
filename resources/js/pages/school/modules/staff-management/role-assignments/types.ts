export interface Holder {
    assignment_uuid: string;
    user: { id: number; name: string };
}

export interface RoleSlot {
    role: string;
    label: string;
    single: boolean;
    holder?: Holder | null;
    holders?: Holder[];
}

export interface ContextItem {
    id: number;
    uuid: string | null;
    name: string;
    roles: RoleSlot[];
}

export interface Role {
    id: number;
    name: string;
}

export type RoleAssignmentStatus = 'active' | 'revoked' | 'expired';

export interface Assignment {
    uuid: string;
    user?: { id: number; name?: string };
    context?: { id: number; name?: string };
    role?: Role;
    assigned_by?: { id: number; name: string };
    terminated_by?: { id: number; name: string };
    is_active: boolean;
    status: RoleAssignmentStatus;
    start_at?: string;
    end_at?: string;
    created_at: string;
}

export const ROLE_ASSIGNMENT_STATUS_LABELS: Record<RoleAssignmentStatus, string> = {
    active: 'Active',
    revoked: 'Revoked',
    expired: 'Expired',
};

export const ROLE_ASSIGNMENT_STATUS_VARIANTS: Record<RoleAssignmentStatus, 'success' | 'destructive' | 'outline'> = {
    active: 'success',
    revoked: 'destructive',
    expired: 'outline',
};

export interface PaginatedAssignments {
    data: Assignment[];
    from: number;
    to: number;
    total: number;
    current_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

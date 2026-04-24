import { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';
import type { WeatherData } from './weather';

export interface SharedScopedRole {
    roleableType: string;
    roleableId: number;
    role: string;
}

export interface AvailablePortal {
    value: string;
    label: string;
    description: string;
    icon: string;
    color: string;
}

export interface WidgetFilterTerm {
    id:     number;
    uuid:   string;
    name:   string;
    status: string | null;
}

export interface WidgetFilterSession {
    id:     number;
    uuid:   string;
    name:   string;
    status: string | null;
    terms:  WidgetFilterTerm[];
}

export interface WidgetFilters {
    sessions:           WidgetFilterSession[];
    defaultSessionId:   number | null;
    defaultSessionUuid: string | null;
    defaultTermId:      number | null;
    defaultTermUuid:    string | null;
}

export interface Auth {
    user: User;
    permissions: string[];
    roles: string[];
    scopedRoles: SharedScopedRole[];
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
}

export type AppPageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    sidebarOpen: boolean;
    activePortal: string | null;
    availablePortals: AvailablePortal[];
    flash: {
        success?: string;
        error?: string;
        message?: string;
        status?: string;
        reference_code?: string;
    };
    weatherReports?: WeatherData[];
    school_social_links?: {
        facebook?: string | null;
        twitter?: string | null;
        instagram?: string | null;
        linkedin?: string | null;
        youtube?: string | null;
    };
    widgetFilters?: WidgetFilters | null;
};

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    current_school_id?: number;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

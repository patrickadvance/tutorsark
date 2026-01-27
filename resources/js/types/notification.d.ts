import type { NotificationType } from '@/enums/notification';

export interface DatabaseNotification {
    id: string;
    type: string;
    notifiable_type: string;
    notifiable_id: number;
    data: NotificationData;
    read_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface NotificationData {
    title: string;
    message: string;
    icon?: string;
    action_url?: string;
    tags?: string[];
    actions?: NotificationAction[];
    type?: NotificationType | 'info' | 'success' | 'warning' | 'error';
    [key: string]: any;
}

export interface NotificationAction {
    label: string;
    url: string;
    method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
    style?: 'default' | 'secondary' | 'destructive' | 'outline' | 'ghost' | 'link';
}

export interface NotificationStats {
    total: number;
    unread: number;
    read: number;
}

export interface NotificationPagination {
    current_page: number;
    data: DatabaseNotification[];
    first_page_url: string;
    from: number;
    last_page: number;
    last_page_url: string;
    links: Array<{ url: string | null; label: string; active: boolean }>;
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number;
    total: number;
}

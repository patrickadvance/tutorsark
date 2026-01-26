export enum NotificationType {
    INFO = 'info',
    SUCCESS = 'success',
    WARNING = 'warning',
    ERROR = 'error',
}

export enum NotificationTag {
    ASSIGNMENT = 'Assignment',
    GRADE = 'Grade',
    MEETING = 'Meeting',
    DOCUMENT = 'Document',
    PAYMENT = 'Payment',
    CLASS = 'Class',
    EXAM = 'Exam',
    MESSAGE = 'Message',
    PROFILE = 'Profile',
    ATTENDANCE = 'Attendance',
    COURSE = 'Course',
    CERTIFICATE = 'Certificate',
    FEE = 'Fee',
    ANNOUNCEMENT = 'Announcement',
    EVENT = 'Event',
    URGENT = 'Urgent',
    IMPORTANT = 'Important',
    LIBRARY = 'Library',
    SURVEY = 'Survey',
    SYSTEM = 'System',
}

export const getNotificationTypeColor = (type: NotificationType): string => {
    switch (type) {
        case NotificationType.SUCCESS:
            return 'text-green-500';
        case NotificationType.WARNING:
            return 'text-yellow-500';
        case NotificationType.ERROR:
            return 'text-red-500';
        default:
            return 'text-blue-500';
    }
};

export const getNotificationTypeBgColor = (type: NotificationType): string => {
    switch (type) {
        case NotificationType.SUCCESS:
            return 'bg-green-100 dark:bg-green-950';
        case NotificationType.WARNING:
            return 'bg-yellow-100 dark:bg-yellow-950';
        case NotificationType.ERROR:
            return 'bg-red-100 dark:bg-red-950';
        default:
            return 'bg-blue-100 dark:bg-blue-950';
    }
};

export const getNotificationTagVariant = (tag: NotificationTag): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (tag) {
        case NotificationTag.URGENT:
            return 'destructive';
        case NotificationTag.IMPORTANT:
            return 'default';
        default:
            return 'secondary';
    }
};

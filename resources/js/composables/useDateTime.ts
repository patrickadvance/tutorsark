import { format, formatDistanceToNow, parseISO } from 'date-fns';

export function useDateTime() {
    /**
     * Format date to a readable format
     * @param date - Date string or Date object
     * @param formatString - Format string (default: 'MMM dd, yyyy')
     */
    const formatDate = (date: string | Date | null | undefined, formatString: string = 'MMM dd, yyyy'): string => {
        if (!date) return '-';
        
        try {
            const dateObj = typeof date === 'string' ? parseISO(date) : date;
            return format(dateObj, formatString);
        } catch {
            return '-';
        }
    };

    /**
     * Format datetime to a readable format with time
     * @param date - Date string or Date object
     * @param formatString - Format string (default: 'MMM dd, yyyy h:mm a')
     */
    const formatDateTime = (date: string | Date | null | undefined, formatString: string = 'MMM dd, yyyy h:mm a'): string => {
        if (!date) return '-';
        
        try {
            const dateObj = typeof date === 'string' ? parseISO(date) : date;
            return format(dateObj, formatString);
        } catch {
            return '-';
        }
    };

    /**
     * Format date to relative time (e.g., "2 hours ago")
     * @param date - Date string or Date object
     */
    const formatRelative = (date: string | Date | null | undefined): string => {
        if (!date) return '-';
        
        try {
            const dateObj = typeof date === 'string' ? parseISO(date) : date;
            return formatDistanceToNow(dateObj, { addSuffix: true });
        } catch {
            return '-';
        }
    };

    /**
     * Format date for display in tables (short format)
     * @param date - Date string or Date object
     */
    const formatTableDate = (date: string | Date | null | undefined): string => {
        return formatDate(date, 'MMM dd, yyyy');
    };

    /**
     * Format datetime for display in detail views (with time)
     * @param date - Date string or Date object
     */
    const formatDetailDateTime = (date: string | Date | null | undefined): string => {
        return formatDateTime(date, 'MMM dd, yyyy h:mm a');
    };

    return {
        formatDate,
        formatDateTime,
        formatRelative,
        formatTableDate,
        formatDetailDateTime,
    };
}

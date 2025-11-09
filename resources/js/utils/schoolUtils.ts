/**
 * Get the current school ID from Inertia page props
 * This function accesses the global Inertia page object
 */
export const getCurrentSchoolId = (): string | null => {
    try {
        // Access the global $inertia page object that's available after Inertia initialization
        const inertiaPage = (window as any)?.$inertia?.page || (window as any)?.$page;
        const school = inertiaPage?.props?.school as { id?: string | number } | undefined;
        
        if (school?.id) {
            return String(school.id);
        }
        
        return null;
    } catch (error) {
        // If we're not in a context where page is available
        console.warn('Could not get school ID from page props:', error);
        return null;
    }
};
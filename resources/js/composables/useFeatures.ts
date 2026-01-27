import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Feature flags available in the application
 */
export interface FeatureFlags {
    [key: string]: any;
}

/**
 * Composable for accessing Laravel Pennant feature flags
 * Based on Laravel Pennant documentation: https://laravel.com/docs/12.x/pennant
 */
export const useFeatures = () => {
    const page = usePage();

    /**
     * All available features from Inertia shared props
     */
    const features = computed<Partial<FeatureFlags>>(() => {
        return (page.props as any).features || {};
    });

    /**
     * Check if a specific feature is active
     * A feature is considered "active" when it has any value other than false
     * 
     * @param feature - The feature flag name
     * @returns true if the feature is enabled, false otherwise
     */
    const isActive = (feature: keyof FeatureFlags | string): boolean => {
        const value = features.value[feature];
        return value !== false && value !== undefined && value !== null;
    };

    /**
     * Check if a feature is inactive
     * 
     * @param feature - The feature flag name
     * @returns true if the feature is disabled
     */
    const isInactive = (feature: keyof FeatureFlags | string): boolean => {
        return !isActive(feature);
    };

    /**
     * Get the resolved value of a feature (supports rich values)
     * Features can return boolean, string, number, or any other value
     * 
     * @param feature - The feature flag name
     * @returns The feature's resolved value
     */
    const value = <T = any>(feature: keyof FeatureFlags | string): T | undefined => {
        return features.value[feature] as T;
    };

    /**
     * Get values of multiple features at once
     * 
     * @param featureList - Array of feature flag names
     * @returns Object with feature names as keys and their values
     */
    const values = (featureList: (keyof FeatureFlags | string)[]): Record<string, any> => {
        const result: Record<string, any> = {};
        featureList.forEach(feature => {
            result[feature] = features.value[feature];
        });
        return result;
    };

    /**
     * Get all available features
     * 
     * @returns All features as key-value pairs
     */
    const all = (): Partial<FeatureFlags> => {
        return features.value;
    };

    /**
     * Check if any of the provided features are active
     * 
     * @param featureList - Array of feature flag names
     * @returns true if at least one feature is enabled
     */
    const someAreActive = (...featureList: (keyof FeatureFlags | string)[]): boolean => {
        return featureList.some(feature => isActive(feature));
    };

    /**
     * Check if all of the provided features are active
     * 
     * @param featureList - Array of feature flag names
     * @returns true if all features are enabled
     */
    const allAreActive = (...featureList: (keyof FeatureFlags | string)[]): boolean => {
        return featureList.every(feature => isActive(feature));
    };

    /**
     * Check if all of the provided features are inactive
     * 
     * @param featureList - Array of feature flag names
     * @returns true if all features are disabled
     */
    const allAreInactive = (...featureList: (keyof FeatureFlags | string)[]): boolean => {
        return featureList.every(feature => isInactive(feature));
    };

    /**
     * Check if any of the provided features are inactive
     * 
     * @param featureList - Array of feature flag names
     * @returns true if at least one feature is disabled
     */
    const someAreInactive = (...featureList: (keyof FeatureFlags | string)[]): boolean => {
        return featureList.some(feature => isInactive(feature));
    };

    /**
     * Execute callback when feature is active
     * 
     * @param feature - The feature flag name
     * @param callback - Function to execute if active
     * @param fallback - Optional function to execute if inactive
     * @returns Result of the executed callback
     */
    const when = <T = any>(
        feature: keyof FeatureFlags | string,
        callback: (value: any) => T,
        fallback?: () => T
    ): T | undefined => {
        const featureValue = value(feature);
        if (isActive(feature)) {
            return callback(featureValue);
        }
        return fallback?.();
    };

    /**
     * Execute callback when feature is inactive
     * 
     * @param feature - The feature flag name
     * @param callback - Function to execute if inactive
     * @param fallback - Optional function to execute if active (receives feature value)
     * @returns Result of the executed callback
     */
    const unless = <T = any>(
        feature: keyof FeatureFlags | string,
        callback: () => T,
        fallback?: (value: any) => T
    ): T | undefined => {
        if (isInactive(feature)) {
            return callback();
        }
        const featureValue = value(feature);
        return fallback?.(featureValue);
    };

    // Aliases for better readability
    const hasFeature = isActive;
    const active = isActive;
    const inactive = isInactive;
    const hasAnyFeature = someAreActive;
    const hasAllFeatures = allAreActive;

    return {
        // State
        features,
        
        // Checking features
        isActive,
        isInactive,
        active,
        inactive,
        hasFeature,
        
        // Getting values
        value,
        values,
        all,
        
        // Multiple feature checks
        someAreActive,
        allAreActive,
        allAreInactive,
        someAreInactive,
        hasAnyFeature,
        hasAllFeatures,
        
        // Conditional execution
        when,
        unless,
    };
};

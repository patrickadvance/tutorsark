import { toast } from 'vue-sonner';

/**
 * Simplified toast composable that directly exports vue-sonner toast functions
 * 
 * Usage examples:
 * ```ts
 * import { useToast } from '@/composables/useToast';
 * 
 * const { success, error, info, warning } = useToast();
 * 
 * success('Settings saved successfully!');
 * error('Failed to save settings');
 * info('Information message');
 * warning('Warning message');
 * ```
 */
export function useToast() {
  return toast;
}
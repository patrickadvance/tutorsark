import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from './useToast';

interface FlashMessages {
  success?: string;
  error?: string;
  message?: string;
  status?: string;
}

/**
 * Automatically displays Laravel flash messages as toast notifications
 * 
 * Usage: Call once in AppLayout to enable globally
 * 
 * Laravel examples:
 * - return redirect()->with('success', 'Saved!');
 * - return redirect()->with('error', 'Failed!');
 */
export function useFlashToasts() {
  const page = usePage();
  const toast = useToast();

  const processFlashMessages = (flash: FlashMessages) => {
    if (!flash) return;

    // Process each flash message type
    if (flash.success) toast.success(flash.success);
    if (flash.error) toast.error(flash.error);
    if (flash.message) toast.info(flash.message);
    if (flash.status) toast.info(flash.status);
  };

  // Watch for flash messages on page changes
  watch(
    () => page.props.flash as FlashMessages,
    (flash) => {
      // Small delay to ensure page transition is complete
      setTimeout(() => processFlashMessages(flash), 100);
    },
    { immediate: true }
  );
}

import { useAxios } from '@/composables/useAxios';
import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

type PermissionState = 'default' | 'granted' | 'denied' | 'unsupported';

const isSupported = typeof window !== 'undefined'
    && 'serviceWorker' in navigator
    && 'PushManager' in window
    && 'Notification' in window;

/**
 * Converts a base64url VAPID public key to a Uint8Array suitable for
 * PushManager.subscribe({ applicationServerKey }).
 */
function urlBase64ToUint8Array(base64String: string): ArrayBuffer {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = window.atob(base64);
    const output = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i++) {
        output[i] = raw.charCodeAt(i);
    }
    return output.buffer;
}

export const usePushNotifications = () => {
    const { post } = useAxios();
    const page = usePage();

    // Push is only usable when the server has VAPID keys configured
    const isConfigured = isSupported && !!(page.props as any).vapidPublicKey;

    const permission = ref<PermissionState>(
        isSupported ? (Notification.permission as PermissionState) : 'unsupported',
    );
    const isSubscribed = ref(false);
    const isLoading = ref(false);

    /**
     * Get the VAPID public key from the Inertia shared props.
     * Returns null if the key is not yet available (e.g. env not configured).
     */
    const getVapidKey = (): string | null => {
        return (page.props as any).vapidPublicKey ?? null;
    };

    /**
     * Get the active service worker registration.
     */
    const getSwRegistration = async (): Promise<ServiceWorkerRegistration> => {
        const reg = await navigator.serviceWorker.ready;
        return reg;
    };

    /**
     * Check whether the user already has an active push subscription.
     */
    const checkSubscription = async (): Promise<void> => {
        if (!isSupported) return;
        try {
            const reg = await getSwRegistration();
            const sub = await reg.pushManager.getSubscription();
            isSubscribed.value = sub !== null;
        } catch {
            isSubscribed.value = false;
        }
    };

    /**
     * Request notification permission and subscribe to push.
     * Sends the resulting PushSubscription to the backend.
     */
    const subscribe = async (): Promise<void> => {
        if (!isSupported) return;
        isLoading.value = true;
        try {
            const vapidKey = getVapidKey();
            if (!vapidKey) {
                console.warn('[PushNotifications] VAPID public key not available — push notifications not configured on server.');
                return;
            }

            const result = await Notification.requestPermission();
            permission.value = result as PermissionState;
            if (result !== 'granted') return;

            const reg = await getSwRegistration();

            // Unsubscribe any stale subscription first
            const existing = await reg.pushManager.getSubscription();
            if (existing) await existing.unsubscribe();

            const subscription = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidKey),
            });

            const json = subscription.toJSON() as {
                endpoint: string;
                keys: { p256dh: string; auth: string };
            };

            await post('/api/push/subscribe', json);
            isSubscribed.value = true;
        } catch (err) {
            console.error('[PushNotifications] subscribe error:', err);
        } finally {
            isLoading.value = false;
        }
    };

    /**
     * Unsubscribe from push and remove the subscription from the backend.
     */
    const unsubscribe = async (): Promise<void> => {
        if (!isSupported) return;
        isLoading.value = true;
        try {
            const reg = await getSwRegistration();
            const subscription = await reg.pushManager.getSubscription();
            if (!subscription) {
                isSubscribed.value = false;
                return;
            }

            await post('/api/push/unsubscribe', { endpoint: subscription.endpoint });
            await subscription.unsubscribe();
            isSubscribed.value = false;
        } catch (err) {
            console.error('[PushNotifications] unsubscribe error:', err);
        } finally {
            isLoading.value = false;
        }
    };

    return {
        isSupported,
        isConfigured,
        permission,
        isSubscribed,
        isLoading,
        checkSubscription,
        subscribe,
        unsubscribe,
    };
};

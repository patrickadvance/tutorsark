import { onMounted, onUnmounted, ref } from 'vue';

const DISMISS_KEY = 'pwa_install_dismissed_at';
const DISMISS_DAYS = 30;

export function usePwaInstall() {
    const isInstallable = ref(false);
    const isInstalled = ref(false);
    const isStandalone = ref(false);
    const isInstalling = ref(false);

    function isDismissed(): boolean {
        const ts = localStorage.getItem(DISMISS_KEY);
        if (!ts) return false;
        return (Date.now() - parseInt(ts, 10)) / 86_400_000 < DISMISS_DAYS;
    }

    async function install(): Promise<void> {
        const event = window.tutorsark?.appInstallEvent;
        if (!event || isInstalling.value) return;

        isInstalling.value = true;
        try {
            await event.prompt();
            const { outcome } = await event.userChoice;
            if (outcome === 'accepted') {
                isInstallable.value = false;
                isInstalled.value = true;
                window.tutorsark.appInstallEvent = undefined;
            }
        } finally {
            isInstalling.value = false;
        }
    }

    function dismiss(): void {
        localStorage.setItem(DISMISS_KEY, Date.now().toString());
        isInstallable.value = false;
    }

    function onInstallable(): void {
        if (!isDismissed()) isInstallable.value = true;
    }

    function onInstalled(): void {
        isInstallable.value = false;
        isInstalled.value = true;
    }

    onMounted(() => {
        isStandalone.value =
            window.matchMedia('(display-mode: standalone)').matches ||
            (window.navigator as any).standalone === true;

        if (!isStandalone.value) {
            if (window.tutorsark?.appInstallEvent && !isDismissed()) {
                isInstallable.value = true;
            }
            window.addEventListener('pwa:installable', onInstallable);
            window.addEventListener('pwa:installed', onInstalled);
        }
    });

    onUnmounted(() => {
        window.removeEventListener('pwa:installable', onInstallable);
        window.removeEventListener('pwa:installed', onInstalled);
    });

    return { isInstallable, isInstalled, isStandalone, isInstalling, install, dismiss };
}

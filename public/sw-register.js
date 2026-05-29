// This is the service worker with the combined offline experience (Offline page + Offline copy of pages)

// Add this below content to your HTML page, or add the js file to your page at the very top to register service worker

// Check compatibility for the browser we're running this in

window.tutorsark = {};

if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/service-worker.js');
    });

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        window.tutorsark.appInstallEvent = event;
        window.dispatchEvent(new CustomEvent('pwa:installable'));
    });

    window.addEventListener('appinstalled', function () {
        window.tutorsark.appInstallEvent = null;
        window.dispatchEvent(new CustomEvent('pwa:installed'));
    });
}

if (typeof Worker !== 'undefined') {
    window.tutorsark.counterWorker = new Worker('/workers/counter.js');
}

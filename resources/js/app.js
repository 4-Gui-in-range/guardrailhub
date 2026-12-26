const webPushEnabled = document.querySelector('meta[name="webpush-enabled"]')?.content === '1';

if (webPushEnabled) {
    if (window.Notification?.permission === 'granted') {
        subscribeToWebPush();
    } else if (window.Notification?.permission === 'default') {
        document.addEventListener('click', subscribeToWebPush, { once: true });
    }
}

async function subscribeToWebPush() {
    const publicKey = document.querySelector('meta[name="vapid-public-key"]')?.content;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    if (! publicKey || ! csrfToken || ! ('serviceWorker' in navigator) || ! ('PushManager' in window) || ! ('Notification' in window)) {
        return;
    }

    const permission = Notification.permission === 'granted'
        ? 'granted'
        : await Notification.requestPermission();

    if (permission !== 'granted') {
        return;
    }

    const registration = await navigator.serviceWorker.register('/sw.js');
    const subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(publicKey),
    });

    await fetch('/panel/push-subscriptions', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(subscription.toJSON()),
    });
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = window.atob(base64);

    return Uint8Array.from([...raw].map((character) => character.charCodeAt(0)));
}

self.addEventListener('push', (event) => {
    const payload = event.data ? event.data.json() : {};

    event.waitUntil(
        self.registration.showNotification(payload.title || 'GuardrailHub', {
            body: payload.body || 'Há uma ação aguardando aprovação.',
            data: { url: payload.url || '/panel/actions' },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(self.clients.openWindow(event.notification.data.url || '/panel/actions'));
});

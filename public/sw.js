self.addEventListener('push', (event) => {
    const data = event.data.json();
    console.log('Push received:', data);

    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: '/android-chrome-192x192.png',
        })
    );
});


self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    if (event.notification.data) {
        clients.openWindow(event.notification.data);
    }
});

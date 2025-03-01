import Echo from 'laravel-echo';

import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 9080,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});

// Listen for notifications on the authenticated user channel
const userId = document.head.querySelector('meta[name="user-id"]').content;

// Listen to the user's private channel
window.Echo.private(`user.${userId}`)
    .listen('.expense.reminder', (data) => {
        Livewire.dispatch('notificationReceived');
        console.info("Notification Received:", JSON.stringify(data))
        // sendBrowserNotification(data.message);
    });

// Ensure this runs after the page fully loads
// window.addEventListener('load', async () => {
//     if ('serviceWorker' in navigator) {
//         try {
//             const registration = await navigator.serviceWorker.register('/sw.js');
//             console.log('Service Worker registered successfully:', registration);
//
//             if (registration.active) {
//                 console.log('Service Worker is active');
//             } else {
//                 console.warn('Service Worker is not active yet');
//             }
//         } catch (error) {
//             console.error('Service Worker registration failed:', error);
//         }
//     } else {
//         console.warn('Service Workers are not supported by your browser.');
//     }
// });


// Request Notification Permission
function sendBrowserNotification(message) {
    if (Notification.permission === 'granted') {
        new Notification('Expense Reminder', {
            body: message,
            icon: '/favicon-32x32.png',
        });
    }
}

async function registerPush() {
    if (!('serviceWorker' in navigator)) {
        console.error('Service Worker not supported in this browser.');
        return;
    }

    try {
        // Ensure VAPID key is available
        const vapidKey = import.meta.env.VITE_VAPID_PUBLIC_KEY;
        if (!vapidKey) {
            console.error('VAPID key is missing!');
            return;
        }

        // Register Service Worker
        const registration = await navigator.serviceWorker.register('/sw.js');
        console.log('Service Worker registered:', registration);

        // Subscribe to Push Notifications
        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(vapidKey),
        });

        console.log('Push subscription:', subscription);

        // Send subscription to backend
        await axios.post('/push/subscribe', subscription);
    } catch (error) {
        console.error('Push subscription failed:', error);
    }
}

// Helper to convert VAPID public key to Uint8Array
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
    const rawData = atob(base64);
    return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)));
}

// registerPush();

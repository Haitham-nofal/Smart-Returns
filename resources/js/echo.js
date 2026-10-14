import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const apiUrl = (
    import.meta.env.VITE_API_URL ?? window.location.origin
).replace(/\/$/, '');

window.Echo = new Echo({
    broadcaster: 'reverb',

    key: import.meta.env.VITE_REVERB_APP_KEY,

    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),

    forceTLS:
        (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',

    enabledTransports: ['ws', 'wss'],

    // Authenticate private channel subscriptions with Sanctum.
    authorizer: (channel) => ({
        authorize: async (socketId, callback) => {
            try {
                const token = localStorage.getItem('token');

                if (!token) {
                    throw new Error('Missing authentication token.');
                }

                const response = await fetch(
                    `${apiUrl}/api/broadcasting/auth`,
                    {
                        method: 'POST',

                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            Authorization: `Bearer ${token}`,
                        },

                        body: JSON.stringify({
                            socket_id: socketId,
                            channel_name: channel.name,
                        }),
                    }
                );

                const data = await response.json();

                if (!response.ok) {
                    callback(true, data);
                    return;
                }

                callback(false, data);
            } catch (error) {
                callback(true, error);
            }
        },
    }),
});
console.log('Echo config file loaded');

window.Echo.connector.pusher.connection.bind('state_change', (states) => {
    console.log('Reverb connection state:', states.current);
});

window.Echo.connector.pusher.connection.bind('error', (error) => {
    console.error('Reverb connection error:', error);
});

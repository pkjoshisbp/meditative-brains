import Pusher from 'pusher-js';

// Keep the admin dashboard useful even when mobile networks block or interrupt WebSockets.
const config = document.querySelector('[data-campaign-realtime]');
if (config) {
    const status = document.querySelector('[data-reverb-status]');
    const refreshStatus = document.querySelector('[data-refresh-status]');
    const setStatus = (text, type = 'secondary') => {
        if (status) {
            status.textContent = text;
            status.className = 'small text-' + type;
        }
    };

    const setRefreshStatus = () => {
        if (!refreshStatus) return;
        refreshStatus.textContent = channelReady ? 'Refresh: live push active' : 'Refresh: 20s fallback active';
        refreshStatus.className = 'small text-' + (channelReady ? 'success' : 'warning');
    };
    const setReverbStatus = (state, type = 'secondary') => {
        setStatus('Reverb: ' + state, type);
        setRefreshStatus();
    };
    let channelReady = false;
    const poll = () => {
        if (!channelReady && document.visibilityState === 'visible') {
            window.Livewire?.dispatch('campaign-analytics-changed');
        }
    };
    // A modest fallback ensures the page continues updating on connections that
    // cannot complete a WebSocket handshake or channel authorization.
    const polling = window.setInterval(poll, 20000);
    const disconnectedStatus = () => setReverbStatus('unavailable / disconnected', 'danger');

    const client = new Pusher(config.dataset.appKey, {
        wsHost: window.location.hostname,
        wsPort: 80,
        wssPort: 443,
        forceTLS: window.location.protocol === 'https:',
        enabledTransports: ['ws', 'wss'],
        cluster: 'mt1',
        channelAuthorization: {
            endpoint: '/broadcasting/auth',
            transport: 'ajax',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        },
    });

    setReverbStatus('connecting…');
    client.connection.bind('connected', () => setReverbStatus('connected · channel authorization pending', 'info'));
    client.connection.bind('connecting', () => {
        channelReady = false;
        setReverbStatus('connecting…');
    });
    client.connection.bind('disconnected', () => {
        channelReady = false;
        setReverbStatus('disconnected', 'danger');
    });
    client.connection.bind('unavailable', () => {
        channelReady = false;
        disconnectedStatus();
    });
    client.connection.bind('error', error => {
        channelReady = false;
        console.warn('Campaign live connection interrupted', error);
        setReverbStatus('connection error', 'danger');
    });

    const channel = client.subscribe('private-admin.campaign-analytics');
    channel.bind('pusher:subscription_succeeded', () => {
        channelReady = true;
        setReverbStatus('connected · live channel active', 'success');
        window.Livewire?.dispatch('campaign-analytics-changed');
    });
    channel.bind('pusher:subscription_error', error => {
        channelReady = false;
        console.warn('Campaign analytics channel authorization failed', error);
        setReverbStatus('connected · channel authorization failed', 'danger');
    });
    channel.bind('campaign.analytics.changed', () => {
        window.Livewire?.dispatch('campaign-analytics-changed');
    });

    // Connection may stall without emitting an unavailable event, especially
    // on some mobile networks. The periodic refresh remains active in that case.
    window.setTimeout(() => {
        if (!channelReady) disconnectedStatus();
    }, 12000);

    window.addEventListener('beforeunload', () => {
        window.clearInterval(polling);
        client.disconnect();
    }, {once: true});
}

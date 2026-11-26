import Pusher from 'pusher-js';

// Reverb pushes live changes; a one-off Livewire reconciliation on tab resume recovers missed events.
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
        refreshStatus.textContent = channelReady ? 'Refresh: live push + resume sync' : 'Refresh: reconnect + resume sync';
        refreshStatus.className = 'small text-' + (channelReady ? 'success' : 'warning');
    };
    const setReverbStatus = (state, type = 'secondary') => {
        setStatus('Reverb: ' + state, type);
        setRefreshStatus();
    };
    let channelReady = false;
    // A connected socket does not replay messages missed while a tab was suspended.
    let lastRefreshAt = 0;
    const refresh = (force = false) => {
        if (document.visibilityState !== 'visible' || !window.Livewire) return;
        const now = Date.now();
        if (!force && now - lastRefreshAt < 5000) return;
        lastRefreshAt = now;
        window.Livewire.dispatch('campaign-analytics-changed');
    };
    const resume = () => {
        if (document.visibilityState !== 'visible') return;
        // Focus and visibilitychange often fire together; one server sync is enough.
        refresh();
        if (client.connection.state !== 'connected') client.connect();
    };
    document.addEventListener('visibilitychange', resume);
    window.addEventListener('focus', resume);
    window.addEventListener('pageshow', resume);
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
        refresh();
    });
    channel.bind('pusher:subscription_error', error => {
        channelReady = false;
        console.warn('Campaign analytics channel authorization failed', error);
        setReverbStatus('connected · channel authorization failed', 'danger');
    });
    channel.bind('campaign.analytics.changed', () => {
        refresh();
    });

    // One-time connection status check.
    window.setTimeout(() => {
        if (!channelReady && client.connection.state !== 'connected') disconnectedStatus();
    }, 12000);

    window.addEventListener('beforeunload', () => {
        document.removeEventListener('visibilitychange', resume);
        window.removeEventListener('focus', resume);
        window.removeEventListener('pageshow', resume);
        client.disconnect();
    }, {once: true});
}

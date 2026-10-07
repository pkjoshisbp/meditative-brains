@extends('account.layout')
@section('title', 'Remote Player')

@section('account-content')
<script type="application/json" id="remote-player-devices">@json($devices)</script>

<div id="remote-player-page">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h2 class="fw-bold mb-1">Remote Player</h2>
            <p class="text-muted mb-0">Control playback on a Windows or Mac app where “Allow Remote Control” is enabled.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="refresh-remote">
            <i class="fas fa-sync-alt me-1"></i>Refresh
        </button>
    </div>

    <div class="card border-0 shadow-sm" id="remote-empty">
        <div class="card-body text-center py-5 text-muted">
            <i class="fas fa-desktop fa-3x mb-3"></i>
            <h5>No controllable computers are available.</h5>
            <p class="mb-0">Open Remote Player on the Windows or Mac app and enable “Allow Remote Control”.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm d-none" id="remote-controller">
        <div class="card-body p-4">
            <div class="row g-3 align-items-end mb-4">
                <div class="col-lg-8">
                    <label class="form-label fw-semibold">Playback device</label>
                    <select class="form-select" id="remote-device"></select>
                </div>
                <div class="col-lg-4">
                    <div class="small text-muted" id="remote-online-status"></div>
                </div>
            </div>

            <div class="text-center mb-4">
                <i class="fas fa-desktop fa-4x text-muted mb-3"></i>
                <h4 class="fw-bold" id="remote-track-title">Nothing playing</h4>
                <div class="text-muted" id="remote-playback-status">stopped</div>
            </div>

            <div class="mb-3">
                <input type="range" class="form-range" id="remote-position" min="0" max="1" value="0">
                <div class="d-flex justify-content-between small text-muted">
                    <span id="remote-position-label">0:00</span>
                    <span id="remote-duration-label">0:00</span>
                </div>
            </div>

            <div class="d-flex justify-content-center align-items-center gap-2 mb-4">
                <button type="button" class="btn btn-outline-secondary remote-action" data-action="previous"><i class="fas fa-step-backward"></i></button>
                <button type="button" class="btn btn-outline-secondary remote-action" data-action="pause"><i class="fas fa-pause fa-lg"></i></button>
                <button type="button" class="btn btn-primary remote-action px-4" data-action="play"><i class="fas fa-play fa-lg"></i></button>
                <button type="button" class="btn btn-outline-secondary remote-action" data-action="next"><i class="fas fa-step-forward"></i></button>
                <button type="button" class="btn btn-outline-danger remote-action" data-action="stop"><i class="fas fa-stop"></i></button>
            </div>

            <label class="form-label small">Volume</label>
            <div class="d-flex align-items-center gap-2 mb-4">
                <i class="fas fa-volume-down text-muted"></i>
                <input type="range" class="form-range m-0" id="remote-volume" min="0" max="1" step="0.05" value="1">
                <i class="fas fa-volume-up text-muted"></i>
            </div>

            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary sleep-action" data-seconds="900">Sleep 15m</button>
                <button type="button" class="btn btn-sm btn-outline-secondary sleep-action" data-seconds="1800">Sleep 30m</button>
                <button type="button" class="btn btn-sm btn-outline-secondary sleep-action" data-seconds="0">Cancel timer</button>
            </div>

            <div class="alert alert-light border small mt-4 mb-0 d-none" id="remote-message"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const initialDevices = JSON.parse(document.getElementById('remote-player-devices')?.textContent || '[]');
    const stateUrl = @json(route('account.remote-player.state'));
    const commandBase = @json(url('/my-account/remote-player'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const empty = document.getElementById('remote-empty');
    const controller = document.getElementById('remote-controller');
    const select = document.getElementById('remote-device');
    const trackTitle = document.getElementById('remote-track-title');
    const playbackStatus = document.getElementById('remote-playback-status');
    const onlineStatus = document.getElementById('remote-online-status');
    const position = document.getElementById('remote-position');
    const volume = document.getElementById('remote-volume');
    const message = document.getElementById('remote-message');
    let devices = initialDevices;
    let selectedUuid = devices[0]?.device_uuid || null;
    let pollTimer = null;
    let sending = false;

    const fmt = ms => {
        const total = Math.floor(Number(ms || 0) / 1000);
        const m = Math.floor(total / 60), s = total % 60;
        return m + ':' + String(s).padStart(2, '0');
    };

    function selectedDevice() {
        return devices.find(d => d.device_uuid === selectedUuid) || devices[0] || null;
    }

    function render() {
        empty.classList.toggle('d-none', devices.length > 0);
        controller.classList.toggle('d-none', devices.length === 0);
        if (!devices.length) return;

        if (!devices.some(d => d.device_uuid === selectedUuid)) selectedUuid = devices[0].device_uuid;

        select.innerHTML = devices.map(d =>
            '<option value="' + d.device_uuid + '"' + (d.device_uuid === selectedUuid ? ' selected' : '') + '>' +
            d.name + (d.online ? '' : ' (offline)') + '</option>'
        ).join('');

        const device = selectedDevice();
        const state = device?.state || {};
        const track = state.track || {};
        const pos = Number(state.position_ms || 0);
        const dur = Number(state.duration_ms || 0);
        const vol = Math.max(0, Math.min(1, Number(state.volume ?? 1)));

        trackTitle.textContent = track.title || 'Nothing playing';
        playbackStatus.textContent = state.playback_status || 'stopped';
        onlineStatus.textContent = device.online ? 'Online' : 'Offline';
        onlineStatus.className = 'small ' + (device.online ? 'text-success' : 'text-muted');

        position.max = dur > 0 ? dur : 1;
        position.value = dur > 0 ? Math.min(pos, dur) : 0;
        position.disabled = !(dur > 0 && device.online);
        document.getElementById('remote-position-label').textContent = fmt(pos);
        document.getElementById('remote-duration-label').textContent = fmt(dur);
        volume.value = vol;

        document.querySelectorAll('.remote-action,.sleep-action').forEach(btn => btn.disabled = sending || !device.online);
        volume.disabled = sending || !device.online;
    }

    async function refreshState(showMessage = false) {
        try {
            const response = await fetch(stateUrl, {headers:{'Accept':'application/json'}});
            if (!response.ok) throw new Error('Could not refresh device state.');
            const data = await response.json();
            devices = data.data || [];
            if (showMessage) showStatus('Device state refreshed.');
            render();
        } catch (error) {
            if (showMessage) showStatus(error.message, true);
        }
    }

    function showStatus(text, error = false) {
        message.textContent = text;
        message.classList.remove('d-none','alert-danger','alert-light');
        message.classList.add(error ? 'alert-danger' : 'alert-light');
    }

    async function sendCommand(action, payload = {}) {
        const device = selectedDevice();
        if (!device || sending) return;
        sending = true;
        render();
        try {
            const response = await fetch(commandBase + '/' + encodeURIComponent(device.device_uuid) + '/command', {
                method:'POST',
                headers:{
                    'Content-Type':'application/json',
                    'Accept':'application/json',
                    'X-CSRF-TOKEN':csrf
                },
                body:JSON.stringify({action,payload})
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.error || data.message || 'Remote command failed.');
            showStatus('Command sent: ' + action.replaceAll('_',' '));
            setTimeout(() => refreshState(false), 700);
        } catch (error) {
            showStatus(error.message, true);
        } finally {
            sending = false;
            render();
        }
    }

    select.addEventListener('change', () => {
        selectedUuid = select.value;
        render();
    });
    document.getElementById('refresh-remote').addEventListener('click', () => refreshState(true));
    document.querySelectorAll('.remote-action').forEach(button => {
        button.addEventListener('click', () => sendCommand(button.dataset.action));
    });
    document.querySelectorAll('.sleep-action').forEach(button => {
        button.addEventListener('click', () => sendCommand('set_sleep_timer', {duration_seconds:Number(button.dataset.seconds)}));
    });
    position.addEventListener('change', () => sendCommand('seek', {position_ms:Math.round(Number(position.value))}));
    volume.addEventListener('change', () => sendCommand('set_volume', {value:Number(volume.value)}));

    render();
    pollTimer = setInterval(() => refreshState(false), 3000);
    window.addEventListener('beforeunload', () => pollTimer && clearInterval(pollTimer));
});
</script>
@endsection

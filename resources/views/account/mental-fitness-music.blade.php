@extends('account.layout')
@section('title', 'Mental Fitness Music')

@section('account-content')
<script type="application/json" id="mf-music-tracks">@json($tracks)</script>
<script type="application/json" id="mf-sound-layers">@json($layers)</script>

<div id="mental-fitness-music-page">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h2 class="fw-bold mb-1">Mental Fitness Music</h2>
            <p class="text-muted mb-0">Play relaxing music on its own or combine it with sound layers for a timed session.</p>
        </div>
        <div class="badge bg-light text-dark border">{{ $tracks->count() }} tracks</div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Search tracks</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="search" class="form-control" id="music-search" placeholder="Search by name or description">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Session duration</label>
                            <select class="form-select" id="session-duration">
                                <option value="0">Until stopped</option>
                                <option value="30">30 minutes</option>
                                <option value="60">1 hour</option>
                                <option value="120">2 hours</option>
                                <option value="180">3 hours</option>
                                <option value="custom">Custom duration</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mt-1 d-none" id="custom-duration-row">
                        <div class="col-md-5">
                            <label class="form-label">Custom minutes</label>
                            <input type="number" class="form-control" id="custom-duration" min="1" max="1440" value="45">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3" id="music-track-grid"></div>
            <div class="text-center text-muted py-5 d-none" id="music-empty">No matching tracks.</div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0 shadow-sm sticky-top" style="top:90px;">
                <div class="card-header bg-white fw-semibold">
                    <i class="fas fa-sliders-h me-2 text-primary"></i>Session Controls
                </div>
                <div class="card-body">
                    <audio id="music-player" preload="auto" loop data-mf-eq></audio>

                    <div class="small text-uppercase text-muted fw-semibold mb-1">Now playing</div>
                    <div class="fw-semibold mb-1" id="current-music-title">Nothing selected</div>
                    <div class="small text-muted mb-4" id="current-music-description">Choose a track to begin.</div>

                    <label class="form-label small">Music volume</label>
                    <input type="range" class="form-range mb-3" id="music-volume" min="0" max="1" step="0.05" value="0.65">

                    <div class="d-flex gap-2 mb-4">
                        <button type="button" class="btn btn-primary flex-fill" id="music-pause" disabled>
                            <i class="fas fa-pause me-1"></i>Pause
                        </button>
                        <button type="button" class="btn btn-outline-danger flex-fill" id="music-stop" disabled>
                            <i class="fas fa-stop me-1"></i>Stop
                        </button>
                    </div>

                    <div class="alert alert-light border py-2 small mb-4">
                        <i class="fas fa-clock me-1"></i>
                        <span id="session-status">Session runs until stopped.</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-semibold"><i class="fas fa-wave-square me-1"></i>Sound Layers</div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="clear-layers">Clear</button>
                    </div>
                    <div class="small text-muted mb-3">Optional layers continue with the music and stop when the session ends.</div>

                    <div id="layer-groups"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
#mental-fitness-music-page .music-card { cursor:pointer; transition:.15s ease; }
#mental-fitness-music-page .music-card:hover { transform:translateY(-1px); }
#mental-fitness-music-page .music-card.active { border:2px solid var(--bs-primary)!important; background:#eef6ff; }
#mental-fitness-music-page .layer-row { border-bottom:1px solid #eef2f7; padding:.65rem 0; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tracks = JSON.parse(document.getElementById('mf-music-tracks')?.textContent || '[]');
    const layers = JSON.parse(document.getElementById('mf-sound-layers')?.textContent || '[]');

    const search = document.getElementById('music-search');
    const grid = document.getElementById('music-track-grid');
    const empty = document.getElementById('music-empty');
    const music = document.getElementById('music-player');
    const musicVolume = document.getElementById('music-volume');
    const pauseButton = document.getElementById('music-pause');
    const stopButton = document.getElementById('music-stop');
    const durationSelect = document.getElementById('session-duration');
    const customDurationRow = document.getElementById('custom-duration-row');
    const customDuration = document.getElementById('custom-duration');
    const sessionStatus = document.getElementById('session-status');
    const layerGroups = document.getElementById('layer-groups');

    let currentTrack = null;
    let paused = false;
    let sessionTimer = null;
    let sessionDeadline = 0;
    let sessionRemainingMs = 0;
    const layerPlayers = new Map();
    const layerState = new Map();

    const esc = value => {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    const normalize = value => String(value || '').toLowerCase();

    function selectedDurationMinutes() {
        if (durationSelect.value === 'custom') {
            return Math.max(1, Math.min(1440, Number(customDuration.value || 1)));
        }
        return Number(durationSelect.value || 0);
    }

    function renderTracks() {
        const q = normalize(search.value);
        const visible = tracks.filter(track =>
            !q || normalize(track.name).includes(q) || normalize(track.description).includes(q)
        );

        empty.classList.toggle('d-none', visible.length > 0);
        grid.innerHTML = visible.map(track => `
            <div class="col-md-6">
                <div class="card h-100 music-card ${currentTrack?.id === track.id ? 'active' : ''}" data-track-id="${esc(track.id)}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between gap-3">
                            <div>
                                <div class="fw-semibold">${esc(track.name)}</div>
                                <div class="small text-muted mt-1">${esc(track.description || 'Mental Fitness background music')}</div>
                            </div>
                            <i class="fas ${currentTrack?.id === track.id ? 'fa-volume-up text-primary' : 'fa-play-circle text-muted'} fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        grid.querySelectorAll('.music-card').forEach(card => {
            card.addEventListener('click', () => {
                const track = tracks.find(item => String(item.id) === String(card.dataset.trackId));
                if (track) playTrack(track);
            });
        });
    }

    function renderLayers() {
        const groups = {};
        layers.forEach(layer => (groups[layer.type || 'Other'] ||= []).push(layer));

        layerGroups.innerHTML = Object.entries(groups).map(([type, items]) => `
            <div class="mb-3">
                <div class="small text-uppercase text-muted fw-semibold mb-1">${esc(type.replaceAll('_',' '))}</div>
                ${items.map(layer => {
                    const state = layerState.get(layer.id) || {enabled:false, volume:Number(layer.default_volume ?? 0.25)};
                    return `
                        <div class="layer-row" data-layer-id="${layer.id}">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="form-check">
                                    <input class="form-check-input layer-toggle" type="checkbox" ${state.enabled ? 'checked' : ''}>
                                    <label class="form-check-label fw-semibold">${esc(layer.name)}</label>
                                </div>
                                <span class="small text-muted">${Math.round(state.volume * 100)}%</span>
                            </div>
                            <input type="range" class="form-range layer-volume" min="0" max="1" step="0.05" value="${state.volume}">
                            ${layer.description ? '<div class="small text-muted">' + esc(layer.description) + '</div>' : ''}
                        </div>
                    `;
                }).join('')}
            </div>
        `).join('');

        layerGroups.querySelectorAll('.layer-row').forEach(row => {
            const id = Number(row.dataset.layerId);
            const layer = layers.find(item => Number(item.id) === id);
            const toggle = row.querySelector('.layer-toggle');
            const volume = row.querySelector('.layer-volume');

            toggle.addEventListener('change', () => {
                const state = layerState.get(id) || {enabled:false, volume:Number(layer?.default_volume ?? 0.25)};
                state.enabled = toggle.checked;
                layerState.set(id, state);
                if (currentTrack) applyLayer(layer, state);
                renderLayers();
            });

            volume.addEventListener('input', () => {
                const state = layerState.get(id) || {enabled:false, volume:Number(layer?.default_volume ?? 0.25)};
                state.volume = Number(volume.value);
                layerState.set(id, state);
                const player = layerPlayers.get(id);
                if (player) player.volume = state.volume;
                row.querySelector('.small.text-muted').textContent = Math.round(state.volume * 100) + '%';
            });
        });
    }

    function applyLayer(layer, state) {
        let player = layerPlayers.get(layer.id);
        if (!player) {
            player = new Audio();
            player.loop = true;
            player.preload = 'auto';
            window.MentalFitnessEQ?.attach(player);
            layerPlayers.set(layer.id, player);
        }
        player.volume = Number(state.volume ?? 0.25);

        if (state.enabled && currentTrack) {
            if (player.src !== layer.download_url) player.src = layer.download_url;
            player.play().catch(() => {});
        } else {
            player.pause();
            player.currentTime = 0;
        }
    }

    function applyAllLayers() {
        layers.forEach(layer => {
            const state = layerState.get(layer.id) || {enabled:false, volume:Number(layer.default_volume ?? 0.25)};
            applyLayer(layer, state);
        });
    }

    function stopLayers() {
        layerPlayers.forEach(player => {
            player.pause();
            player.currentTime = 0;
        });
    }

    function scheduleStop() {
        if (sessionTimer) clearTimeout(sessionTimer);
        sessionTimer = null;

        const minutes = selectedDurationMinutes();
        if (!minutes) {
            sessionDeadline = 0;
            sessionStatus.textContent = 'Session runs until stopped.';
            return;
        }

        const ms = minutes * 60000;
        sessionDeadline = Date.now() + ms;
        sessionRemainingMs = ms;
        sessionStatus.textContent = 'Session will stop after ' + minutes + ' minute' + (minutes === 1 ? '' : 's') + '.';
        sessionTimer = setTimeout(stopSession, ms);
    }

    function playTrack(track) {
        currentTrack = track;
        paused = false;
        music.src = track.stream_url;
        music.loop = true;
        music.volume = Number(musicVolume.value || 0.65);
        music.play().catch(() => {});
        document.getElementById('current-music-title').textContent = track.name;
        document.getElementById('current-music-description').textContent = track.description || 'Mental Fitness background music';
        pauseButton.disabled = false;
        stopButton.disabled = false;
        pauseButton.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        applyAllLayers();
        scheduleStop();
        renderTracks();
    }

    function stopSession() {
        if (sessionTimer) clearTimeout(sessionTimer);
        sessionTimer = null;
        music.pause();
        music.removeAttribute('src');
        stopLayers();
        currentTrack = null;
        paused = false;
        sessionDeadline = 0;
        sessionRemainingMs = 0;
        document.getElementById('current-music-title').textContent = 'Nothing selected';
        document.getElementById('current-music-description').textContent = 'Choose a track to begin.';
        sessionStatus.textContent = 'Session stopped.';
        pauseButton.disabled = true;
        stopButton.disabled = true;
        pauseButton.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        renderTracks();
    }

    function togglePause() {
        if (!currentTrack) return;

        if (!paused) {
            paused = true;
            if (sessionTimer) {
                clearTimeout(sessionTimer);
                sessionTimer = null;
                sessionRemainingMs = Math.max(0, sessionDeadline - Date.now());
            }
            music.pause();
            layerPlayers.forEach(player => player.pause());
            pauseButton.innerHTML = '<i class="fas fa-play me-1"></i>Resume';
            sessionStatus.textContent = 'Session paused.';
        } else {
            paused = false;
            music.play().catch(() => {});
            applyAllLayers();
            if (sessionRemainingMs > 0) {
                sessionDeadline = Date.now() + sessionRemainingMs;
                sessionTimer = setTimeout(stopSession, sessionRemainingMs);
            }
            pauseButton.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
            sessionStatus.textContent = selectedDurationMinutes()
                ? 'Session resumed.'
                : 'Session runs until stopped.';
        }
    }

    tracks.forEach(() => {});
    layers.forEach(layer => layerState.set(layer.id, {
        enabled:false,
        volume:Number(layer.default_volume ?? 0.25)
    }));

    search.addEventListener('input', renderTracks);
    musicVolume.addEventListener('input', () => music.volume = Number(musicVolume.value || 0.65));
    pauseButton.addEventListener('click', togglePause);
    stopButton.addEventListener('click', stopSession);
    durationSelect.addEventListener('change', () => {
        customDurationRow.classList.toggle('d-none', durationSelect.value !== 'custom');
        if (currentTrack && !paused) scheduleStop();
    });
    customDuration.addEventListener('change', () => {
        if (currentTrack && !paused && durationSelect.value === 'custom') scheduleStop();
    });
    document.getElementById('clear-layers').addEventListener('click', () => {
        layerState.forEach(state => state.enabled = false);
        stopLayers();
        renderLayers();
    });
    window.addEventListener('beforeunload', stopSession);

    renderTracks();
    renderLayers();
});
</script>
@endsection

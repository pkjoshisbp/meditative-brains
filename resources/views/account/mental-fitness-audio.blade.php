@extends('account.layout')
@section('title', 'Mental Fitness Audio')

@section('account-content')
@php
    $productData = $products->map(fn($p) => [
        'id' => $p->id,
        'name' => $p->display_name ?: $p->name,
        'category' => $p->category,
        'language' => $p->language,
    ])->values();

    $trackData = $tracks->map(fn($t) => [
        'id' => $t->id,
        'name' => $t->track_name ?: ('Track ' . $t->id),
        'category' => $t->sourceCategory?->category ?: 'Other',
        'language' => $t->language,
        'audio_count' => collect($t->audio_urls ?? [])->filter()->count(),
    ])->values();
@endphp

<script type="application/json" id="mf-products-data">@json($productData)</script>
<script type="application/json" id="mf-tracks-data">@json($trackData)</script>
<script type="application/json" id="mf-playlists-data">@json($playlists)</script>
<script type="application/json" id="mf-product-playback-data">@json($productPlayback)</script>
<script type="application/json" id="mf-track-playback-data">@json($trackPlayback)</script>
<script type="application/json" id="mf-background-music-data">@json($backgroundMusicTracks)</script>

<div id="mf-audio-builder">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h2 class="fw-bold mb-1">Mental Fitness Audio</h2>
            <p class="text-muted mb-0">Choose complete categories or individual tracks and save them as reusable playlists.</p>
        </div>
        <button type="button" class="btn btn-primary" id="new-playlist-btn">
            <i class="fas fa-plus me-1"></i>New Playlist
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if($languages->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center text-muted">
                <i class="fas fa-lock fa-2x mb-3"></i>
                <h5>No Mental Fitness Audio is available for this account yet.</h5>
                <p class="mb-0">Purchase an eligible category or use a subscription that includes Mental Fitness content.</p>
            </div>
        </div>
    @else
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Language</label>
                            <select class="form-select" id="language-filter">
                                @foreach($languages as $language)
                                    <option value="{{ $language }}">{{ $language }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Search categories or tracks</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="search" class="form-control" id="mf-search" placeholder="e.g. happiness, confidence, sleep...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#mf-categories" type="button">
                        <i class="fas fa-layer-group me-1"></i>Categories
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#mf-tracks" type="button">
                        <i class="fas fa-list-check me-1"></i>Individual Tracks
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="mf-categories">
                    <div class="row g-3" id="category-grid"></div>
                    <div class="text-center text-muted py-5 d-none" id="no-categories">No matching categories.</div>
                </div>
                <div class="tab-pane fade" id="mf-tracks">
                    <div id="track-groups"></div>
                    <div class="text-center text-muted py-5 d-none" id="no-tracks">No matching named tracks.</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0 shadow-sm sticky-top" style="top:90px;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="fas fa-playlist me-2 text-primary"></i>Playlist Builder</span>
                    <span class="badge bg-primary" id="selection-count">0 selected</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('account.mental-fitness-playlists.store') }}" id="playlist-form">
                        @csrf
                        <input type="hidden" name="_method" id="playlist-method" value="">
                        <div id="selection-inputs"></div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Playlist name</label>
                            <input class="form-control" name="name" id="playlist-name" maxlength="120" required placeholder="My Mental Fitness Playlist">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description <span class="text-muted">(optional)</span></label>
                            <textarea class="form-control" name="description" id="playlist-description" rows="2" maxlength="2000"></textarea>
                        </div>

                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="fw-semibold mb-3"><i class="fas fa-sliders-h me-1"></i>Basic playback settings</div>
                            <div class="mb-3">
                                <label class="form-label small">Interval between messages</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control" name="message_interval_seconds" id="message-interval" min="0" max="86400" value="60">
                                    <span class="input-group-text">sec</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Delay between repeats</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control" name="repeat_message_interval_seconds" id="repeat-interval" min="0" max="3600" value="2">
                                    <span class="input-group-text">sec</span>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end mb-3">
                                <div class="col-6">
                                    <label class="form-label small">Repeat count</label>
                                    <input type="number" class="form-control form-control-sm" name="repeat_count" id="repeat-count" min="1" max="20" value="1">
                                </div>
                                <div class="col-6 pb-1">
                                    <div class="form-check">
                                        <input type="hidden" name="loop_playlist" value="0">
                                        <input class="form-check-input" type="checkbox" name="loop_playlist" value="1" id="loop-playlist">
                                        <label class="form-check-label small" for="loop-playlist">Loop playlist</label>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Background music</label>
                                <select class="form-select form-select-sm" name="background_music_track_id" id="background-music-track">
                                    <option value="">None</option>
                                    @foreach($backgroundMusicTracks as $track)
                                        <option value="{{ $track['id'] }}">{{ $track['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small">Voice volume</label>
                                    <input type="range" class="form-range" name="voice_volume" id="voice-volume" min="0" max="1" step="0.05" value="1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Music volume</label>
                                    <input type="range" class="form-range" name="background_music_volume" id="background-music-volume" min="0" max="1" step="0.05" value="0.25">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3" id="selection-summary">
                            <div class="small text-muted">Nothing selected yet.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary" id="save-playlist" disabled>
                                <i class="fas fa-save me-1"></i><span id="save-label">Save Playlist</span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary d-none" id="cancel-edit">Cancel editing</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4" id="session-player-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-semibold"><i class="fas fa-headphones me-2 text-primary"></i>Mental Fitness Player</span>
            <span class="small text-muted" id="player-queue-count">0 messages</span>
        </div>
        <div class="card-body">
            <audio id="mf-voice-player" preload="auto" data-mf-eq></audio>
            <audio id="mf-bg-player" preload="auto" loop data-mf-eq></audio>

            <div class="mb-3">
                <div class="small text-uppercase text-muted fw-semibold mb-1" id="player-source">Ready</div>
                <div class="fw-semibold" id="player-message">Select categories or tracks, then press Play Selection.</div>
            </div>

            <div class="progress mb-2" style="height:6px;">
                <div class="progress-bar" id="player-progress" style="width:0%"></div>
            </div>
            <div class="d-flex justify-content-between small text-muted mb-3">
                <span id="player-position">0 / 0</span>
                <span id="player-status">Stopped</span>
            </div>

            <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-secondary" id="player-prev" disabled>
                    <i class="fas fa-step-backward me-1"></i>Previous
                </button>
                <button type="button" class="btn btn-primary px-4" id="player-play" disabled>
                    <i class="fas fa-play me-1"></i>Play Selection
                </button>
                <button type="button" class="btn btn-outline-secondary" id="player-pause" disabled>
                    <i class="fas fa-pause me-1"></i>Pause
                </button>
                <button type="button" class="btn btn-outline-secondary" id="player-next" disabled>
                    Next<i class="fas fa-step-forward ms-1"></i>
                </button>
                <button type="button" class="btn btn-outline-danger" id="player-stop" disabled>
                    <i class="fas fa-stop me-1"></i>Stop
                </button>
            </div>
        </div>
    </div>

    <div class="mt-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="h5 fw-bold mb-1">Saved Playlists</h3>
                <div class="small text-muted">These are the same server-synced playlists used by the app.</div>
            </div>
        </div>

        @if($playlists->isEmpty())
            <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-4">No saved playlists yet.</div></div>
        @else
            <div class="row g-3">
                @foreach($playlists as $playlist)
                    <div class="col-md-6 col-xl-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h5 class="fw-semibold mb-1">{{ $playlist['name'] }}</h5>
                                @if($playlist['description'])
                                    <div class="small text-muted mb-3">{{ Str::limit($playlist['description'], 100) }}</div>
                                @endif
                                <div class="small mb-3">
                                    <span class="badge bg-light text-dark border me-1">{{ count($playlist['product_ids']) }} categories</span>
                                    <span class="badge bg-light text-dark border">{{ count($playlist['tts_track_ids']) }} tracks</span>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary flex-fill load-playlist" data-playlist-id="{{ $playlist['id'] }}">
                                        <i class="fas fa-folder-open me-1"></i>Load / Edit
                                    </button>
                                    <form method="POST" action="{{ route('account.mental-fitness-playlists.delete', $playlist['id']) }}" onsubmit="return confirm('Delete this playlist?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
    @endif
</div>

<style>
#mf-audio-builder .category-card.selected { border:2px solid var(--bs-primary) !important; background:#eef6ff; }
#mf-audio-builder .track-row.selected { background:#eef6ff; }
#mf-audio-builder .category-card { cursor:pointer; transition:.15s ease; }
#mf-audio-builder .track-row { cursor:pointer; }
#mf-audio-builder .track-group-title { position:sticky; top:0; z-index:2; background:#fff; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const products = JSON.parse(document.getElementById('mf-products-data')?.textContent || '[]');
    const tracks = JSON.parse(document.getElementById('mf-tracks-data')?.textContent || '[]');
    const playlists = JSON.parse(document.getElementById('mf-playlists-data')?.textContent || '[]');
    const productPlayback = JSON.parse(document.getElementById('mf-product-playback-data')?.textContent || '[]');
    const trackPlayback = JSON.parse(document.getElementById('mf-track-playback-data')?.textContent || '[]');
    const backgroundMusic = JSON.parse(document.getElementById('mf-background-music-data')?.textContent || '[]');
    if (!products.length && !tracks.length) return;

    const selectedProducts = new Set();
    const selectedTracks = new Set();
    const language = document.getElementById('language-filter');
    const search = document.getElementById('mf-search');
    const categoryGrid = document.getElementById('category-grid');
    const trackGroups = document.getElementById('track-groups');
    const form = document.getElementById('playlist-form');
    const inputs = document.getElementById('selection-inputs');
    const summary = document.getElementById('selection-summary');
    const counter = document.getElementById('selection-count');
    const save = document.getElementById('save-playlist');
    const method = document.getElementById('playlist-method');
    const saveLabel = document.getElementById('save-label');
    const cancelEdit = document.getElementById('cancel-edit');
    const storeUrl = @json(route('account.mental-fitness-playlists.store'));
    const updateBase = @json(url('/my-account/mental-fitness-audio/playlists'));
    const voicePlayer = document.getElementById('mf-voice-player');
    const bgPlayer = document.getElementById('mf-bg-player');
    const playerPlay = document.getElementById('player-play');
    const playerPause = document.getElementById('player-pause');
    const playerStop = document.getElementById('player-stop');
    const playerPrev = document.getElementById('player-prev');
    const playerNext = document.getElementById('player-next');
    const playerSource = document.getElementById('player-source');
    const playerMessage = document.getElementById('player-message');
    const playerStatus = document.getElementById('player-status');
    const playerPosition = document.getElementById('player-position');
    const playerProgress = document.getElementById('player-progress');
    const playerQueueCount = document.getElementById('player-queue-count');
    const bgSelect = document.getElementById('background-music-track');
    const bgVolume = document.getElementById('background-music-volume');
    const voiceVolume = document.getElementById('voice-volume');
    let playQueue = [];
    let queueIndex = 0;
    let repeatIndex = 0;
    let stopped = true;
    let paused = false;
    let waitTimer = null;

    const esc = value => {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    const normalized = value => String(value || '').trim().toLowerCase();

    function visibleProducts() {
        const q = normalized(search.value);
        return products.filter(p =>
            p.language === language.value &&
            (!q || normalized(p.name).includes(q) || normalized(p.category).includes(q))
        );
    }

    function visibleTracks() {
        const q = normalized(search.value);
        return tracks.filter(t =>
            t.language === language.value &&
            (!q || normalized(t.name).includes(q) || normalized(t.category).includes(q))
        );
    }

    function renderCategories() {
        const list = visibleProducts();
        document.getElementById('no-categories').classList.toggle('d-none', list.length > 0);
        categoryGrid.innerHTML = list.map(p => `
            <div class="col-md-6">
                <div class="card h-100 category-card ${selectedProducts.has(p.id) ? 'selected' : ''}" data-product-id="${p.id}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">${esc(p.name)}</div>
                                <div class="small text-muted">${esc(p.category || '')}</div>
                            </div>
                            <i class="fas ${selectedProducts.has(p.id) ? 'fa-check-circle text-primary' : 'fa-circle-plus text-muted'} fa-lg"></i>
                        </div>
                        <div class="small mt-3 ${selectedProducts.has(p.id) ? 'text-primary fw-semibold' : 'text-muted'}">
                            ${selectedProducts.has(p.id) ? 'Whole category selected' : 'Select complete category'}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        categoryGrid.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', () => {
                const id = Number(card.dataset.productId);
                if (selectedProducts.has(id)) selectedProducts.delete(id);
                else selectedProducts.add(id);
                renderAll();
            });
        });
    }

    function renderTracks() {
        const list = visibleTracks();
        document.getElementById('no-tracks').classList.toggle('d-none', list.length > 0);

        const groups = {};
        list.forEach(track => {
            const key = track.category || 'Other';
            (groups[key] ||= []).push(track);
        });

        trackGroups.innerHTML = Object.entries(groups).map(([category, items]) => {
            const allSelected = items.length && items.every(t => selectedTracks.has(t.id));
            return `
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white track-group-title d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold">${esc(category)}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary select-track-group" data-category="${esc(category)}">
                            <i class="fas fa-check-double me-1"></i>${allSelected ? 'Clear category' : 'Select all'}
                        </button>
                    </div>
                    <div class="list-group list-group-flush">
                        ${items.map(track => `
                            <button type="button" class="list-group-item list-group-item-action track-row d-flex align-items-center gap-3 ${selectedTracks.has(track.id) ? 'selected' : ''}" data-track-id="${track.id}">
                                <i class="far ${selectedTracks.has(track.id) ? 'fa-check-square text-primary' : 'fa-square text-muted'}"></i>
                                <span class="flex-grow-1 text-start">
                                    <span class="d-block fw-semibold">${esc(track.name)}</span>
                                    <span class="small text-muted">${track.audio_count || 0} audio message${track.audio_count === 1 ? '' : 's'}</span>
                                </span>
                            </button>
                        `).join('')}
                    </div>
                </div>
            `;
        }).join('');

        trackGroups.querySelectorAll('.track-row').forEach(row => {
            row.addEventListener('click', () => {
                const id = Number(row.dataset.trackId);
                if (selectedTracks.has(id)) selectedTracks.delete(id);
                else selectedTracks.add(id);
                renderAll();
            });
        });

        trackGroups.querySelectorAll('.select-track-group').forEach(button => {
            button.addEventListener('click', () => {
                const category = button.dataset.category;
                const categoryTracks = visibleTracks().filter(t => t.category === category);
                const allSelected = categoryTracks.length && categoryTracks.every(t => selectedTracks.has(t.id));
                categoryTracks.forEach(t => allSelected ? selectedTracks.delete(t.id) : selectedTracks.add(t.id));
                renderAll();
            });
        });
    }

    function updateBuilder() {
        inputs.innerHTML = '';
        [...selectedProducts].forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'product_ids[]'; input.value = id;
            inputs.appendChild(input);
        });
        [...selectedTracks].forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'tts_track_ids[]'; input.value = id;
            inputs.appendChild(input);
        });

        const total = selectedProducts.size + selectedTracks.size;
        counter.textContent = total + ' selected';
        save.disabled = total === 0;

        const selectedProductNames = products.filter(p => selectedProducts.has(p.id)).map(p => p.name);
        const selectedTrackNames = tracks.filter(t => selectedTracks.has(t.id)).map(t => t.name);
        if (!total) {
            summary.innerHTML = '<div class="small text-muted">Nothing selected yet.</div>';
            return;
        }
        summary.innerHTML = `
            <div class="small fw-semibold mb-1">Current selection</div>
            <div class="small text-muted">${selectedProducts.size} complete categor${selectedProducts.size === 1 ? 'y' : 'ies'} · ${selectedTracks.size} individual track${selectedTracks.size === 1 ? '' : 's'}</div>
            <div class="small mt-2 text-truncate" title="${esc([...selectedProductNames, ...selectedTrackNames].join(', '))}">
                ${esc([...selectedProductNames, ...selectedTrackNames].slice(0,4).join(', '))}${total > 4 ? '…' : ''}
            </div>
        `;
    }

    function buildQueue() {
        const queue = [];

        productPlayback.forEach(product => {
            if (!selectedProducts.has(Number(product.id))) return;
            (product.audio_urls || []).forEach((url, index) => {
                if (!url) return;
                queue.push({
                    url,
                    source: product.name || product.category || 'Mental Fitness',
                    message: (product.category || product.name || 'Message') + ' #' + (index + 1)
                });
            });
        });

        trackPlayback.forEach(track => {
            if (!selectedTracks.has(Number(track.id))) return;
            (track.items || []).forEach((item, index) => {
                if (!item?.url) return;
                queue.push({
                    url: item.url,
                    source: track.name || track.category || 'Mental Fitness',
                    message: item.message || ((track.name || 'Track') + ' #' + (index + 1))
                });
            });
        });

        return queue;
    }

    function refreshPlayerAvailability() {
        const count = buildQueue().length;
        playerQueueCount.textContent = count + (count === 1 ? ' message' : ' messages');
        playerPlay.disabled = count === 0;
        if (stopped) {
            playerPrev.disabled = true;
            playerNext.disabled = count < 2;
        }
    }

    function updatePlayerUi() {
        const total = playQueue.length;
        const current = total ? playQueue[queueIndex] : null;
        playerPosition.textContent = total ? (queueIndex + 1) + ' / ' + total : '0 / 0';
        playerProgress.style.width = total ? (((queueIndex + 1) / total) * 100) + '%' : '0%';
        if (current) {
            playerSource.textContent = current.source || 'Mental Fitness';
            playerMessage.textContent = current.message || 'Playing message';
        }
        playerPrev.disabled = stopped || queueIndex <= 0;
        playerNext.disabled = stopped || queueIndex >= total - 1;
        playerPause.disabled = stopped;
        playerStop.disabled = stopped;
    }

    function startBackgroundMusic() {
        bgPlayer.pause();
        bgPlayer.removeAttribute('src');

        const selectedId = bgSelect.value;
        if (!selectedId) return;

        const track = backgroundMusic.find(item => String(item.id) === String(selectedId));
        if (!track?.stream_url) return;

        bgPlayer.src = track.stream_url;
        bgPlayer.volume = Number(bgVolume.value || 0.25);
        bgPlayer.loop = true;
        bgPlayer.play().catch(() => {});
    }

    function stopSession(showStopped = true) {
        stopped = true;
        paused = false;
        if (waitTimer) {
            clearTimeout(waitTimer);
            waitTimer = null;
        }
        voicePlayer.pause();
        voicePlayer.removeAttribute('src');
        bgPlayer.pause();
        bgPlayer.removeAttribute('src');
        repeatIndex = 0;
        if (showStopped) playerStatus.textContent = 'Stopped';
        playerPause.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        updatePlayerUi();
        refreshPlayerAvailability();
    }

    function scheduleNext(ms, callback) {
        if (stopped) return;
        playerStatus.textContent = ms > 0 ? 'Waiting…' : 'Playing';
        waitTimer = setTimeout(() => {
            waitTimer = null;
            if (!stopped && !paused) callback();
        }, Math.max(0, ms));
    }

    function playCurrentMessage() {
        if (stopped || !playQueue[queueIndex]) return;

        const current = playQueue[queueIndex];
        voicePlayer.src = current.url;
        voicePlayer.volume = Number(voiceVolume.value || 1);
        updatePlayerUi();
        playerStatus.textContent = repeatIndex > 0
            ? 'Playing repeat ' + (repeatIndex + 1)
            : 'Playing';

        voicePlayer.play().catch(() => {
            playerStatus.textContent = 'Could not play this message — skipping';
            scheduleNext(500, advanceQueue);
        });
    }

    function advanceQueue() {
        if (stopped) return;

        const repeatCount = Math.max(1, Number(document.getElementById('repeat-count').value || 1));
        const repeatDelay = Math.max(0, Number(document.getElementById('repeat-interval').value || 0)) * 1000;
        const messageDelay = Math.max(0, Number(document.getElementById('message-interval').value || 0)) * 1000;

        if (repeatIndex + 1 < repeatCount) {
            repeatIndex++;
            scheduleNext(repeatDelay, playCurrentMessage);
            return;
        }

        repeatIndex = 0;
        if (queueIndex + 1 < playQueue.length) {
            queueIndex++;
            scheduleNext(messageDelay, playCurrentMessage);
            return;
        }

        if (document.getElementById('loop-playlist').checked && playQueue.length) {
            queueIndex = 0;
            scheduleNext(messageDelay, playCurrentMessage);
            return;
        }

        playerStatus.textContent = 'Session complete';
        stopped = true;
        voicePlayer.pause();
        bgPlayer.pause();
        updatePlayerUi();
        refreshPlayerAvailability();
    }

    function startSession() {
        playQueue = buildQueue();
        if (!playQueue.length) return;

        if (waitTimer) clearTimeout(waitTimer);
        queueIndex = 0;
        repeatIndex = 0;
        stopped = false;
        paused = false;
        playerPause.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        startBackgroundMusic();
        updatePlayerUi();
        playCurrentMessage();
    }

    function togglePause() {
        if (stopped) return;

        if (!paused) {
            paused = true;
            if (waitTimer) {
                clearTimeout(waitTimer);
                waitTimer = null;
            }
            voicePlayer.pause();
            bgPlayer.pause();
            playerStatus.textContent = 'Paused';
            playerPause.innerHTML = '<i class="fas fa-play me-1"></i>Resume';
            return;
        }

        paused = false;
        playerPause.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        if (bgPlayer.src) bgPlayer.play().catch(() => {});
        if (voicePlayer.src && voicePlayer.currentTime > 0 && !voicePlayer.ended) {
            voicePlayer.play().catch(() => {});
            playerStatus.textContent = 'Playing';
        } else {
            playCurrentMessage();
        }
    }

    function skipTo(index) {
        if (stopped || !playQueue.length) return;
        if (waitTimer) clearTimeout(waitTimer);
        queueIndex = Math.max(0, Math.min(playQueue.length - 1, index));
        repeatIndex = 0;
        paused = false;
        voicePlayer.pause();
        playCurrentMessage();
    }

    function renderAll() {
        renderCategories();
        renderTracks();
        updateBuilder();
        refreshPlayerAvailability();
    }

    function resetEditor() {
        selectedProducts.clear();
        selectedTracks.clear();
        form.action = storeUrl;
        method.value = '';
        document.getElementById('playlist-name').value = '';
        document.getElementById('playlist-description').value = '';
        document.getElementById('message-interval').value = 60;
        document.getElementById('repeat-interval').value = 2;
        document.getElementById('repeat-count').value = 1;
        document.getElementById('loop-playlist').checked = false;
        bgSelect.value = '';
        bgVolume.value = 0.25;
        voiceVolume.value = 1;
        stopSession(false);
        saveLabel.textContent = 'Save Playlist';
        cancelEdit.classList.add('d-none');
        renderAll();
    }

    function loadPlaylist(id) {
        const pl = playlists.find(p => Number(p.id) === Number(id));
        if (!pl) return;
        selectedProducts.clear();
        selectedTracks.clear();
        (pl.product_ids || []).forEach(id => selectedProducts.add(Number(id)));
        (pl.tts_track_ids || []).forEach(id => selectedTracks.add(Number(id)));

        form.action = updateBase + '/' + pl.id;
        method.value = 'PUT';
        document.getElementById('playlist-name').value = pl.name || '';
        document.getElementById('playlist-description').value = pl.description || '';
        document.getElementById('message-interval').value = pl.playback_config?.message_interval_seconds ?? 60;
        document.getElementById('repeat-interval').value = pl.playback_config?.repeat_message_interval_seconds ?? 2;
        document.getElementById('repeat-count').value = pl.playback_config?.repeat_count ?? 1;
        document.getElementById('loop-playlist').checked = !!pl.playback_config?.loop_playlist;
        bgSelect.value = pl.background_music?.track_id || '';
        bgVolume.value = pl.background_music?.volume ?? 0.25;
        voiceVolume.value = pl.voice?.volume ?? 1;
        stopSession(false);
        saveLabel.textContent = 'Update Playlist';
        cancelEdit.classList.remove('d-none');

        const firstProduct = products.find(p => selectedProducts.has(Number(p.id)));
        const firstTrack = tracks.find(t => selectedTracks.has(Number(t.id)));
        const targetLanguage = firstProduct?.language || firstTrack?.language;
        if (targetLanguage && [...language.options].some(o => o.value === targetLanguage)) {
            language.value = targetLanguage;
        }

        renderAll();
        window.scrollTo({top: document.getElementById('mf-audio-builder').offsetTop - 90, behavior:'smooth'});
    }

    voicePlayer.addEventListener('ended', advanceQueue);
    voicePlayer.addEventListener('error', () => {
        if (!stopped) {
            playerStatus.textContent = 'Audio unavailable — skipping';
            scheduleNext(500, advanceQueue);
        }
    });

    playerPlay.addEventListener('click', startSession);
    playerPause.addEventListener('click', togglePause);
    playerStop.addEventListener('click', () => stopSession(true));
    playerPrev.addEventListener('click', () => skipTo(queueIndex - 1));
    playerNext.addEventListener('click', () => skipTo(queueIndex + 1));

    voiceVolume.addEventListener('input', () => {
        voicePlayer.volume = Number(voiceVolume.value || 1);
    });
    bgVolume.addEventListener('input', () => {
        bgPlayer.volume = Number(bgVolume.value || 0.25);
    });
    bgSelect.addEventListener('change', () => {
        if (!stopped) startBackgroundMusic();
    });

    language.addEventListener('change', renderAll);
    search.addEventListener('input', renderAll);
    document.getElementById('new-playlist-btn').addEventListener('click', resetEditor);
    cancelEdit.addEventListener('click', resetEditor);
    document.querySelectorAll('.load-playlist').forEach(button => {
        button.addEventListener('click', () => loadPlaylist(button.dataset.playlistId));
    });
    window.addEventListener('beforeunload', () => stopSession(false));

    renderAll();
});
</script>
@endsection

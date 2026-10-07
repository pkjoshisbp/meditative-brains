@extends('account.layout')
@section('title', 'Daily Nudges')

@section('account-content')
<script type="application/json" id="daily-nudge-categories">@json($categories)</script>
<script type="application/json" id="daily-nudge-playlists">@json($playlists)</script>
<script type="application/json" id="daily-nudge-programs">@json($programs)</script>
<script type="application/json" id="daily-nudge-category-playback">@json($categoryPlayback)</script>
<script type="application/json" id="daily-nudge-playlist-playback">@json($playlistPlayback)</script>

<div id="daily-nudges-page">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h2 class="fw-bold mb-1">Daily Nudges</h2>
            <p class="text-muted mb-0">Build your day with categories or saved Mental Fitness playlists, then optionally schedule it.</p>
        </div>
        <button type="button" class="btn btn-primary" id="new-program">
            <i class="fas fa-plus me-1"></i>Create Daily Nudge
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

    <div class="card border-0 shadow-sm mb-4 d-none" id="program-editor-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold" id="editor-title">New Daily Nudge</span>
            <button type="button" class="btn-close" id="close-editor" aria-label="Close"></button>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('account.daily-nudges.store') }}" id="program-form">
                @csrf
                <input type="hidden" name="_method" id="program-method">
                <input type="hidden" name="repeat_daily" id="repeat-daily-hidden" value="1">
                <input type="hidden" name="is_enabled" id="enabled-hidden" value="0">
                <div id="blocks-inputs"></div>

                <div class="row g-3 mb-4">
                    <div class="col-lg-6">
                        <label class="form-label fw-semibold">Program name</label>
                        <input class="form-control" name="name" id="program-name" maxlength="120" value="My Daily Nudges" required>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label fw-semibold">Start time</label>
                        <input type="time" class="form-control" name="starts_at" id="program-start" value="08:00">
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label fw-semibold">Timezone</label>
                        <select class="form-select" name="timezone" id="program-timezone" required>
                            @foreach($timezones as $timezone)
                                <option value="{{ $timezone }}" @selected($timezone === 'Asia/Kolkata')>{{ $timezone }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="card bg-light border mb-4">
                    <div class="card-body">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enable-schedule">
                                    <label class="form-check-label fw-semibold" for="enable-schedule">Enable schedule</label>
                                </div>
                                <div class="small text-muted">Optional — programs can remain saved without being active.</div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="repeat-daily" checked>
                                    <label class="form-check-label fw-semibold" for="repeat-daily">Repeat daily</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                    <div>
                        <h3 class="h5 fw-bold mb-1">Program blocks</h3>
                        <div class="small text-muted"><span id="total-duration">0 min</span> total · use arrows to reorder</div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="add-category">
                            <i class="fas fa-layer-group me-1"></i>Add category
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="add-playlist">
                            <i class="fas fa-list me-1"></i>Add playlist
                        </button>
                        <a href="{{ route('account.mental-fitness-audio') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-plus me-1"></i>Create playlist
                        </a>
                    </div>
                </div>

                <div id="blocks-list"></div>
                <div class="alert alert-light border text-center text-muted" id="empty-blocks">
                    Add at least one category or saved playlist.
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn btn-outline-secondary" id="cancel-program">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="save-program" disabled>
                        <i class="fas fa-save me-1"></i><span id="save-program-label">Create program</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4 d-none" id="daily-player-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-semibold"><i class="fas fa-play-circle me-2 text-primary"></i>Daily Nudge Player</span>
            <span class="small text-muted" id="daily-player-block">No block playing</span>
        </div>
        <div class="card-body">
            <audio id="daily-voice-player" preload="auto" data-mf-eq></audio>
            <audio id="daily-bg-player" preload="auto" loop data-mf-eq></audio>

            <div class="mb-3">
                <div class="small text-uppercase text-muted fw-semibold mb-1" id="daily-player-source">Ready</div>
                <div class="fw-semibold" id="daily-player-message">Choose Play now on a program or block.</div>
            </div>

            <div class="progress mb-2" style="height:6px;">
                <div class="progress-bar" id="daily-player-progress" style="width:0%"></div>
            </div>
            <div class="d-flex justify-content-between small text-muted mb-3">
                <span id="daily-player-position">0 / 0</span>
                <span id="daily-player-status">Stopped</span>
            </div>

            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-secondary" id="daily-player-prev" disabled>
                    <i class="fas fa-step-backward me-1"></i>Previous block
                </button>
                <button type="button" class="btn btn-outline-secondary" id="daily-player-pause" disabled>
                    <i class="fas fa-pause me-1"></i>Pause
                </button>
                <button type="button" class="btn btn-outline-secondary" id="daily-player-next" disabled>
                    Next block<i class="fas fa-step-forward ms-1"></i>
                </button>
                <button type="button" class="btn btn-outline-danger" id="daily-player-stop" disabled>
                    <i class="fas fa-stop me-1"></i>Stop
                </button>
            </div>
        </div>
    </div>

    @if($programs->isEmpty())
        <div class="card border-0 shadow-sm" id="empty-programs">
            <div class="card-body text-center py-5">
                <i class="fas fa-bell fa-3x text-muted mb-3"></i>
                <h4 class="fw-bold">Build your day, one nudge at a time</h4>
                <p class="text-muted">Choose categories or playlists, then set an optional daily schedule.</p>
                <button type="button" class="btn btn-primary" onclick="document.getElementById('new-program').click()">
                    <i class="fas fa-plus me-1"></i>Create Daily Nudge
                </button>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($programs as $program)
                <div class="col-xl-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <h5 class="fw-bold mb-1">{{ $program['name'] }}</h5>
                                    <div class="d-flex gap-2 flex-wrap small text-muted">
                                        <span><i class="fas fa-clock me-1"></i>{{ $program['starts_at'] ?: 'No start time' }}</span>
                                        <span><i class="fas fa-globe me-1"></i>{{ $program['timezone'] }}</span>
                                        <span><i class="fas fa-hourglass-half me-1"></i>{{ $program['total_duration_minutes'] }} min</span>
                                        <span><i class="fas fa-layer-group me-1"></i>{{ count($program['blocks']) }} blocks</span>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('account.daily-nudges.toggle', $program['id']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_enabled" value="{{ $program['is_enabled'] ? 0 : 1 }}">
                                    <button class="btn btn-sm {{ $program['is_enabled'] ? 'btn-success' : 'btn-outline-secondary' }}">
                                        <i class="fas {{ $program['is_enabled'] ? 'fa-bell' : 'fa-bell-slash' }} me-1"></i>
                                        {{ $program['is_enabled'] ? 'Enabled' : 'Paused' }}
                                    </button>
                                </form>
                            </div>

                            <div class="mt-3 small">
                                <span class="badge bg-light text-dark border">
                                    {{ $program['repeat_daily'] ? 'Repeats daily' : 'One-time program' }}
                                </span>
                            </div>

                            <div class="mt-3">
                                @foreach($program['blocks'] as $index => $block)
                                    <div class="d-flex align-items-center gap-2 py-1 small">
                                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none play-saved-block"
                                            data-program-id="{{ $program['id'] }}" data-block-index="{{ $index }}" title="Play this block now">
                                            <i class="fas fa-play-circle"></i>
                                        </button>
                                        <span class="badge rounded-pill bg-primary">{{ $index + 1 }}</span>
                                        <span class="fw-semibold">{{ $block['name'] }}</span>
                                        <span class="text-muted">· {{ $block['duration_minutes'] }} min</span>
                                        @if($block['type'] === 'category')
                                            <span class="text-muted">· every {{ $block['interval_minutes'] }} min</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex gap-2 mt-4">
                                <button type="button" class="btn btn-sm btn-primary flex-fill play-program" data-program-id="{{ $program['id'] }}">
                                    <i class="fas fa-play me-1"></i>Play now
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary flex-fill edit-program" data-program-id="{{ $program['id'] }}">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </button>
                                <form method="POST" action="{{ route('account.daily-nudges.delete', $program['id']) }}" onsubmit="return confirm('Delete this Daily Nudge program?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<style>
#daily-nudges-page .nudge-block { border-left:4px solid var(--bs-primary); }
#daily-nudges-page .block-number { width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:50%; background:var(--bs-primary); color:#fff; font-weight:700; flex:0 0 34px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const categories = JSON.parse(document.getElementById('daily-nudge-categories')?.textContent || '[]');
    const playlists = JSON.parse(document.getElementById('daily-nudge-playlists')?.textContent || '[]');
    const programs = JSON.parse(document.getElementById('daily-nudge-programs')?.textContent || '[]');
    const categoryPlayback = JSON.parse(document.getElementById('daily-nudge-category-playback')?.textContent || '{}');
    const playlistPlayback = JSON.parse(document.getElementById('daily-nudge-playlist-playback')?.textContent || '{}');

    const editor = document.getElementById('program-editor-card');
    const form = document.getElementById('program-form');
    const method = document.getElementById('program-method');
    const blocksInputs = document.getElementById('blocks-inputs');
    const blocksList = document.getElementById('blocks-list');
    const emptyBlocks = document.getElementById('empty-blocks');
    const totalDuration = document.getElementById('total-duration');
    const saveButton = document.getElementById('save-program');
    const saveLabel = document.getElementById('save-program-label');
    const enableSchedule = document.getElementById('enable-schedule');
    const repeatDaily = document.getElementById('repeat-daily');
    const repeatHidden = document.getElementById('repeat-daily-hidden');
    const enabledHidden = document.getElementById('enabled-hidden');
    const storeUrl = @json(route('account.daily-nudges.store'));
    const updateBase = @json(url('/my-account/daily-nudges'));
    const playerCard = document.getElementById('daily-player-card');
    const voicePlayer = document.getElementById('daily-voice-player');
    const bgPlayer = document.getElementById('daily-bg-player');
    const playerBlock = document.getElementById('daily-player-block');
    const playerSource = document.getElementById('daily-player-source');
    const playerMessage = document.getElementById('daily-player-message');
    const playerStatus = document.getElementById('daily-player-status');
    const playerPosition = document.getElementById('daily-player-position');
    const playerProgress = document.getElementById('daily-player-progress');
    const playerPrev = document.getElementById('daily-player-prev');
    const playerPause = document.getElementById('daily-player-pause');
    const playerNext = document.getElementById('daily-player-next');
    const playerStop = document.getElementById('daily-player-stop');
    let blocks = [];
    let sessionBlocks = [];
    let activeBlockIndex = 0;
    let blockQueue = [];
    let messageIndex = 0;
    let repeatIndex = 0;
    let blockDeadline = 0;
    let blockRemainingMs = 0;
    let blockTimer = null;
    let waitTimer = null;
    let sessionStopped = true;
    let sessionPaused = false;

    const esc = value => {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    function durationLabel(minutes) {
        minutes = Number(minutes || 0);
        if (minutes < 60) return minutes + ' min';
        const h = Math.floor(minutes / 60), m = minutes % 60;
        return m ? h + ' hr ' + m + ' min' : h + ' hr';
    }

    function syncBooleans() {
        repeatHidden.value = repeatDaily.checked ? '1' : '0';
        enabledHidden.value = enableSchedule.checked ? '1' : '0';
        const muted = !enableSchedule.checked;
        document.getElementById('program-start').classList.toggle('text-muted', muted);
        document.getElementById('program-timezone').classList.toggle('text-muted', muted);
    }

    function renderBlocks() {
        blocksInputs.innerHTML = '';
        blocksList.innerHTML = '';

        blocks.forEach((block, index) => {
            const fields = {
                type: block.type,
                duration_minutes: block.duration_minutes
            };
            if (block.type === 'playlist') {
                fields.mental_fitness_playlist_id = block.mental_fitness_playlist_id;
            } else {
                fields.tts_audio_product_id = block.tts_audio_product_id;
                fields.interval_minutes = block.interval_minutes;
                fields.playback_order = block.playback_order;
                fields.loop_after_exhaustion = block.loop_after_exhaustion ? 1 : 0;
            }

            Object.entries(fields).forEach(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `blocks[${index}][${key}]`;
                input.value = value ?? '';
                blocksInputs.appendChild(input);
            });

            const wrapper = document.createElement('div');
            wrapper.className = 'card nudge-block mb-2';
            wrapper.innerHTML = `
                <div class="card-body py-3">
                    <div class="d-flex gap-3 align-items-start">
                        <span class="block-number">${index + 1}</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">${esc(block.name)}</div>
                            <div class="small text-muted">
                                ${block.type === 'playlist'
                                    ? durationLabel(block.duration_minutes) + ' · Playlist settings apply'
                                    : durationLabel(block.duration_minutes) + ' · every ' + durationLabel(block.interval_minutes) + ' · ' + (block.playback_order === 'sequential' ? 'Sequential' : 'Shuffled') + (block.loop_after_exhaustion ? ' · loops' : '')}
                            </div>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-primary play-block" data-index="${index}" title="Play this block"><i class="fas fa-play"></i></button>
                            <button type="button" class="btn btn-outline-secondary move-up" data-index="${index}" title="Move up" ${index === 0 ? 'disabled' : ''}><i class="fas fa-arrow-up"></i></button>
                            <button type="button" class="btn btn-outline-secondary move-down" data-index="${index}" title="Move down" ${index === blocks.length - 1 ? 'disabled' : ''}><i class="fas fa-arrow-down"></i></button>
                            <button type="button" class="btn btn-outline-primary edit-block" data-index="${index}" title="Edit"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn btn-outline-danger remove-block" data-index="${index}" title="Remove"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>
            `;
            blocksList.appendChild(wrapper);
        });

        blocksList.querySelectorAll('.play-block').forEach(btn => btn.addEventListener('click', () => {
            const block = blocks[Number(btn.dataset.index)];
            if (block) startDailySession([block]);
        }));
        blocksList.querySelectorAll('.move-up').forEach(btn => btn.addEventListener('click', () => moveBlock(Number(btn.dataset.index), -1)));
        blocksList.querySelectorAll('.move-down').forEach(btn => btn.addEventListener('click', () => moveBlock(Number(btn.dataset.index), 1)));
        blocksList.querySelectorAll('.remove-block').forEach(btn => btn.addEventListener('click', () => {
            blocks.splice(Number(btn.dataset.index), 1); renderBlocks();
        }));
        blocksList.querySelectorAll('.edit-block').forEach(btn => btn.addEventListener('click', () => editBlock(Number(btn.dataset.index))));

        const total = blocks.reduce((sum, block) => sum + Number(block.duration_minutes || 0), 0);
        totalDuration.textContent = durationLabel(total);
        totalDuration.classList.toggle('text-danger', total > 1440);
        emptyBlocks.classList.toggle('d-none', blocks.length > 0);
        saveButton.disabled = blocks.length === 0 || total > 1440;
    }

    function moveBlock(index, delta) {
        const target = index + delta;
        if (target < 0 || target >= blocks.length) return;
        [blocks[index], blocks[target]] = [blocks[target], blocks[index]];
        renderBlocks();
    }

    function chooseFrom(title, items, label, detail) {
        if (!items.length) {
            alert('No available ' + title.toLowerCase() + '.');
            return null;
        }
        const choices = items.map((item, i) => `${i + 1}. ${label(item)}${detail(item) ? ' — ' + detail(item) : ''}`).join('\n');
        const value = prompt(title + '\n\n' + choices + '\n\nEnter number:');
        const index = Number(value) - 1;
        return Number.isInteger(index) && items[index] ? items[index] : null;
    }

    function addCategory() {
        const item = chooseFrom('Choose a category', categories,
            x => x.name,
            x => (x.language || '') + ' · ' + (x.message_count || 0) + ' messages');
        if (!item) return;

        const duration = Number(prompt('Block duration in minutes:', '60'));
        if (!duration || duration < 1 || duration > 1440) return;
        const interval = Number(prompt('Play a message every how many minutes?', '15'));
        if (!interval || interval < 1 || interval > 1440) return;
        const sequential = confirm('Use sequential order?\nOK = Sequential, Cancel = Shuffled');
        const loop = confirm('Loop after all messages if block time remains?');

        blocks.push({
            type:'category',
            tts_audio_product_id:item.id,
            name:item.name,
            duration_minutes:duration,
            interval_minutes:interval,
            playback_order:sequential ? 'sequential' : 'shuffled',
            loop_after_exhaustion:loop
        });
        renderBlocks();
    }

    function addPlaylist() {
        const item = chooseFrom('Choose a playlist', playlists,
            x => x.name + (x.is_ready_made ? ' (Ready-made)' : ''),
            x => (x.products?.length || 0) + ' categories · ' + (x.tts_tracks?.length || 0) + ' tracks');
        if (!item) return;

        const duration = Number(prompt('Block duration in minutes:', String(item.daily_nudge_defaults?.duration_minutes || 60)));
        if (!duration || duration < 1 || duration > 1440) return;

        blocks.push({
            type:'playlist',
            mental_fitness_playlist_id:item.id,
            name:item.name,
            duration_minutes:duration
        });
        renderBlocks();
    }

    function editBlock(index) {
        const block = blocks[index];
        if (!block) return;

        const duration = Number(prompt('Block duration in minutes:', String(block.duration_minutes)));
        if (!duration || duration < 1 || duration > 1440) return;
        block.duration_minutes = duration;

        if (block.type === 'category') {
            const interval = Number(prompt('Play every how many minutes?', String(block.interval_minutes)));
            if (!interval || interval < 1 || interval > 1440) return;
            block.interval_minutes = interval;
            block.playback_order = confirm('Use sequential order?\nOK = Sequential, Cancel = Shuffled') ? 'sequential' : 'shuffled';
            block.loop_after_exhaustion = confirm('Loop after all messages if block time remains?');
        }
        renderBlocks();
    }

    function clearPlaybackTimers() {
        if (blockTimer) clearTimeout(blockTimer);
        if (waitTimer) clearTimeout(waitTimer);
        blockTimer = null;
        waitTimer = null;
    }

    function shuffle(items) {
        const copy = [...items];
        for (let i = copy.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    }

    function blockPlayback(block) {
        if (block.type === 'playlist') {
            const playlist = playlistPlayback[String(block.mental_fitness_playlist_id)] || null;
            if (!playlist) return {items:[], config:{}};
            return {
                items: [...(playlist.items || [])],
                config: {
                    repeatCount: Math.max(1, Number(playlist.playback_config?.repeat_count || 1)),
                    repeatDelayMs: Math.max(0, Number(playlist.playback_config?.repeat_message_interval_seconds || 0)) * 1000,
                    messageDelayMs: Math.max(0, Number(playlist.playback_config?.message_interval_seconds || 0)) * 1000,
                    loop: !!playlist.playback_config?.loop_playlist,
                    voiceVolume: Number(playlist.voice?.volume ?? 1),
                    background: playlist.background_music || null
                }
            };
        }

        const category = categoryPlayback[String(block.tts_audio_product_id)] || null;
        if (!category) return {items:[], config:{}};
        let items = (category.audio_urls || []).map((url, index) => ({
            url,
            source: category.name || block.name || 'Daily Nudge',
            message: (category.name || block.name || 'Message') + ' #' + (index + 1)
        }));
        if (block.playback_order === 'shuffled') items = shuffle(items);

        return {
            items,
            config: {
                repeatCount: 1,
                repeatDelayMs: 0,
                messageDelayMs: Math.max(1, Number(block.interval_minutes || 15)) * 60000,
                loop: block.loop_after_exhaustion !== false,
                voiceVolume: 1,
                background: null
            }
        };
    }

    function startPlaylistBackground(config) {
        bgPlayer.pause();
        bgPlayer.removeAttribute('src');
        const bg = config?.background;
        const url = bg?.track?.stream_url || bg?.track?.url || bg?.stream_url || null;
        if (!url || !bg?.track_id) return;
        bgPlayer.src = url;
        bgPlayer.volume = Math.max(0, Math.min(1, Number(bg.volume ?? 0.25)));
        bgPlayer.loop = bg.loop !== false;
        bgPlayer.play().catch(() => {});
    }

    function refreshDailyPlayer() {
        const block = sessionBlocks[activeBlockIndex] || null;
        playerBlock.textContent = block
            ? 'Block ' + (activeBlockIndex + 1) + ' of ' + sessionBlocks.length + ' · ' + block.name
            : 'No block playing';
        playerPosition.textContent = sessionBlocks.length
            ? (activeBlockIndex + 1) + ' / ' + sessionBlocks.length
            : '0 / 0';
        playerProgress.style.width = sessionBlocks.length
            ? (((activeBlockIndex + 1) / sessionBlocks.length) * 100) + '%'
            : '0%';
        playerPrev.disabled = sessionStopped || activeBlockIndex <= 0;
        playerNext.disabled = sessionStopped || activeBlockIndex >= sessionBlocks.length - 1;
        playerPause.disabled = sessionStopped;
        playerStop.disabled = sessionStopped;
    }

    function stopDailySession(message = 'Stopped') {
        sessionStopped = true;
        sessionPaused = false;
        clearPlaybackTimers();
        voicePlayer.pause();
        voicePlayer.removeAttribute('src');
        bgPlayer.pause();
        bgPlayer.removeAttribute('src');
        repeatIndex = 0;
        blockQueue = [];
        playerStatus.textContent = message;
        playerPause.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        refreshDailyPlayer();
    }

    function scheduleDailyWait(ms, callback) {
        if (sessionStopped || sessionPaused) return;
        playerStatus.textContent = ms > 0 ? 'Waiting for next nudge…' : 'Playing';
        waitTimer = setTimeout(() => {
            waitTimer = null;
            if (!sessionStopped && !sessionPaused) callback();
        }, Math.max(0, ms));
    }

    function playDailyMessage() {
        if (sessionStopped || sessionPaused || !blockQueue[messageIndex]) return;
        const block = sessionBlocks[activeBlockIndex];
        const playback = blockPlayback(block);
        const item = blockQueue[messageIndex];

        voicePlayer.src = item.url;
        voicePlayer.volume = Math.max(0, Math.min(1, Number(playback.config.voiceVolume ?? 1)));
        playerSource.textContent = item.source || block.name || 'Daily Nudge';
        playerMessage.textContent = item.message || 'Playing message';
        playerStatus.textContent = repeatIndex > 0 ? 'Playing repeat ' + (repeatIndex + 1) : 'Playing';
        voicePlayer.play().catch(() => {
            playerStatus.textContent = 'Audio unavailable — skipping';
            scheduleDailyWait(500, advanceDailyMessage);
        });
    }

    function advanceDailyMessage() {
        if (sessionStopped || sessionPaused) return;
        if (Date.now() >= blockDeadline) {
            advanceDailyBlock();
            return;
        }

        const block = sessionBlocks[activeBlockIndex];
        const playback = blockPlayback(block);
        const cfg = playback.config;

        if (repeatIndex + 1 < (cfg.repeatCount || 1)) {
            repeatIndex++;
            scheduleDailyWait(cfg.repeatDelayMs || 0, playDailyMessage);
            return;
        }

        repeatIndex = 0;
        if (messageIndex + 1 < blockQueue.length) {
            messageIndex++;
            scheduleDailyWait(cfg.messageDelayMs || 0, playDailyMessage);
            return;
        }

        if (cfg.loop && blockQueue.length) {
            messageIndex = 0;
            if (block.type === 'category' && block.playback_order === 'shuffled') {
                blockQueue = shuffle(blockQueue);
            }
            scheduleDailyWait(cfg.messageDelayMs || 0, playDailyMessage);
            return;
        }

        advanceDailyBlock();
    }

    function startDailyBlock(index) {
        clearPlaybackTimers();
        voicePlayer.pause();
        bgPlayer.pause();

        if (index < 0 || index >= sessionBlocks.length) {
            stopDailySession('Session complete');
            return;
        }

        activeBlockIndex = index;
        messageIndex = 0;
        repeatIndex = 0;
        const block = sessionBlocks[activeBlockIndex];
        const playback = blockPlayback(block);
        blockQueue = [...(playback.items || [])];

        if (!blockQueue.length) {
            playerStatus.textContent = 'No playable audio in this block — skipping';
            scheduleDailyWait(500, advanceDailyBlock);
            return;
        }

        const durationMs = Math.max(1, Number(block.duration_minutes || 1)) * 60000;
        blockDeadline = Date.now() + durationMs;
        blockRemainingMs = durationMs;
        blockTimer = setTimeout(() => advanceDailyBlock(), durationMs);

        startPlaylistBackground(playback.config);
        refreshDailyPlayer();
        playDailyMessage();
    }

    function advanceDailyBlock() {
        if (sessionStopped) return;
        startDailyBlock(activeBlockIndex + 1);
    }

    function startDailySession(programBlocks) {
        if (!Array.isArray(programBlocks) || !programBlocks.length) return;
        stopDailySession('');
        sessionBlocks = JSON.parse(JSON.stringify(programBlocks));
        sessionStopped = false;
        sessionPaused = false;
        playerCard.classList.remove('d-none');
        playerPause.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        startDailyBlock(0);
        playerCard.scrollIntoView({behavior:'smooth', block:'center'});
    }

    function toggleDailyPause() {
        if (sessionStopped) return;

        if (!sessionPaused) {
            sessionPaused = true;
            blockRemainingMs = Math.max(0, blockDeadline - Date.now());
            clearPlaybackTimers();
            voicePlayer.pause();
            bgPlayer.pause();
            playerStatus.textContent = 'Paused';
            playerPause.innerHTML = '<i class="fas fa-play me-1"></i>Resume';
            return;
        }

        sessionPaused = false;
        blockDeadline = Date.now() + Math.max(1, blockRemainingMs);
        blockTimer = setTimeout(() => advanceDailyBlock(), Math.max(1, blockRemainingMs));
        playerPause.innerHTML = '<i class="fas fa-pause me-1"></i>Pause';
        if (bgPlayer.src) bgPlayer.play().catch(() => {});
        if (voicePlayer.src && voicePlayer.currentTime > 0 && !voicePlayer.ended) {
            voicePlayer.play().catch(() => {});
            playerStatus.textContent = 'Playing';
        } else {
            playDailyMessage();
        }
    }

    function openEditor(program = null) {
        form.action = program ? updateBase + '/' + program.id : storeUrl;
        method.value = program ? 'PUT' : '';
        document.getElementById('editor-title').textContent = program ? 'Edit Daily Nudge' : 'New Daily Nudge';
        saveLabel.textContent = program ? 'Save changes' : 'Create program';
        document.getElementById('program-name').value = program?.name || 'My Daily Nudges';
        document.getElementById('program-start').value = program?.starts_at || '08:00';
        document.getElementById('program-timezone').value = program?.timezone || 'Asia/Kolkata';
        repeatDaily.checked = program ? !!program.repeat_daily : true;
        enableSchedule.checked = program ? !!program.is_enabled : false;
        blocks = program ? JSON.parse(JSON.stringify(program.blocks || [])) : [];
        syncBooleans();
        renderBlocks();
        editor.classList.remove('d-none');
        editor.scrollIntoView({behavior:'smooth', block:'start'});
    }

    function closeEditor() {
        editor.classList.add('d-none');
        blocks = [];
        renderBlocks();
    }

    document.getElementById('new-program').addEventListener('click', () => openEditor());
    document.getElementById('close-editor').addEventListener('click', closeEditor);
    document.getElementById('cancel-program').addEventListener('click', closeEditor);
    document.getElementById('add-category').addEventListener('click', addCategory);
    document.getElementById('add-playlist').addEventListener('click', addPlaylist);
    enableSchedule.addEventListener('change', syncBooleans);
    repeatDaily.addEventListener('change', syncBooleans);

    voicePlayer.addEventListener('ended', advanceDailyMessage);
    voicePlayer.addEventListener('error', () => {
        if (!sessionStopped) {
            playerStatus.textContent = 'Audio unavailable — skipping';
            scheduleDailyWait(500, advanceDailyMessage);
        }
    });

    playerPause.addEventListener('click', toggleDailyPause);
    playerStop.addEventListener('click', () => stopDailySession('Stopped'));
    playerPrev.addEventListener('click', () => {
        if (!sessionStopped && activeBlockIndex > 0) startDailyBlock(activeBlockIndex - 1);
    });
    playerNext.addEventListener('click', () => {
        if (!sessionStopped && activeBlockIndex < sessionBlocks.length - 1) startDailyBlock(activeBlockIndex + 1);
    });

    document.querySelectorAll('.play-program').forEach(button => {
        button.addEventListener('click', () => {
            const program = programs.find(p => Number(p.id) === Number(button.dataset.programId));
            if (program?.blocks?.length) startDailySession(program.blocks);
        });
    });

    document.querySelectorAll('.play-saved-block').forEach(button => {
        button.addEventListener('click', () => {
            const program = programs.find(p => Number(p.id) === Number(button.dataset.programId));
            const block = program?.blocks?.[Number(button.dataset.blockIndex)];
            if (block) startDailySession([block]);
        });
    });

    document.querySelectorAll('.edit-program').forEach(button => {
        button.addEventListener('click', () => {
            const program = programs.find(p => Number(p.id) === Number(button.dataset.programId));
            if (program) openEditor(program);
        });
    });

    window.addEventListener('beforeunload', () => stopDailySession(''));

    syncBooleans();
    renderBlocks();
});
</script>
@endsection

@extends('account.layout')
@section('title', 'Listen — ' . $audiobook->book_title)

@section('account-content')
@php
    $chapterData = $chapters->values();
    $resumeKey = 'mentalfitness:audiobook:' . $audiobook->id . ':progress';
@endphp

<script type="application/json" id="audiobook-chapters-data">@json($chapterData)</script>
<div class="audiobook-listener" id="audiobook-listener"
     data-resume-key="{{ $resumeKey }}">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <a href="{{ route('account.library') }}" class="small text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i>My Library
            </a>
            <h2 class="fw-bold mt-2 mb-1">{{ $audiobook->book_title }}</h2>
            <div class="text-muted">
                @if($audiobook->book_author)
                    {{ $audiobook->book_author }}
                @endif
                @if($audiobook->language)
                    <span class="ms-2 badge bg-light text-dark border">{{ $audiobook->language }}</span>
                @endif
                @if($audiobook->speakerDisplayName())
                    <span class="ms-1 badge bg-light text-dark border">{{ $audiobook->speakerDisplayName() }}</span>
                @endif
            </div>
        </div>
        <div class="text-muted small">{{ $chapterData->count() }} playable chapters</div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card border-0 shadow-sm overflow-hidden">
                <div class="card-body p-4 p-lg-5">
                    <div class="text-uppercase text-muted small fw-semibold mb-2" id="chapter-kicker">Chapter</div>
                    <h3 class="h4 fw-bold mb-4" id="current-title">Choose a chapter</h3>

                    <audio id="book-audio" preload="metadata" playsinline data-mf-eq></audio>

                    <div class="mb-2">
                        <input id="seek" type="range" class="form-range" min="0" max="1000" value="0" aria-label="Seek audiobook">
                    </div>
                    <div class="d-flex justify-content-between small text-muted mb-4">
                        <span id="elapsed">0:00</span>
                        <span id="duration">0:00</span>
                    </div>

                    <div class="d-flex justify-content-center align-items-center gap-2 gap-md-3 mb-4">
                        <button type="button" class="btn btn-outline-secondary rounded-circle player-round" id="prev-chapter" title="Previous chapter">
                            <i class="fas fa-step-backward"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary rounded-circle player-round" id="back-15" title="Back 15 seconds">
                            <i class="fas fa-undo-alt"></i><span class="skip-label">15</span>
                        </button>
                        <button type="button" class="btn btn-primary rounded-circle player-main" id="play-pause" title="Play">
                            <i class="fas fa-play" id="play-icon"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary rounded-circle player-round" id="forward-15" title="Forward 15 seconds">
                            <i class="fas fa-redo-alt"></i><span class="skip-label">15</span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary rounded-circle player-round" id="next-chapter" title="Next chapter">
                            <i class="fas fa-step-forward"></i>
                        </button>
                    </div>

                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            <label for="volume" class="small text-muted mb-1">Volume</label>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-volume-down text-muted"></i>
                                <input id="volume" type="range" class="form-range m-0" min="0" max="1" step="0.05" value="1">
                                <i class="fas fa-volume-up text-muted"></i>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label for="speed" class="small text-muted mb-1">Playback speed</label>
                            <select id="speed" class="form-select form-select-sm">
                                <option value="0.75">0.75×</option>
                                <option value="0.9">0.9×</option>
                                <option value="1" selected>1×</option>
                                <option value="1.1">1.1×</option>
                                <option value="1.25">1.25×</option>
                                <option value="1.5">1.5×</option>
                                <option value="1.75">1.75×</option>
                                <option value="2">2×</option>
                            </select>
                        </div>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0 py-2 small text-muted" id="resume-note">
                        Your listening position is saved in this browser so you can continue where you stopped.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-list-ul me-2 text-primary"></i>Chapters</span>
                    <span class="small text-muted" id="chapter-count"></span>
                </div>
                <div class="p-3 border-bottom bg-light">
                    <div class="btn-group w-100 mb-2" role="group" aria-label="Listening mode">
                        <button type="button" class="btn btn-primary" id="whole-book-mode">
                            <i class="fas fa-book-open me-1"></i>Listen Whole Book
                        </button>
                        <button type="button" class="btn btn-outline-primary" id="selected-mode">
                            <i class="fas fa-check-square me-1"></i>Selected Chapters
                        </button>
                    </div>
                    <div id="selection-tools" class="d-none">
                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="small text-muted" id="selection-summary">No chapters selected</div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="select-all-chapters">Select all</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="clear-selection">Clear</button>
                                <button type="button" class="btn btn-sm btn-primary" id="play-selected" disabled>
                                    <i class="fas fa-play me-1"></i>Play selected
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="list-group list-group-flush chapter-list" id="chapter-list"></div>
            </div>
        </div>
    </div>
</div>

<style>
#audiobook-listener .player-round { width:48px; height:48px; position:relative; }
#audiobook-listener .player-main { width:68px; height:68px; font-size:1.35rem; }
#audiobook-listener .skip-label { font-size:.58rem; font-weight:700; margin-left:-2px; }
#audiobook-listener .chapter-list { max-height:620px; overflow:auto; }
#audiobook-listener .chapter-row { cursor:pointer; border-left:4px solid transparent; }
#audiobook-listener .chapter-select { width:1.15rem; height:1.15rem; flex:0 0 auto; }
#audiobook-listener .chapter-select-wrap { display:none; }
#audiobook-listener.selection-mode .chapter-select-wrap { display:flex; align-items:center; }
#audiobook-listener .chapter-row.active {
    background:#eef6ff;
    border-left-color:var(--bs-primary);
}
#audiobook-listener .chapter-number {
    width:34px; height:34px; flex:0 0 34px; display:flex; align-items:center; justify-content:center;
    border-radius:50%; background:#f1f5f9; font-size:.8rem; font-weight:700;
}
#audiobook-listener .chapter-row.active .chapter-number { background:var(--bs-primary); color:#fff; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('audiobook-listener');
    if (!root) return;

    const chapters = JSON.parse(document.getElementById('audiobook-chapters-data')?.textContent || '[]');
    const resumeKey = root.dataset.resumeKey;
    const audio = document.getElementById('book-audio');
    const list = document.getElementById('chapter-list');
    const title = document.getElementById('current-title');
    const kicker = document.getElementById('chapter-kicker');
    const seek = document.getElementById('seek');
    const elapsed = document.getElementById('elapsed');
    const duration = document.getElementById('duration');
    const playButton = document.getElementById('play-pause');
    const playIcon = document.getElementById('play-icon');
    const prevButton = document.getElementById('prev-chapter');
    const nextButton = document.getElementById('next-chapter');
    const volume = document.getElementById('volume');
    const speed = document.getElementById('speed');
    const count = document.getElementById('chapter-count');
    const wholeBookButton = document.getElementById('whole-book-mode');
    const selectedModeButton = document.getElementById('selected-mode');
    const selectionTools = document.getElementById('selection-tools');
    const selectionSummary = document.getElementById('selection-summary');
    const playSelectedButton = document.getElementById('play-selected');

    let currentIndex = 0;
    let pendingResumeSeconds = 0;
    let lastSavedAt = 0;
    let listeningMode = 'whole';
    const selectedIndexes = new Set();

    const formatTime = (seconds) => {
        if (!Number.isFinite(seconds) || seconds < 0) return '0:00';
        seconds = Math.floor(seconds);
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;
        return h > 0
            ? h + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0')
            : m + ':' + String(s).padStart(2, '0');
    };

    const loadSaved = () => {
        try {
            return JSON.parse(localStorage.getItem(resumeKey) || 'null');
        } catch (_) {
            return null;
        }
    };

    const saveProgress = (force = false) => {
        if (!chapters[currentIndex]) return;
        const now = Date.now();
        if (!force && now - lastSavedAt < 4000) return;
        lastSavedAt = now;
        localStorage.setItem(resumeKey, JSON.stringify({
            chapterId: chapters[currentIndex].id,
            chapterIndex: currentIndex,
            seconds: Number.isFinite(audio.currentTime) ? audio.currentTime : 0,
            mode: listeningMode,
            selectedChapterIds: [...selectedIndexes].sort((a,b) => a-b).map(i => chapters[i]?.id).filter(Boolean),
            updatedAt: new Date().toISOString()
        }));
    };

    const activeSequence = () => listeningMode === 'selected'
        ? [...selectedIndexes].sort((a, b) => a - b)
        : chapters.map((_, index) => index);

    const nextInSequence = (direction = 1) => {
        const sequence = activeSequence();
        const pos = sequence.indexOf(currentIndex);
        if (pos < 0) return direction > 0 ? sequence[0] : sequence[sequence.length - 1];
        return sequence[pos + direction];
    };

    const updateSelectionSummary = () => {
        const total = selectedIndexes.size;
        selectionSummary.textContent = total ? `${total} chapter${total === 1 ? '' : 's'} selected` : 'No chapters selected';
        playSelectedButton.disabled = total === 0;
    };

    const setMode = (mode) => {
        listeningMode = mode === 'selected' ? 'selected' : 'whole';
        const selected = listeningMode === 'selected';
        root.classList.toggle('selection-mode', selected);
        selectionTools.classList.toggle('d-none', !selected);
        wholeBookButton.className = selected ? 'btn btn-outline-primary' : 'btn btn-primary';
        selectedModeButton.className = selected ? 'btn btn-primary' : 'btn btn-outline-primary';
        updateSelectionSummary();
        refreshActiveRow();
        saveProgress(true);
    };

    const renderList = () => {
        list.innerHTML = '';
        chapters.forEach((chapter, index) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action chapter-row d-flex align-items-center gap-3 py-3';
            item.dataset.index = index;
            item.innerHTML = `
                <span class="chapter-select-wrap">
                    <i class="far ${selectedIndexes.has(index) ? 'fa-check-square text-primary' : 'fa-square text-muted'} chapter-select-icon"></i>
                </span>
                <span class="chapter-number">${chapter.chapter_number ?? (index + 1)}</span>
                <span class="flex-grow-1 text-start">
                    <span class="d-block fw-semibold">${escapeHtml(chapter.title || ('Chapter ' + (index + 1)))}</span>
                    <span class="small text-muted chapter-status">${index === currentIndex ? 'Ready to play' : ''}</span>
                </span>
                <i class="fas fa-play-circle text-muted chapter-play-icon"></i>
            `;
            item.addEventListener('click', () => {
                if (listeningMode === 'selected') {
                    if (selectedIndexes.has(index)) selectedIndexes.delete(index);
                    else selectedIndexes.add(index);
                    renderList();
                    saveProgress(true);
                } else {
                    selectChapter(index, true);
                }
            });
            list.appendChild(item);
        });
        refreshActiveRow();
    };

    const escapeHtml = (value) => {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    const refreshActiveRow = () => {
        list.querySelectorAll('.chapter-row').forEach((row, index) => {
            row.classList.toggle('active', index === currentIndex);
            const status = row.querySelector('.chapter-status');
            const icon = row.querySelector('.chapter-play-icon');
            if (index === currentIndex) {
                status.textContent = audio.paused ? 'Current chapter' : 'Playing now';
                icon.className = audio.paused ? 'fas fa-play-circle text-primary chapter-play-icon' : 'fas fa-volume-up text-primary chapter-play-icon';
                row.scrollIntoView({block:'nearest', behavior:'smooth'});
            } else if (listeningMode === 'selected' && selectedIndexes.has(index)) {
                status.textContent = 'Selected';
                icon.className = 'fas fa-play-circle text-muted chapter-play-icon';
            } else {
                status.textContent = '';
                icon.className = 'fas fa-play-circle text-muted chapter-play-icon';
            }
        });
        const sequence = activeSequence();
        const pos = sequence.indexOf(currentIndex);
        prevButton.disabled = sequence.length === 0 || pos <= 0;
        nextButton.disabled = sequence.length === 0 || pos < 0 || pos >= sequence.length - 1;
    };

    const selectChapter = (index, autoplay = false, resumeSeconds = 0) => {
        if (!chapters[index]) return;
        saveProgress(true);
        currentIndex = index;
        pendingResumeSeconds = Math.max(0, Number(resumeSeconds) || 0);
        const chapter = chapters[index];
        audio.src = chapter.stream_url;
        audio.load();
        kicker.textContent = 'Chapter ' + (chapter.chapter_number ?? (index + 1));
        title.textContent = chapter.title || ('Chapter ' + (index + 1));
        seek.value = 0;
        elapsed.textContent = '0:00';
        duration.textContent = '0:00';
        refreshActiveRow();
        if (autoplay) {
            audio.play().catch(() => {});
        }
    };

    const togglePlay = () => {
        if (!audio.src) selectChapter(currentIndex, false);
        if (audio.paused) {
            audio.play().catch(() => {});
        } else {
            audio.pause();
        }
    };

    audio.addEventListener('loadedmetadata', () => {
        duration.textContent = formatTime(audio.duration);
        if (pendingResumeSeconds > 0 && pendingResumeSeconds < audio.duration - 3) {
            audio.currentTime = pendingResumeSeconds;
        }
        pendingResumeSeconds = 0;
    });

    audio.addEventListener('timeupdate', () => {
        if (Number.isFinite(audio.duration) && audio.duration > 0) {
            seek.value = Math.round((audio.currentTime / audio.duration) * 1000);
            elapsed.textContent = formatTime(audio.currentTime);
            duration.textContent = formatTime(audio.duration);
        }
        saveProgress(false);
    });

    audio.addEventListener('play', () => {
        playIcon.className = 'fas fa-pause';
        playButton.title = 'Pause';
        refreshActiveRow();
    });

    audio.addEventListener('pause', () => {
        playIcon.className = 'fas fa-play';
        playButton.title = 'Play';
        saveProgress(true);
        refreshActiveRow();
    });

    audio.addEventListener('ended', () => {
        const next = nextInSequence(1);
        if (Number.isInteger(next)) {
            selectChapter(next, true);
        } else {
            saveProgress(true);
            playIcon.className = 'fas fa-play';
            refreshActiveRow();
        }
    });

    seek.addEventListener('input', () => {
        if (Number.isFinite(audio.duration) && audio.duration > 0) {
            audio.currentTime = (Number(seek.value) / 1000) * audio.duration;
        }
    });

    playButton.addEventListener('click', togglePlay);
    document.getElementById('back-15').addEventListener('click', () => {
        audio.currentTime = Math.max(0, audio.currentTime - 15);
    });
    document.getElementById('forward-15').addEventListener('click', () => {
        if (Number.isFinite(audio.duration)) {
            audio.currentTime = Math.min(audio.duration, audio.currentTime + 15);
        }
    });
    prevButton.addEventListener('click', () => {
        const prev = nextInSequence(-1);
        if (Number.isInteger(prev)) selectChapter(prev, true);
    });
    nextButton.addEventListener('click', () => {
        const next = nextInSequence(1);
        if (Number.isInteger(next)) selectChapter(next, true);
    });

    wholeBookButton.addEventListener('click', () => setMode('whole'));
    selectedModeButton.addEventListener('click', () => setMode('selected'));
    document.getElementById('select-all-chapters').addEventListener('click', () => {
        chapters.forEach((_, index) => selectedIndexes.add(index));
        renderList();
        saveProgress(true);
    });
    document.getElementById('clear-selection').addEventListener('click', () => {
        selectedIndexes.clear();
        renderList();
        saveProgress(true);
    });
    playSelectedButton.addEventListener('click', () => {
        const sequence = activeSequence();
        if (!sequence.length) return;
        const start = sequence.includes(currentIndex) ? currentIndex : sequence[0];
        selectChapter(start, true);
    });

    volume.addEventListener('input', () => audio.volume = Number(volume.value));
    speed.addEventListener('change', () => audio.playbackRate = Number(speed.value));
    window.addEventListener('beforeunload', () => saveProgress(true));

    count.textContent = chapters.length + (chapters.length === 1 ? ' chapter' : ' chapters');

    const saved = loadSaved();
    if (saved?.selectedChapterIds?.length) {
        saved.selectedChapterIds.forEach(id => {
            const index = chapters.findIndex(ch => String(ch.id) === String(id));
            if (index >= 0) selectedIndexes.add(index);
        });
    }

    renderList();
    setMode(saved?.mode === 'selected' ? 'selected' : 'whole');

    if (saved) {
        const savedIndex = chapters.findIndex(ch => String(ch.id) === String(saved.chapterId));
        let index = savedIndex >= 0 ? savedIndex : Math.min(Number(saved.chapterIndex) || 0, chapters.length - 1);
        if (listeningMode === 'selected' && selectedIndexes.size && !selectedIndexes.has(index)) {
            index = [...selectedIndexes].sort((a,b) => a-b)[0];
        }
        selectChapter(index, false, Number(saved.seconds) || 0);
        document.getElementById('resume-note').innerHTML =
            '<i class="fas fa-history me-1"></i>Ready to continue from your last saved listening position.';
    } else {
        selectChapter(0, false);
    }
});
</script>
@endsection

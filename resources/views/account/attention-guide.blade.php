@extends('account.layout')
@section('title', 'Attention Guide')

@section('account-content')
<script type="application/json" id="server-attention-guides">@json($serverGuides)</script>

<div id="attention-guide-page">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h2 class="fw-bold mb-1">Attention Guide</h2>
            <p class="text-muted mb-0">Create short spoken reminders that repeat at your chosen interval.</p>
        </div>
        <button type="button" class="btn btn-primary" id="add-guide">
            <i class="fas fa-plus me-1"></i>Add Attention Guide
        </button>
    </div>

    <div class="alert alert-light border small">
        Personal guides are saved in this browser, while active server guides are synced automatically.
    </div>

    <div class="card border-0 shadow-sm mb-4 d-none" id="guide-editor">
        <div class="card-header bg-white fw-semibold" id="guide-editor-title">Add Attention Guide</div>
        <div class="card-body">
            <input type="hidden" id="guide-edit-id">
            <div class="row g-3">
                <div class="col-lg-3">
                    <label class="form-label fw-semibold">Language</label>
                    <select class="form-select" id="guide-language">
                        <option value="en-US">English (US)</option>
                        <option value="en-IN">English (India)</option>
                        <option value="hi-IN">Hindi</option>
                        <option value="es-ES">Spanish</option>
                        <option value="fr-FR">French</option>
                    </select>
                </div>
                <div class="col-lg-6">
                    <label class="form-label fw-semibold">Message</label>
                    <textarea class="form-control" id="guide-text" rows="3" maxlength="500" placeholder="Bring your attention back to your breath."></textarea>
                </div>
                <div class="col-lg-3">
                    <label class="form-label fw-semibold">Interval</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="guide-interval" min="1" max="86400" value="60">
                        <span class="input-group-text">sec</span>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" class="btn btn-outline-secondary" id="cancel-guide">Cancel</button>
                <button type="button" class="btn btn-primary" id="save-guide"><i class="fas fa-save me-1"></i>Save</button>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-3">
        <button type="button" class="btn btn-outline-secondary btn-sm" id="pause-all" disabled>
            <i class="fas fa-pause me-1"></i>Pause all
        </button>
        <button type="button" class="btn btn-outline-danger btn-sm" id="stop-all" disabled>
            <i class="fas fa-stop me-1"></i>Stop all
        </button>
    </div>

    <div id="guide-list"></div>
    <div class="card border-0 shadow-sm d-none" id="guide-empty">
        <div class="card-body text-center py-5 text-muted">No Attention Guides yet.</div>
    </div>
</div>

<style>
#attention-guide-page .guide-card.playing { border-left:4px solid var(--bs-primary)!important; background:#f8fbff; }
#attention-guide-page .guide-source { font-size:.7rem; text-transform:uppercase; letter-spacing:.04em; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const serverGuides = JSON.parse(document.getElementById('server-attention-guides')?.textContent || '[]');
    const storageKey = 'mentalfitness:attention-guides:v1';
    const list = document.getElementById('guide-list');
    const empty = document.getElementById('guide-empty');
    const editor = document.getElementById('guide-editor');
    const pauseAll = document.getElementById('pause-all');
    const stopAll = document.getElementById('stop-all');

    let localGuides = [];
    const active = new Map();
    let allPaused = false;

    try {
        const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
        if (Array.isArray(saved)) localGuides = saved;
    } catch (_) {}

    const allGuides = () => [...serverGuides, ...localGuides];

    const esc = value => {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    function saveLocal() {
        localStorage.setItem(storageKey, JSON.stringify(localGuides));
    }

    function speakGuide(guide) {
        if (!('speechSynthesis' in window)) {
            alert('Speech playback is not supported by this browser.');
            stopGuide(guide.id);
            return;
        }

        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(guide.text);
        utterance.lang = guide.language || 'en-US';
        utterance.rate = 1;
        utterance.volume = 1;
        window.speechSynthesis.speak(utterance);
    }

    function startGuide(guide) {
        stopGuide(guide.id);

        const state = {
            guide,
            timer:null,
            paused:false,
            nextAt:Date.now() + Number(guide.interval_seconds || 60) * 1000,
            remainingMs:Number(guide.interval_seconds || 60) * 1000
        };

        speakGuide(guide);
        state.timer = setInterval(() => {
            if (!state.paused) {
                speakGuide(guide);
                state.nextAt = Date.now() + Number(guide.interval_seconds || 60) * 1000;
            }
        }, Number(guide.interval_seconds || 60) * 1000);

        active.set(String(guide.id), state);
        render();
    }

    function stopGuide(id) {
        const key = String(id);
        const state = active.get(key);
        if (state?.timer) clearInterval(state.timer);
        active.delete(key);
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        render();
    }

    function pauseGuide(id) {
        const state = active.get(String(id));
        if (!state) return;

        if (!state.paused) {
            state.paused = true;
            state.remainingMs = Math.max(1000, state.nextAt - Date.now());
            if (state.timer) clearInterval(state.timer);
            state.timer = null;
        } else {
            state.paused = false;
            state.nextAt = Date.now() + state.remainingMs;
            state.timer = setTimeout(function resumeTick() {
                if (!state.paused && active.has(String(id))) {
                    speakGuide(state.guide);
                    state.nextAt = Date.now() + Number(state.guide.interval_seconds || 60) * 1000;
                    state.timer = setInterval(() => {
                        if (!state.paused) speakGuide(state.guide);
                    }, Number(state.guide.interval_seconds || 60) * 1000);
                }
            }, state.remainingMs);
        }
        render();
    }

    function removeGuide(id) {
        stopGuide(id);
        localGuides = localGuides.filter(g => String(g.id) !== String(id));
        saveLocal();
        render();
    }

    function openEditor(guide = null) {
        const isEdit = guide && guide.source !== 'server';
        document.getElementById('guide-editor-title').textContent = isEdit ? 'Edit Attention Guide' : 'Add Attention Guide';
        document.getElementById('guide-edit-id').value = isEdit ? guide.id : '';
        document.getElementById('guide-language').value = guide?.language || 'en-US';
        document.getElementById('guide-text').value = isEdit ? guide.text : '';
        document.getElementById('guide-interval').value = isEdit ? guide.interval_seconds : 60;
        editor.classList.remove('d-none');
        editor.scrollIntoView({behavior:'smooth', block:'start'});
    }

    function closeEditor() {
        editor.classList.add('d-none');
    }

    function render() {
        const guides = allGuides();
        empty.classList.toggle('d-none', guides.length > 0);
        list.innerHTML = guides.map(guide => {
            const state = active.get(String(guide.id));
            const playing = !!state;
            const paused = state?.paused;
            const isServer = guide.source === 'server';
            return `
                <div class="card border-0 shadow-sm guide-card mb-3 ${playing ? 'playing' : ''}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div class="flex-grow-1">
                                <div class="guide-source text-muted mb-1">${isServer ? 'Server guide' : 'My guide'}</div>
                                <div class="fw-semibold mb-2">${esc(guide.text)}</div>
                                <div class="small text-muted">
                                    <span class="me-3"><i class="fas fa-language me-1"></i>${esc(guide.language || 'en-US')}</span>
                                    <span><i class="fas fa-clock me-1"></i>Every ${guide.interval_seconds} seconds</span>
                                </div>
                            </div>
                            <div class="btn-group btn-group-sm">
                                ${!playing ? `
                                    <button type="button" class="btn btn-outline-primary play-guide" data-id="${guide.id}" title="Play"><i class="fas fa-play"></i></button>
                                ` : `
                                    <button type="button" class="btn btn-outline-primary pause-guide" data-id="${guide.id}" title="${paused ? 'Resume' : 'Pause'}"><i class="fas ${paused ? 'fa-play' : 'fa-pause'}"></i></button>
                                    <button type="button" class="btn btn-outline-danger stop-guide" data-id="${guide.id}" title="Stop"><i class="fas fa-stop"></i></button>
                                `}
                                ${!isServer ? `
                                    <button type="button" class="btn btn-outline-secondary edit-guide" data-id="${guide.id}" title="Edit"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="btn btn-outline-danger delete-guide" data-id="${guide.id}" title="Delete"><i class="fas fa-trash"></i></button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        list.querySelectorAll('.play-guide').forEach(button => button.addEventListener('click', () => {
            const guide = guides.find(g => String(g.id) === String(button.dataset.id));
            if (guide) startGuide(guide);
        }));
        list.querySelectorAll('.pause-guide').forEach(button => button.addEventListener('click', () => pauseGuide(button.dataset.id)));
        list.querySelectorAll('.stop-guide').forEach(button => button.addEventListener('click', () => stopGuide(button.dataset.id)));
        list.querySelectorAll('.edit-guide').forEach(button => button.addEventListener('click', () => {
            const guide = localGuides.find(g => String(g.id) === String(button.dataset.id));
            if (guide) openEditor(guide);
        }));
        list.querySelectorAll('.delete-guide').forEach(button => button.addEventListener('click', () => {
            if (confirm('Delete this Attention Guide?')) removeGuide(button.dataset.id);
        }));

        pauseAll.disabled = active.size === 0;
        stopAll.disabled = active.size === 0;
        pauseAll.innerHTML = allPaused
            ? '<i class="fas fa-play me-1"></i>Resume all'
            : '<i class="fas fa-pause me-1"></i>Pause all';
    }

    document.getElementById('add-guide').addEventListener('click', () => openEditor());
    document.getElementById('cancel-guide').addEventListener('click', closeEditor);
    document.getElementById('save-guide').addEventListener('click', () => {
        const text = document.getElementById('guide-text').value.trim();
        const interval = Number(document.getElementById('guide-interval').value || 60);
        const language = document.getElementById('guide-language').value;
        if (!text || interval < 1 || interval > 86400) {
            alert('Enter a message and a valid interval.');
            return;
        }

        const editId = document.getElementById('guide-edit-id').value;
        if (editId) {
            const index = localGuides.findIndex(g => String(g.id) === String(editId));
            if (index >= 0) {
                stopGuide(editId);
                localGuides[index] = {...localGuides[index], text, interval_seconds:interval, language};
            }
        } else {
            localGuides.push({
                id:'local-' + Date.now(),
                text,
                interval_seconds:interval,
                language,
                source:'local',
                editable:true
            });
        }
        saveLocal();
        closeEditor();
        render();
    });

    pauseAll.addEventListener('click', () => {
        allPaused = !allPaused;
        [...active.keys()].forEach(id => {
            const state = active.get(id);
            if (state && state.paused !== allPaused) pauseGuide(id);
        });
        render();
    });

    stopAll.addEventListener('click', () => {
        [...active.keys()].forEach(stopGuide);
        allPaused = false;
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        render();
    });

    window.addEventListener('beforeunload', () => {
        [...active.values()].forEach(state => {
            if (state.timer) clearInterval(state.timer);
        });
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    });

    render();
});
</script>
@endsection

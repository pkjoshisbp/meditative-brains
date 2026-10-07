@extends('account.layout')
@section('title', 'Equalizer')

@section('account-content')
<div id="equalizer-page">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h2 class="fw-bold mb-1">Equalizer</h2>
            <p class="text-muted mb-0">10-band browser equalizer applied to supported Mental Fitness web audio playback.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="eq-reset">
            <i class="fas fa-undo me-1"></i>Reset to Flat
        </button>
    </div>

    <div class="alert alert-info small" id="eq-support-note">
        <i class="fas fa-info-circle me-1"></i>
        Uses the browser Web Audio API. Settings are saved in this browser and apply to new and active web playback sessions.
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <div>
                    <div class="fw-semibold">Enable Equalizer</div>
                    <div class="small text-muted">Turn off to play audio without EQ while keeping your settings saved.</div>
                </div>
                <div class="form-check form-switch fs-4">
                    <input class="form-check-input" type="checkbox" id="eq-enabled">
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="fas fa-magic me-2 text-primary"></i>Preset
        </div>
        <div class="card-body">
            <select class="form-select" id="eq-preset">
                <option value="flat">Flat</option>
                <option value="bass_boost">Bass Boost</option>
                <option value="treble_boost">Treble Boost</option>
                <option value="vocal">Vocal</option>
                <option value="classical">Classical</option>
                <option value="rock">Rock</option>
                <option value="pop">Pop</option>
                <option value="jazz">Jazz</option>
                <option value="electronic">Electronic</option>
                <option value="speech">Speech</option>
                <option value="custom">Custom</option>
            </select>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="fas fa-sliders-h me-2 text-primary"></i>Frequency Bands</span>
            <span class="small text-muted">−12 dB to +12 dB</span>
        </div>
        <div class="card-body">
            <div class="row g-3" id="eq-bands"></div>
        </div>
    </div>

    <div class="small text-muted mt-3">
        To reduce clipping when frequencies are boosted, the web equalizer automatically adds headroom based on the highest positive boost.
    </div>
</div>

<style>
#equalizer-page .eq-band-card { min-height:150px; }
#equalizer-page .eq-gain-value { font-variant-numeric:tabular-nums; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const eq = window.MentalFitnessEQ;
    const supportNote = document.getElementById('eq-support-note');
    const enabled = document.getElementById('eq-enabled');
    const preset = document.getElementById('eq-preset');
    const bands = document.getElementById('eq-bands');

    if (!eq || !eq.supported) {
        supportNote.className = 'alert alert-warning small';
        supportNote.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>This browser does not support the Web Audio API equalizer.';
        enabled.disabled = true;
        preset.disabled = true;
        document.getElementById('eq-reset').disabled = true;
        return;
    }

    function fmtGain(value) {
        const n = Number(value || 0);
        return (n > 0 ? '+' : '') + n.toFixed(1) + ' dB';
    }

    function render() {
        const state = eq.getState();
        enabled.checked = state.enabled;
        preset.value = [...preset.options].some(o => o.value === state.preset) ? state.preset : 'custom';

        bands.innerHTML = state.bandNames.map((name, index) => `
            <div class="col-sm-6 col-lg-4 col-xl">
                <div class="border rounded p-3 h-100 eq-band-card">
                    <div class="text-center fw-semibold mb-2">${name}</div>
                    <div class="text-center text-primary fw-bold eq-gain-value mb-2" data-gain-index="${index}">${fmtGain(state.gains[index])}</div>
                    <input type="range" class="form-range eq-band-slider"
                        data-index="${index}" min="-12" max="12" step="0.5" value="${state.gains[index]}"
                        aria-label="${name} gain">
                    <div class="d-flex justify-content-between small text-muted">
                        <span>−12</span><span>0</span><span>+12</span>
                    </div>
                </div>
            </div>
        `).join('');

        bands.querySelectorAll('.eq-band-slider').forEach(slider => {
            slider.disabled = !state.enabled;
            slider.addEventListener('input', () => {
                const index = Number(slider.dataset.index);
                const gain = Number(slider.value);
                eq.setBandGain(index, gain);
                const label = bands.querySelector('[data-gain-index="' + index + '"]');
                if (label) label.textContent = fmtGain(gain);
                const nextState = eq.getState();
                preset.value = nextState.preset;
            });
        });
    }

    enabled.addEventListener('change', () => {
        eq.setEnabled(enabled.checked);
        render();
    });

    preset.addEventListener('change', () => {
        if (preset.value === 'custom') return;
        eq.applyPreset(preset.value);
        render();
    });

    document.getElementById('eq-reset').addEventListener('click', () => {
        eq.reset();
        render();
    });

    window.addEventListener('mentalfitness:eq-change', render);
    render();
});
</script>
@endsection

(function () {
    'use strict';

    const STORAGE_KEY = 'mentalfitness:web-equalizer:v1';
    const frequencies = [60, 170, 310, 600, 1000, 3000, 6000, 12000, 14000, 16000];
    const bandNames = ['60 Hz','170 Hz','310 Hz','600 Hz','1 kHz','3 kHz','6 kHz','12 kHz','14 kHz','16 kHz'];
    const presets = {
        flat: [0,0,0,0,0,0,0,0,0,0],
        bass_boost: [6,4,2,0,0,0,0,0,0,0],
        treble_boost: [0,0,0,0,0,0,2,4,6,6],
        vocal: [0,0,-2,2,4,4,2,0,-1,-2],
        classical: [0,0,0,0,0,0,-2,-2,-2,-4],
        rock: [4,2,-2,-4,-2,2,4,6,6,6],
        pop: [2,4,4,2,0,-1,-2,-2,2,4],
        jazz: [2,0,2,4,-2,-2,0,2,4,6],
        electronic: [3,2,0,-2,-1,1,2,4,6,7],
        speech: [0,0,1,3,5,5,3,1,0,-1]
    };

    const defaultState = {
        enabled: true,
        preset: 'flat',
        gains: [...presets.flat]
    };

    let state = loadState();
    let context = null;
    const chains = new Map();

    function loadState() {
        try {
            const raw = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
            if (!raw || !Array.isArray(raw.gains) || raw.gains.length !== frequencies.length) {
                return {...defaultState, gains:[...defaultState.gains]};
            }
            return {
                enabled: raw.enabled !== false,
                preset: typeof raw.preset === 'string' ? raw.preset : 'custom',
                gains: raw.gains.map(v => Math.max(-12, Math.min(12, Number(v) || 0)))
            };
        } catch (_) {
            return {...defaultState, gains:[...defaultState.gains]};
        }
    }

    function saveState() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        window.dispatchEvent(new CustomEvent('mentalfitness:eq-change', {detail:getState()}));
    }

    function ensureContext() {
        if (context) return context;
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return null;
        context = new AudioCtx();
        return context;
    }

    function makeFilter(ctx, index) {
        const filter = ctx.createBiquadFilter();
        filter.frequency.value = frequencies[index];
        if (index === 0) {
            filter.type = 'lowshelf';
        } else if (index === frequencies.length - 1) {
            filter.type = 'highshelf';
        } else {
            filter.type = 'peaking';
            filter.Q.value = 1.15;
        }
        return filter;
    }

    function applyChain(chain) {
        if (!chain) return;
        const enabled = !!state.enabled;
        state.gains.forEach((gain, index) => {
            if (chain.filters[index]) {
                chain.filters[index].gain.value = enabled ? gain : 0;
            }
        });

        const maxBoost = enabled ? Math.max(0, ...state.gains) : 0;
        chain.preamp.gain.value = Math.pow(10, -maxBoost / 20);
    }

    function attach(element) {
        if (!(element instanceof HTMLMediaElement)) return false;
        if (chains.has(element)) {
            applyChain(chains.get(element));
            return true;
        }

        const ctx = ensureContext();
        if (!ctx) return false;

        try {
            const source = ctx.createMediaElementSource(element);
            const filters = frequencies.map((_, index) => makeFilter(ctx, index));
            const preamp = ctx.createGain();

            let node = source;
            filters.forEach(filter => {
                node.connect(filter);
                node = filter;
            });
            node.connect(preamp);
            preamp.connect(ctx.destination);

            const chain = {source, filters, preamp};
            chains.set(element, chain);
            applyChain(chain);

            element.addEventListener('play', () => {
                if (ctx.state === 'suspended') ctx.resume().catch(() => {});
            });
            return true;
        } catch (error) {
            console.warn('[MentalFitnessEQ] Could not attach equalizer to media element:', error);
            return false;
        }
    }

    function attachAll(root) {
        (root || document).querySelectorAll('audio[data-mf-eq], video[data-mf-eq]').forEach(attach);
    }

    function setEnabled(enabled) {
        state.enabled = !!enabled;
        chains.forEach(applyChain);
        saveState();
    }

    function setBandGain(index, gain) {
        if (index < 0 || index >= frequencies.length) return;
        state.gains[index] = Math.max(-12, Math.min(12, Number(gain) || 0));
        state.preset = detectPreset();
        chains.forEach(applyChain);
        saveState();
    }

    function applyPreset(name) {
        if (!presets[name]) return;
        state.preset = name;
        state.gains = [...presets[name]];
        chains.forEach(applyChain);
        saveState();
    }

    function reset() {
        applyPreset('flat');
    }

    function detectPreset() {
        for (const [name, gains] of Object.entries(presets)) {
            if (gains.every((gain, index) => Math.abs(gain - state.gains[index]) < 0.05)) {
                return name;
            }
        }
        return 'custom';
    }

    function getState() {
        return {
            enabled: !!state.enabled,
            preset: state.preset,
            gains: [...state.gains],
            frequencies: [...frequencies],
            bandNames: [...bandNames]
        };
    }

    async function resume() {
        const ctx = ensureContext();
        if (ctx && ctx.state === 'suspended') {
            try { await ctx.resume(); } catch (_) {}
        }
    }

    window.MentalFitnessEQ = {
        frequencies,
        bandNames,
        presets,
        attach,
        attachAll,
        setEnabled,
        setBandGain,
        applyPreset,
        reset,
        getState,
        resume,
        supported: !!(window.AudioContext || window.webkitAudioContext)
    };

    document.addEventListener('DOMContentLoaded', () => attachAll(document));
})();
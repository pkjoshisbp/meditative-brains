@extends('account.layout')
@section('title', 'Settings')

@section('account-content')
<div id="account-settings">
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Settings</h2>
        <p class="text-muted mb-0">Adjust how the customer panel looks and access account-related options.</p>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="fas fa-palette me-2 text-primary"></i>Appearance
        </div>
        <div class="card-body">
            <div class="row g-3">
                @foreach([
                    ['system','System','Follow your device appearance setting','fa-desktop'],
                    ['light','Light','Always use light appearance','fa-sun'],
                    ['dark','Dark','Always use dark appearance','fa-moon'],
                ] as $option)
                    <div class="col-md-4">
                        <label class="card h-100 border appearance-option" style="cursor:pointer;">
                            <div class="card-body d-flex gap-3 align-items-start">
                                <input class="form-check-input mt-1 appearance-radio" type="radio" name="appearance" value="{{ $option[0] }}">
                                <i class="fas {{ $option[3] }} fa-lg text-primary mt-1"></i>
                                <div>
                                    <div class="fw-semibold">{{ $option[1] }}</div>
                                    <div class="small text-muted">{{ $option[2] }}</div>
                                </div>
                            </div>
                        </label>
                    </div>
                @endforeach
            </div>
            <div class="small text-success mt-3 d-none" id="appearance-saved">
                <i class="fas fa-check-circle me-1"></i>Appearance saved.
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">
            <i class="fas fa-sliders-h me-2 text-primary"></i>Account & Playback
        </div>
        <div class="list-group list-group-flush">
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="{{ route('account.mental-fitness-audio') }}">
                <span><i class="fas fa-brain me-2 text-primary"></i>Mental Fitness playback & playlists</span>
                <i class="fas fa-chevron-right text-muted"></i>
            </a>
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="{{ route('account.equalizer') }}">
                <span><i class="fas fa-sliders-h me-2 text-primary"></i>10-band Equalizer</span>
                <i class="fas fa-chevron-right text-muted"></i>
            </a>
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="{{ route('account.devices') }}">
                <span><i class="fas fa-laptop me-2 text-primary"></i>Manage devices</span>
                <i class="fas fa-chevron-right text-muted"></i>
            </a>
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="{{ route('account.profile') }}">
                <span><i class="fas fa-user-shield me-2 text-primary"></i>Profile, password & security</span>
                <i class="fas fa-chevron-right text-muted"></i>
            </a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const key = 'mentalfitness:appearance';
    const radios = document.querySelectorAll('.appearance-radio');
    const saved = localStorage.getItem(key) || 'system';

    function apply(value) {
        const dark = value === 'dark' || (value === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-mf-theme', dark ? 'dark' : 'light');
    }

    radios.forEach(radio => {
        radio.checked = radio.value === saved;
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            localStorage.setItem(key, radio.value);
            apply(radio.value);
            const savedNote = document.getElementById('appearance-saved');
            savedNote.classList.remove('d-none');
            setTimeout(() => savedNote.classList.add('d-none'), 1500);
        });
    });

    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener?.('change', () => {
            if ((localStorage.getItem(key) || 'system') === 'system') apply('system');
        });
    }
});
</script>
@endsection

@extends('account.layout')
@section('title', 'Help & FAQ')

@section('account-content')
<div>
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Help & FAQ</h2>
        <p class="text-muted mb-0">Quick help for the main Mental Fitness features available in the customer panel.</p>
    </div>

    <div class="accordion shadow-sm" id="helpAccordion">
        @php
            $faqs = [
                ['How do I listen to an audiobook?', 'Open My Library and choose Listen. You can play the whole book or switch to Selected Chapters, choose only the chapters you want, and continue from the saved listening position.'],
                ['How do I create a Mental Fitness playlist?', 'Open Mental Fitness Audio, choose a language, then select whole categories, individual tracks, or both. Set the message timing and playback options, give the playlist a name, and save it.'],
                ['Can I use background music with spoken Mental Fitness messages?', 'Yes. In Mental Fitness Audio you can choose background music and set voice and music volumes independently. Those settings are saved with the playlist.'],
                ['What are Daily Nudges?', 'Daily Nudges let you build an ordered day program from Mental Fitness categories or saved playlists. Each block can have its own duration and timing, and the whole program can optionally be scheduled to repeat daily.'],
                ['Can I play a Daily Nudge without enabling the schedule?', 'Yes. Use Play now on the saved program, or play a single block while editing it. Scheduling is optional.'],
                ['What are Sound Layers?', 'Sound Layers are optional ambient or frequency-based audio layers that can play together with Mental Fitness Music. They stop and pause with the main music session.'],
                ['How does Remote Player work?', 'Open Remote Player in the Windows or Mac app and enable Allow Remote Control. Then use Remote Player in the web customer panel to control playback on that computer.'],
                ['How do I log out an old device?', 'Open Devices in the customer panel. You can log out any registered device, which removes its app token and frees a device slot.'],
                ['Where can I change my name, username, mobile or password?', 'Open Profile & Password. That page also contains passkeys, student verification and the permanent account deletion option.'],
                ['Where are my purchases and books?', 'Use My Library for books, audiobooks and licensed content. Use My Orders for the payment and purchase history.'],
            ];
        @endphp

        @foreach($faqs as $index => $faq)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button {{ $index ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq-{{ $index }}">
                        {{ $faq[0] }}
                    </button>
                </h2>
                <div id="faq-{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" data-bs-parent="#helpAccordion">
                    <div class="accordion-body text-muted">{{ $faq[1] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body">
            <h5 class="fw-bold">Need something specific?</h5>
            <p class="text-muted mb-3">You can also review your account, devices, library or playback settings directly from the customer panel.</p>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('account.settings') }}" class="btn btn-outline-primary">Settings</a>
                <a href="{{ route('account.devices') }}" class="btn btn-outline-primary">Devices</a>
                <a href="{{ route('account.library') }}" class="btn btn-outline-primary">My Library</a>
                <a href="{{ route('account.profile') }}" class="btn btn-outline-primary">My Account</a>
            </div>
        </div>
    </div>
</div>
@endsection

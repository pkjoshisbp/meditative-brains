<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">TTS Audio Generator</h1>
    </div>
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            Please correct the highlighted field(s) before generating audio.
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-volume-up"></i> Generate Custom TTS Audio
            </h3>
            <div class="card-tools">
                <button type="button" class="btn btn-secondary btn-sm" wire:click="resetForm">
                    <i class="fas fa-redo"></i> Reset Form
                </button>
            </div>
        </div>

        <div class="card-body">
            <div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Category / Label</label>
                            <input type="text"
                                   wire:model="category"
                                   class="form-control"
                                   placeholder="e.g. Facebook ad, Book preview, Happiness promo">
                            <small class="form-text text-muted">
                                Free text only — use any label that helps you identify this clip later.
                            </small>
                            @error('category') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>TTS Engine</label>
                            <select wire:model.live="engine" class="form-control">
                                <option value="azure">Azure TTS</option>
                                <option value="vits">VITS Local</option>
                                <option value="elevenlabs">ElevenLabs TTS</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card card-secondary card-outline mb-3">
                    <div class="card-header py-2">
                        <h3 class="card-title"><i class="fas fa-microphone-alt"></i> Voice Settings</h3>
                    </div>
                    <div class="card-body">
                        @if ($engine === 'elevenlabs')
                            <div class="alert alert-info py-2">
                                ElevenLabs receives plain narration text, not Azure SSML. Pause markers become natural punctuation, not precisely timed silence.
                                Accent filters native voices; accent is not a separate synthesis parameter. Choose a matching voice for the best pronunciation.
                                @if (!config('services.elevenlabs.api_key'))
                                    <strong>API key not configured yet.</strong> Add ELEVENLABS_API_KEY on the server before generating.
                                @endif
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label>Language</label>
                                    <select class="form-control" wire:model.live="elevenLanguage">
                                        <option value="hi-IN">Hindi (India)</option>
                                        <option value="en-IN">English (India)</option>
                                        <option value="en-US">English (US)</option>
                                        <option value="ta-IN">Tamil</option>
                                        <option value="te-IN">Telugu</option>
                                        <option value="bn-IN">Bengali</option>
                                        <option value="gu-IN">Gujarati</option>
                                        <option value="mr-IN">Marathi</option>
                                        <option value="kn-IN">Kannada</option>
                                        <option value="ml-IN">Malayalam</option>
                                        <option value="pa-IN">Punjabi</option>
                                        <option value="or-IN">Odia</option>
                                        <option value="fr-FR">French</option>
                                        <option value="es-ES">Spanish</option>
                                        <option value="de-DE">German</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label>Accent (filter available voices)</label>
                                    <select class="form-control" wire:model.live="elevenAccent">
                                        <option value="">All accents</option>
                                        @foreach ($elevenAccents as $accent)
                                            <option value="{{ $accent }}">{{ ucfirst($accent) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <label>ElevenLabs Model</label>
                                    <select class="form-control" wire:model.live="elevenModel">
                                        <option value="eleven_multilingual_v2">Multilingual v2 (long-form)</option>
                                        <option value="eleven_v3">Eleven v3 (expressive)</option>
                                        <option value="eleven_flash_v2_5">Flash v2.5 (economical)</option>
                                        <option value="eleven_v4">Eleven v4</option>
                                        <option value="eleven_v4_turbo">Eleven v4 Turbo</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label>ElevenLabs Voice</label>
                                    @if (count($filteredElevenVoices))
                                        <select class="form-control mb-1" wire:model.live="elevenVoiceId">
                                            <option value="">Select voice...</option>
                                            @foreach ($filteredElevenVoices as $voice)
                                                <option value="{{ $voice['voice_id'] }}">{{ $voice['name'] }} — {{ $voice['accent'] ?: 'accent unspecified' }} ({{ $voice['gender'] ?: 'unspecified' }})</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <small class="text-muted d-block">No matching saved voices. You may enter a Voice ID manually.</small>
                                    @endif
                                    <input class="form-control" type="text" wire:model="elevenVoiceId" placeholder="ElevenLabs Voice ID (advanced)">
                                    @error('elevenVoiceId') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label>Stability: {{ number_format($elevenStability, 2) }}</label>
                                    <input type="range" min="0" max="1" step="0.05" class="custom-range" wire:model.live="elevenStability">
                                    <small class="text-muted">Lower: more expressive; higher: more consistent</small>
                                </div>
                                <div class="col-md-6">
                                    <label>Similarity: {{ number_format($elevenSimilarity, 2) }}</label>
                                    <input type="range" min="0" max="1" step="0.05" class="custom-range" wire:model.live="elevenSimilarity">
                                    <small class="text-muted">Controls how closely the output follows the selected voice</small>
                                </div>
                            </div>
                            <div class="small text-muted mt-2">Output: 44.1 kHz MP3 at 192 kbps (Creator plan), converted to M4A for the app. Pitch and volume controls are Azure-only.</div>
                        @else
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group mb-2">
                                    <label class="mb-1 small font-weight-bold">Language</label>
                                    <select wire:model.live="language" class="form-control form-control-sm">
                                        @foreach ($languages as $lang)
                                            <option value="{{ $lang }}">{{ $lang }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-9">
                                <div class="form-group mb-2">
                                    <label class="mb-1 small font-weight-bold">Speaker Voice</label>
                                    <select wire:model.live="speaker" class="form-control form-control-sm">
                                        @foreach ($speakers as $spk)
                                            <option value="{{ $spk }}">{{ $spk }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <label class="mb-1 small font-weight-bold">Rate</label>
                                    <select wire:model.live="prosodyRate" class="form-control form-control-sm">
                                        <option value="default">Default</option>
                                        <option value="x-slow">X-Slow</option>
                                        <option value="slow">Slow</option>
                                        <option value="medium">Medium</option>
                                        <option value="fast">Fast</option>
                                        <option value="x-fast">X-Fast</option>
                                        <option value="85%">85% Speed</option>
                                        <option value="90%">90% Speed</option>
                                        <option value="95%">95% Speed</option>
                                        <option value="105%">105% Speed</option>
                                        <option value="110%">110% Speed</option>
                                        <option value="120%">120% Speed</option>
                                        <option value="130%">130% Speed</option>
                                        <option value="custom">Custom…</option>
                                    </select>
                                    @if($prosodyRate === 'custom')
                                        <input type="text"
                                               wire:model="customRate"
                                               class="form-control form-control-sm mt-1"
                                               placeholder="e.g. 97%">
                                    @endif
                                </div>
                            </div>

                            @if ($engine !== 'elevenlabs')
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <label class="mb-1 small font-weight-bold">Pitch</label>
                                    <select wire:model.live="prosodyPitch" class="form-control form-control-sm">
                                        <option value="default">Default</option>
                                        <option value="x-low">X-Low</option>
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                        <option value="x-high">X-High</option>
                                        <option value="+5Hz">+5Hz</option>
                                        <option value="+10Hz">+10Hz</option>
                                        <option value="-5Hz">-5Hz</option>
                                        <option value="-10Hz">-10Hz</option>
                                        <option value="custom">Custom…</option>
                                    </select>
                                    @if($prosodyPitch === 'custom')
                                        <input type="text"
                                               wire:model="customPitch"
                                               class="form-control form-control-sm mt-1"
                                               placeholder="e.g. +5Hz">
                                    @endif
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <label class="mb-1 small font-weight-bold">Volume</label>
                                    <select wire:model.live="prosodyVolume" class="form-control form-control-sm">
                                        <option value="default">Default</option>
                                        <option value="silent">Silent</option>
                                        <option value="x-soft">X-Soft</option>
                                        <option value="soft">Soft</option>
                                        <option value="medium">Medium</option>
                                        <option value="loud">Loud</option>
                                        <option value="x-loud">X-Loud</option>
                                        <option value="80%">80% Volume</option>
                                        <option value="90%">90% Volume</option>
                                        <option value="110%">110% Volume</option>
                                        <option value="120%">120% Volume</option>
                                        <option value="130%">130% Volume</option>
                                        <option value="custom">Custom…</option>
                                    </select>
                                    @if($prosodyVolume === 'custom')
                                        <input type="text"
                                               wire:model="customVolume"
                                               class="form-control form-control-sm mt-1"
                                               placeholder="e.g. 105%">
                                    @endif
                                </div>
                            </div>
                            @endif
                        </div>

                        @if ($engine !== 'elevenlabs' && (!empty($availableStyles) || !empty($availableRoles)))
                            <div class="row mt-1">
                                @if (!empty($availableStyles))
                                    <div class="col-md-6">
                                        <div class="form-group mb-2">
                                            <label class="mb-1 small font-weight-bold">Speaking Style</label>
                                            <select wire:model="speakerStyle" class="form-control form-control-sm">
                                                <option value="">— default —</option>
                                                @foreach ($availableStyles as $style)
                                                    <option value="{{ $style }}">{{ ucfirst($style) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($availableRoles))
                                    <div class="col-md-6">
                                        <div class="form-group mb-2">
                                            <label class="mb-1 small font-weight-bold">Role</label>
                                            <select wire:model="speakerPersonality" class="form-control form-control-sm">
                                                <option value="">— default —</option>
                                                @foreach ($availableRoles as $role)
                                                    <option value="{{ $role }}">{{ $role }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($engine !== 'elevenlabs' && (!empty($tailoredScenarios) || !empty($voicePersonalities)))
                            <div class="callout callout-info py-2 px-3 mt-2 mb-0">
                                @if (!empty($tailoredScenarios))
                                    <div><strong>Best suited for:</strong> {{ implode(', ', $tailoredScenarios) }}</div>
                                @endif
                                @if (!empty($voicePersonalities))
                                    <div><strong>Voice character:</strong> {{ implode(', ', $voicePersonalities) }}</div>
                                @endif
                                <small class="text-muted">These are Azure voice descriptors, not selectable speaking controls.</small>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="form-group">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="mb-0">Audio Text / SSML Markup</label>
                        <small class="text-muted">Same custom syntax as Audiobook Generator</small>
                    </div>

                    <textarea wire:model="audioText"
                              class="form-control"
                              rows="14"
                              spellcheck="true"
                              placeholder="Enter normal text or audiobook-style markup here..."></textarea>

                    @error('audioText') <span class="text-danger">{{ $message }}</span> @enderror

                    <small class="form-text text-muted">
                        @if ($engine === 'elevenlabs')
                            ElevenLabs: Azure SSML tags and custom rate/pitch/volume markers are removed; pause markers become punctuation. Global speed is applied where supported.
                        @else
                        Supported examples:
                        <code>[pause:500]</code>,
                        <code>[silence:1000]</code>,
                        <code>[rate:90%]slower phrase[/rate]</code>,
                        <code>[pitch:+5Hz]text[/pitch]</code>,
                        <code>[volume:110%]text[/volume]</code>,
                        <code>**strong emphasis**</code>.
                        The complete textarea is generated as one audio clip; line breaks are preserved.
                        @endif
                    </small>
                </div>

                <button type="button"
                        wire:click="generateAudio"
                        wire:loading.attr="disabled"
                        wire:target="generateAudio"
                        class="btn btn-primary btn-lg">
                    <span wire:loading.remove wire:target="generateAudio">
                        <i class="fas fa-microphone"></i> Generate Audio
                    </span>
                    <span wire:loading wire:target="generateAudio">
                        <i class="fas fa-spinner fa-spin"></i> Generating Audio...
                    </span>
                </button>

                <div wire:loading wire:target="generateAudio" class="alert alert-info mt-3 mb-0">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    Sending the text to the selected TTS voice and generating the audio file. Please keep this page open.
                </div>
            </div>
        </div>
    </div>

    <div class="card card-success card-outline mt-4">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-list"></i> Generated Audio Clips
            </h3>
            <div class="card-tools">
                <span class="badge badge-success">{{ $clips->count() }} shown</span>
            </div>
        </div>

        <div class="card-body p-0">
            @if($clips->isEmpty())
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-music fa-2x mb-2"></i>
                    <div>No generated audio clips yet.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="min-width:170px;">Label / Created</th>
                                <th style="min-width:260px;">Voice & Settings</th>
                                <th style="min-width:320px;">Text</th>
                                <th style="min-width:330px;">Play / Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($clips as $clip)
                                <tr wire:key="tts-audio-clip-{{ $clip->id }}">
                                    <td>
                                        <strong>{{ $clip->category ?: 'Custom audio' }}</strong>
                                        <div class="small text-muted">#{{ $clip->id }}</div>
                                        <div class="small text-muted">{{ optional($clip->created_at)->format('d M Y, h:i A') }}</div>
                                    </td>
                                    <td>
                                        <div><strong>{{ $clip->language }}</strong> · {{ $clip->speaker }}</div>
                                        @if($clip->speaker_style)
                                            <div class="small"><strong>Style:</strong> {{ $clip->speaker_style }}</div>
                                        @endif
                                        @if($clip->speaker_personality)
                                            <div class="small"><strong>Role:</strong> {{ $clip->speaker_personality }}</div>
                                        @endif
                                        <div class="small text-muted">
                                            Rate {{ $clip->prosody_rate ?: 'default' }}
                                            · Pitch {{ $clip->prosody_pitch ?: 'default' }}
                                            · Volume {{ $clip->prosody_volume ?: 'default' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div style="white-space:pre-wrap; max-height:95px; overflow:auto;">{{ \Illuminate\Support\Str::limit($clip->text_content, 300) }}</div>
                                    </td>
                                    <td>
                                        <audio controls preload="none" class="w-100 mb-2">
                                            <source src="{{ route('admin.tts.audio-clips.stream', $clip) }}" type="audio/mp4">
                                            Your browser does not support audio playback.
                                        </audio>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="{{ route('admin.tts.audio-clips.download', $clip) }}"
                                               class="btn btn-success">
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                            <button type="button"
                                                    wire:click="deleteClip({{ $clip->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="deleteClip({{ $clip->id }})"
                                                    wire:confirm="Delete this generated audio clip? This cannot be undone."
                                                    class="btn btn-outline-danger">
                                                <span wire:loading.remove wire:target="deleteClip({{ $clip->id }})">
                                                    <i class="fas fa-trash"></i> Delete
                                                </span>
                                                <span wire:loading wire:target="deleteClip({{ $clip->id }})">
                                                    <i class="fas fa-spinner fa-spin"></i>
                                                </span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

@php
    $noiseSettings = $noiseSettings ?? [];
    $voiceSettings = $voiceSettings ?? [];
    $noiseEnabled = (bool) old('noise_enabled', $noiseSettings['enabled'] ?? false);
    $voiceEnabled = (bool) old('voice_enabled', $voiceSettings['enabled'] ?? true);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Noise & Voice Settings</h3>
    </div>
    <div class="card-body">
        <h6>Noise</h6>
        <div class="form-group">
            <div class="custom-control custom-checkbox">
                <input type="hidden" name="noise_enabled" value="0">
                <input type="checkbox" name="noise_enabled" id="noise_enabled" class="custom-control-input" value="1"
                       @checked($noiseEnabled)>
                <label class="custom-control-label" for="noise_enabled">
                    Enable Noise Background
                </label>
            </div>
            <small class="form-text text-muted">White, pink, brown, or colored noise overlay</small>
        </div>

        <div id="noise-settings" style="display: {{ $noiseEnabled ? 'block' : 'none' }};">
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group">
                        <label for="noise_color">Noise Color</label>
                        <select name="noise_color" id="noise_color" class="form-control @error('noise_color') is-invalid @enderror">
                            @foreach($noiseColors as $color)
                                <option value="{{ $color }}" @if(old('noise_color', $noiseSettings['color'] ?? 'pink') === $color) selected @endif>
                                    {{ ucfirst($color) }} Noise
                                </option>
                            @endforeach
                        </select>
                        @error('noise_color')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="noise_volume">Volume (0–1)</label>
                        <div class="input-group">
                            <input type="number" name="noise_volume" id="noise_volume" 
                                   class="form-control @error('noise_volume') is-invalid @enderror"
                                   step="0.01" min="0" max="1" value="{{ old('noise_volume', $noiseSettings['volume'] ?? 0.05) }}"
                                   placeholder="0.05">
                            <div class="input-group-append">
                                <span class="input-group-text">
                                    <input type="range" id="noise_volume_range" 
                                           class="form-control-range" min="0" max="1" step="0.01" 
                                           value="{{ old('noise_volume', $noiseSettings['volume'] ?? 0.05) }}" 
                                           style="width: 120px; margin: 0; cursor: pointer;"
                                           oninput="document.getElementById('noise_volume').value = this.value">
                                </span>
                            </div>
                        </div>
                        @error('noise_volume')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <hr>

        <h6>Voice Settings</h6>
        <div class="form-group">
            <div class="custom-control custom-checkbox">
                <input type="hidden" name="voice_enabled" value="0">
                <input type="checkbox" name="voice_enabled" id="voice_enabled" class="custom-control-input" value="1"
                       @checked($voiceEnabled)>
                <label class="custom-control-label" for="voice_enabled">
                    Enable Voice/Narration
                </label>
            </div>
            <small class="form-text text-muted">Allow voice content (affirmations, guidance, etc.)</small>
        </div>

        <div id="voice-settings" style="display: {{ $voiceEnabled ? 'block' : 'none' }};">
            <div class="form-group">
                <label for="voice_volume">Voice Volume (0–1)</label>
                <div class="input-group">
                    <input type="number" name="voice_volume" id="voice_volume" 
                           class="form-control @error('voice_volume') is-invalid @enderror"
                           step="0.01" min="0" max="1" value="{{ old('voice_volume', $voiceSettings['volume'] ?? 0.80) }}"
                           placeholder="0.80">
                    <div class="input-group-append">
                        <span class="input-group-text">
                            <input type="range" id="voice_volume_range" 
                                   class="form-control-range" min="0" max="1" step="0.01" 
                                   value="{{ old('voice_volume', $voiceSettings['volume'] ?? 0.80) }}" 
                                   style="width: 150px; margin: 0; cursor: pointer;"
                                   oninput="document.getElementById('voice_volume').value = this.value">
                        </span>
                    </div>
                </div>
                <small class="form-text text-muted">Recommended: 0.70–0.90 for clarity</small>
                @error('voice_volume')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('noise_enabled').addEventListener('change', function() {
        document.getElementById('noise-settings').style.display = this.checked ? 'block' : 'none';
    });
    
    document.getElementById('voice_enabled').addEventListener('change', function() {
        document.getElementById('voice-settings').style.display = this.checked ? 'block' : 'none';
    });
</script>

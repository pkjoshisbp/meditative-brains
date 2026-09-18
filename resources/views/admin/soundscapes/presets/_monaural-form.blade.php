@php
    $monauralSettings = $monauralSettings ?? [];
    $monauralEnabled = (bool) old('monaural_enabled', $monauralSettings['enabled'] ?? false);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Monaural Beats</h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <div class="custom-control custom-checkbox">
                <input type="hidden" name="monaural_enabled" value="0">
                <input type="checkbox" name="monaural_enabled" id="monaural_enabled" class="custom-control-input" value="1"
                       @checked($monauralEnabled)>
                <label class="custom-control-label" for="monaural_enabled">
                    Enable Monaural Beats
                </label>
            </div>
            <small class="form-text text-muted">Mixing two tones to create beat frequency</small>
        </div>

        <div id="monaural-settings" style="display: {{ $monauralEnabled ? 'block' : 'none' }};">
            <input type="hidden" name="monaural_source" value="generated">

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="monaural_carrier_hz">Carrier Frequency (Hz) *</label>
                        <input type="number" name="monaural_carrier_hz" id="monaural_carrier_hz" 
                               class="form-control @error('monaural_carrier_hz') is-invalid @enderror"
                               step="1" min="40" max="1000" value="{{ old('monaural_carrier_hz', $monauralSettings['carrier_hz'] ?? 180) }}"
                               placeholder="180" @if($monauralEnabled) required @endif>
                        <small class="form-text text-muted">Recommended: 180–200 Hz</small>
                        @error('monaural_carrier_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="monaural_start_hz">Start Frequency (Hz) *</label>
                        <input type="number" name="monaural_start_hz" id="monaural_start_hz" 
                               class="form-control @error('monaural_start_hz') is-invalid @enderror"
                               step="0.1" min="0.5" max="40" value="{{ old('monaural_start_hz', $monauralSettings['start_hz'] ?? 5) }}"
                               placeholder="5" @if($monauralEnabled) required @endif>
                        <small class="form-text text-muted">Beat starts at this frequency</small>
                        @error('monaural_start_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="monaural_end_hz">End Frequency (Hz) *</label>
                        <input type="number" name="monaural_end_hz" id="monaural_end_hz" 
                               class="form-control @error('monaural_end_hz') is-invalid @enderror"
                               step="0.1" min="0.5" max="40" value="{{ old('monaural_end_hz', $monauralSettings['end_hz'] ?? 0.8) }}"
                               placeholder="0.8" @if($monauralEnabled) required @endif>
                        <small class="form-text text-muted">Beat ends at this frequency</small>
                        @error('monaural_end_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="monaural_duration_seconds">Duration (seconds) *</label>
                        <input type="number" name="monaural_duration_seconds" id="monaural_duration_seconds" 
                               class="form-control @error('monaural_duration_seconds') is-invalid @enderror"
                               step="60" min="300" max="7200" value="{{ old('monaural_duration_seconds', $monauralSettings['duration_seconds'] ?? 2700) }}"
                               placeholder="2700" @if($monauralEnabled) required @endif>
                        <small class="form-text text-muted">5–120 minutes (300–7200 seconds)</small>
                        @error('monaural_duration_seconds')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="monaural_curve">Curve Type *</label>
                        <select name="monaural_curve" id="monaural_curve" 
                                class="form-control @error('monaural_curve') is-invalid @enderror"
                                @if($monauralEnabled) required @endif>
                            @foreach($curveTypes as $key => $label)
                                <option value="{{ $key }}" @if(old('monaural_curve', $monauralSettings['curve'] ?? 'smoothstep') === $key) selected @endif>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('monaural_curve')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="monaural_oscillation_hz">Oscillation (Hz)</label>
                        <input type="number" name="monaural_oscillation_hz" id="monaural_oscillation_hz" 
                               class="form-control @error('monaural_oscillation_hz') is-invalid @enderror"
                               step="0.1" min="0" max="5" value="{{ old('monaural_oscillation_hz', $monauralSettings['oscillation_hz'] ?? 0) }}"
                               placeholder="0">
                        <small class="form-text text-muted">Amplitude (±5 Hz max)</small>
                        @error('monaural_oscillation_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="monaural_oscillation_period_seconds">Cycle (seconds)</label>
                        <input type="number" name="monaural_oscillation_period_seconds" id="monaural_oscillation_period_seconds"
                               class="form-control @error('monaural_oscillation_period_seconds') is-invalid @enderror"
                               step="1" min="2" max="300" value="{{ old('monaural_oscillation_period_seconds', $monauralSettings['oscillation_period_seconds'] ?? 16) }}">
                        <small class="form-text text-muted">Time for one full oscillation</small>
                        @error('monaural_oscillation_period_seconds')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="monaural_volume">Volume (0–1) *</label>
                <div class="input-group">
                    <input type="number" name="monaural_volume" id="monaural_volume" 
                           class="form-control @error('monaural_volume') is-invalid @enderror"
                           step="0.01" min="0" max="1" value="{{ old('monaural_volume', $monauralSettings['volume'] ?? 0.15) }}"
                           placeholder="0.15" @if($monauralEnabled) required @endif>
                    <div class="input-group-append">
                        <span class="input-group-text">
                            <input type="range" name="monaural_volume_range" id="monaural_volume_range" 
                                   class="form-control-range" min="0" max="1" step="0.01" 
                                   value="{{ old('monaural_volume', $monauralSettings['volume'] ?? 0.15) }}" 
                                   style="width: 150px; margin: 0; cursor: pointer;"
                                   oninput="document.getElementById('monaural_volume').value = this.value">
                        </span>
                    </div>
                </div>
                <small class="form-text text-muted">Conservative default: 0.15 (15%)</small>
                @error('monaural_volume')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('monaural_enabled').addEventListener('change', function() {
        document.getElementById('monaural-settings').style.display = this.checked ? 'block' : 'none';
        if (this.checked) {
            document.getElementById('monaural_carrier_hz').setAttribute('required', 'required');
        } else {
            document.getElementById('monaural_carrier_hz').removeAttribute('required');
        }
    });
</script>

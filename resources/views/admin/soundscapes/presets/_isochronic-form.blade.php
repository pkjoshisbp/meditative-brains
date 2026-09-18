@php
    $isochronicSettings = $isochronicSettings ?? [];
    $isochronicEnabled = (bool) old('isochronic_enabled', $isochronicSettings['enabled'] ?? false);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Isochronic Tones</h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <div class="custom-control custom-checkbox">
                <input type="hidden" name="isochronic_enabled" value="0">
                <input type="checkbox" name="isochronic_enabled" id="isochronic_enabled" class="custom-control-input" value="1"
                       @checked($isochronicEnabled)>
                <label class="custom-control-label" for="isochronic_enabled">
                    Enable Isochronic Tones
                </label>
            </div>
            <small class="form-text text-muted">Single tone with amplitude modulation (pulsing)</small>
        </div>

        <div id="isochronic-settings" style="display: {{ $isochronicEnabled ? 'block' : 'none' }};">
            <input type="hidden" name="isochronic_source" value="generated">

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_carrier_hz">Carrier Frequency (Hz) *</label>
                        <input type="number" name="isochronic_carrier_hz" id="isochronic_carrier_hz" 
                               class="form-control @error('isochronic_carrier_hz') is-invalid @enderror"
                               step="1" min="40" max="1000" value="{{ old('isochronic_carrier_hz', $isochronicSettings['carrier_hz'] ?? 180) }}"
                               placeholder="180" @if($isochronicEnabled) required @endif>
                        <small class="form-text text-muted">Recommended: 180–200 Hz</small>
                        @error('isochronic_carrier_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_start_hz">Start Pulse Frequency (Hz) *</label>
                        <input type="number" name="isochronic_start_hz" id="isochronic_start_hz" 
                               class="form-control @error('isochronic_start_hz') is-invalid @enderror"
                               step="0.1" min="0.5" max="40" value="{{ old('isochronic_start_hz', $isochronicSettings['start_hz'] ?? 8) }}"
                               placeholder="8" @if($isochronicEnabled) required @endif>
                        <small class="form-text text-muted">Pulses per second at start</small>
                        @error('isochronic_start_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_end_hz">End Pulse Frequency (Hz) *</label>
                        <input type="number" name="isochronic_end_hz" id="isochronic_end_hz" 
                               class="form-control @error('isochronic_end_hz') is-invalid @enderror"
                               step="0.1" min="0.5" max="40" value="{{ old('isochronic_end_hz', $isochronicSettings['end_hz'] ?? 5) }}"
                               placeholder="5" @if($isochronicEnabled) required @endif>
                        <small class="form-text text-muted">Pulses per second at end</small>
                        @error('isochronic_end_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_duration_seconds">Duration (seconds) *</label>
                        <input type="number" name="isochronic_duration_seconds" id="isochronic_duration_seconds" 
                               class="form-control @error('isochronic_duration_seconds') is-invalid @enderror"
                               step="60" min="300" max="7200" value="{{ old('isochronic_duration_seconds', $isochronicSettings['duration_seconds'] ?? 1800) }}"
                               placeholder="1800" @if($isochronicEnabled) required @endif>
                        <small class="form-text text-muted">5–120 minutes</small>
                        @error('isochronic_duration_seconds')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_curve">Curve Type *</label>
                        <select name="isochronic_curve" id="isochronic_curve" 
                                class="form-control @error('isochronic_curve') is-invalid @enderror"
                                @if($isochronicEnabled) required @endif>
                            @foreach($curveTypes as $key => $label)
                                <option value="{{ $key }}" @if(old('isochronic_curve', $isochronicSettings['curve'] ?? 'smoothstep') === $key) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('isochronic_curve')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_pulse_shape">Pulse Shape *</label>
                        <select name="isochronic_pulse_shape" id="isochronic_pulse_shape" 
                                class="form-control @error('isochronic_pulse_shape') is-invalid @enderror"
                                @if($isochronicEnabled) required @endif>
                            @foreach($pulseShapes as $key => $label)
                                <option value="{{ $key }}" @if(old('isochronic_pulse_shape', $isochronicSettings['pulse_shape'] ?? 'smooth') === $key) selected @endif>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('isochronic_pulse_shape')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_oscillation_hz">Oscillation amplitude (Hz)</label>
                        <input type="number" name="isochronic_oscillation_hz" id="isochronic_oscillation_hz"
                               class="form-control @error('isochronic_oscillation_hz') is-invalid @enderror"
                               step="0.1" min="0" max="5" value="{{ old('isochronic_oscillation_hz', $isochronicSettings['oscillation_hz'] ?? 0) }}">
                        <small class="form-text text-muted">Used only for a continuous oscillation curve</small>
                        @error('isochronic_oscillation_hz')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_oscillation_period_seconds">Cycle (seconds)</label>
                        <input type="number" name="isochronic_oscillation_period_seconds" id="isochronic_oscillation_period_seconds"
                               class="form-control @error('isochronic_oscillation_period_seconds') is-invalid @enderror"
                               step="1" min="2" max="300" value="{{ old('isochronic_oscillation_period_seconds', $isochronicSettings['oscillation_period_seconds'] ?? 16) }}">
                        <small class="form-text text-muted">Time for one full oscillation</small>
                        @error('isochronic_oscillation_period_seconds')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_pulse_depth">Pulse Depth (0–1) *</label>
                        <div class="input-group">
                            <input type="number" name="isochronic_pulse_depth" id="isochronic_pulse_depth" 
                                   class="form-control @error('isochronic_pulse_depth') is-invalid @enderror"
                                   step="0.01" min="0" max="1" value="{{ old('isochronic_pulse_depth', $isochronicSettings['pulse_depth'] ?? 0.85) }}"
                                   placeholder="0.85" @if($isochronicEnabled) required @endif>
                            <div class="input-group-append">
                                <span class="input-group-text">
                                    <input type="range" id="isochronic_pulse_depth_range" 
                                           class="form-control-range" min="0" max="1" step="0.01" 
                                           value="{{ old('isochronic_pulse_depth', $isochronicSettings['pulse_depth'] ?? 0.85) }}" 
                                           style="width: 150px; margin: 0; cursor: pointer;"
                                           oninput="document.getElementById('isochronic_pulse_depth').value = this.value">
                                </span>
                            </div>
                        </div>
                        <small class="form-text text-muted">Amplitude modulation intensity</small>
                        @error('isochronic_pulse_depth')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="isochronic_volume">Volume (0–1) *</label>
                        <div class="input-group">
                            <input type="number" name="isochronic_volume" id="isochronic_volume" 
                                   class="form-control @error('isochronic_volume') is-invalid @enderror"
                                   step="0.01" min="0" max="1" value="{{ old('isochronic_volume', $isochronicSettings['volume'] ?? 0.12) }}"
                                   placeholder="0.12" @if($isochronicEnabled) required @endif>
                            <div class="input-group-append">
                                <span class="input-group-text">
                                    <input type="range" id="isochronic_volume_range" 
                                           class="form-control-range" min="0" max="1" step="0.01" 
                                           value="{{ old('isochronic_volume', $isochronicSettings['volume'] ?? 0.12) }}" 
                                           style="width: 150px; margin: 0; cursor: pointer;"
                                           oninput="document.getElementById('isochronic_volume').value = this.value">
                                </span>
                            </div>
                        </div>
                        <small class="form-text text-muted">Conservative default: 0.12 (12%)</small>
                        @error('isochronic_volume')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('isochronic_enabled').addEventListener('change', function() {
        document.getElementById('isochronic-settings').style.display = this.checked ? 'block' : 'none';
    });
</script>

@php
    $natureSettings = $natureSettings ?? [];
    $natureEnabled = (bool) old('nature_enabled', $natureSettings['enabled'] ?? false);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Nature Sounds & Background</h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <div class="custom-control custom-checkbox">
                <input type="hidden" name="nature_enabled" value="0">
                <input type="checkbox" name="nature_enabled" id="nature_enabled" class="custom-control-input" value="1"
                       @checked($natureEnabled)>
                <label class="custom-control-label" for="nature_enabled">
                    Enable Nature Track
                </label>
            </div>
            <small class="form-text text-muted">Overlay nature sounds like rain, water, forest ambience</small>
        </div>

        <div id="nature-settings" style="display: {{ $natureEnabled ? 'block' : 'none' }};">
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group">
                        <label for="nature_track_slug">Track Slug</label>
                        <input type="text" name="nature_track_slug" id="nature_track_slug" 
                               class="form-control @error('nature_track_slug') is-invalid @enderror"
                               value="{{ old('nature_track_slug', $natureSettings['track_slug'] ?? '') }}"
                               placeholder="e.g., water-stream, rain, forest">
                        <small class="form-text text-muted">Track slug from your soundscape library</small>
                        @error('nature_track_slug')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="nature_volume">Volume (0–1)</label>
                        <div class="input-group">
                            <input type="number" name="nature_volume" id="nature_volume" 
                                   class="form-control @error('nature_volume') is-invalid @enderror"
                                   step="0.01" min="0" max="1" value="{{ old('nature_volume', $natureSettings['volume'] ?? 0.18) }}"
                                   placeholder="0.18">
                            <div class="input-group-append">
                                <span class="input-group-text">
                                    <input type="range" id="nature_volume_range" 
                                           class="form-control-range" min="0" max="1" step="0.01" 
                                           value="{{ old('nature_volume', $natureSettings['volume'] ?? 0.18) }}" 
                                           style="width: 120px; margin: 0; cursor: pointer;"
                                           oninput="document.getElementById('nature_volume').value = this.value">
                                </span>
                            </div>
                        </div>
                        @error('nature_volume')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('nature_enabled').addEventListener('change', function() {
        document.getElementById('nature-settings').style.display = this.checked ? 'block' : 'none';
    });
</script>

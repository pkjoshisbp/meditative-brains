@extends('adminlte::page')

@section('title', 'Create Dynamic Soundscape Preset')

@section('content_header')
    <h1>Create Dynamic Soundscape Preset</h1>
@stop

@section('content')
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif
    <div class="row">
        <div class="col-md-8">
            <form action="{{ route('admin.soundscape-presets.store') }}" method="POST" class="form-horizontal">
                @csrf

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Basic Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">Preset Name *</label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                                   value="{{ old('name') }}" placeholder="e.g., Deep Sleep" required>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select name="category" id="category" class="form-control @error('category') is-invalid @enderror" required>
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" @if(old('category') === $key) selected @endif>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="suggested_use">Suggested Use</label>
                            <textarea name="suggested_use" id="suggested_use" class="form-control @error('suggested_use') is-invalid @enderror" 
                                      rows="2" placeholder="e.g., Gradual evening relaxation">{{ old('suggested_use') }}</textarea>
                            @error('suggested_use')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" 
                                      rows="3" placeholder="Detailed description of this preset">{{ old('description') }}</textarea>
                            @error('description')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" id="is_active" class="custom-control-input" value="1" 
                                       @if(old('is_active', true)) checked @endif>
                                <label class="custom-control-label" for="is_active">
                                    Active (available to users)
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="hidden" name="is_featured" value="0">
                                <input type="checkbox" name="is_featured" id="is_featured" class="custom-control-input" value="1" 
                                       @if(old('is_featured')) checked @endif>
                                <label class="custom-control-label" for="is_featured">
                                    Featured (highlight in app)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                @include('admin.soundscapes.presets._monaural-form')
                @include('admin.soundscapes.presets._isochronic-form')
                @include('admin.soundscapes.presets._nature-form')
                @include('admin.soundscapes.presets._noise-form')

                <div class="card">
                    <div class="card-footer">
                        <a href="{{ route('admin.soundscape-presets.index') }}" class="btn btn-default">Cancel</a>
                        <button type="submit" class="btn btn-primary float-right">Create Preset</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Frequency Guidelines</h3>
                </div>
                <div class="card-body">
                    <h6>Monaural & Isochronic</h6>
                    <ul class="list-unstyled text-sm">
                        <li><strong>0.5–4 Hz:</strong> Deep relaxation, sleep</li>
                        <li><strong>4–7 Hz:</strong> Meditation, calm</li>
                        <li><strong>8–12 Hz:</strong> Relaxed focus</li>
                        <li><strong>13–30 Hz:</strong> Alert, active work</li>
                    </ul>

                    <h6 class="mt-3">Carrier Frequency</h6>
                    <ul class="list-unstyled text-sm">
                        <li>Most common: <strong>180–200 Hz</strong></li>
                        <li>Conservative range: <strong>120–400 Hz</strong></li>
                    </ul>

                    <h6 class="mt-3">Safety Notes</h6>
                    <p class="text-muted text-sm">
                        Listening volume and duration matter more than exact frequencies.
                        WHO recommends keeping personal device volume below ~60%.
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Examples</h3>
                </div>
                <div class="card-body text-sm">
                    <p><strong>Sleep (Monaural):</strong></p>
                    <ul class="text-muted">
                        <li>5.0 → 0.8 Hz</li>
                        <li>45 minutes</li>
                        <li>Carrier: 180 Hz</li>
                    </ul>

                    <p class="mt-2"><strong>Focus (Monaural):</strong></p>
                    <ul class="text-muted">
                        <li>7.6–8.0 Hz oscillation</li>
                        <li>60 minutes</li>
                        <li>Carrier: 180 Hz</li>
                    </ul>

                    <p class="mt-2"><strong>Meditation (Isochronic):</strong></p>
                    <ul class="text-muted">
                        <li>8.0 → 5.0 Hz</li>
                        <li>30 minutes</li>
                        <li>Pulse depth: 0.85</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@stop

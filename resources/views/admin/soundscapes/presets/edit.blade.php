@extends('adminlte::page')

@section('title', 'Edit Dynamic Soundscape Preset')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1>Edit: {{ $preset->name }}</h1>
        </div>
        <div class="col-sm-6">
            <a href="{{ route('admin.soundscape-presets.index') }}" class="btn btn-secondary float-right">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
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
            <form action="{{ route('admin.soundscape-presets.update', $preset) }}" method="POST" class="form-horizontal">
                @csrf
                @method('PATCH')

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Basic Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">Preset Name *</label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                                   value="{{ old('name', $preset->name) }}" required>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select name="category" id="category" class="form-control @error('category') is-invalid @enderror" required>
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" @if(old('category', $preset->category) === $key) selected @endif>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="suggested_use">Suggested Use</label>
                            <textarea name="suggested_use" id="suggested_use" class="form-control @error('suggested_use') is-invalid @enderror" 
                                      rows="2">{{ old('suggested_use', $preset->suggested_use) }}</textarea>
                            @error('suggested_use')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" 
                                      rows="3">{{ old('description', $preset->description) }}</textarea>
                            @error('description')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" id="is_active" class="custom-control-input" value="1" 
                                       @if(old('is_active', $preset->is_active)) checked @endif>
                                <label class="custom-control-label" for="is_active">
                                    Active
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="hidden" name="is_featured" value="0">
                                <input type="checkbox" name="is_featured" id="is_featured" class="custom-control-input" value="1" 
                                       @if(old('is_featured', $preset->is_featured)) checked @endif>
                                <label class="custom-control-label" for="is_featured">
                                    Featured
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                @include('admin.soundscapes.presets._monaural-form', [
                    'monauralSettings' => $preset->settings['monaural'] ?? []
                ])
                @include('admin.soundscapes.presets._isochronic-form', [
                    'isochronicSettings' => $preset->settings['isochronic'] ?? []
                ])
                @include('admin.soundscapes.presets._nature-form', [
                    'natureSettings' => $preset->settings['nature'] ?? []
                ])
                @include('admin.soundscapes.presets._noise-form', [
                    'noiseSettings' => $preset->settings['noise'] ?? [],
                    'voiceSettings' => $preset->settings['voice'] ?? []
                ])

                <div class="card">
                    <div class="card-footer">
                        <a href="{{ route('admin.soundscape-presets.index') }}" class="btn btn-default">Cancel</a>
                        <button type="submit" class="btn btn-primary float-right">Update Preset</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-md-4">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Preset Info</h3>
                </div>
                <div class="card-body">
                    <p><strong>Key:</strong> <code>{{ $preset->key }}</code></p>
                    <p><strong>Created:</strong> {{ $preset->created_at->format('M d, Y H:i') }}</p>
                    <p><strong>Updated:</strong> {{ $preset->updated_at->format('M d, Y H:i') }}</p>
                </div>
            </div>

            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">Quick Actions</h3>
                </div>
                <div class="card-body">
                    @if($preset->is_active)
                        <form action="{{ route('admin.soundscape-presets.toggle-active', $preset) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-block btn-danger btn-sm">
                                <i class="fas fa-circle"></i> Deactivate
                            </button>
                        </form>
                    @else
                        <form action="{{ route('admin.soundscape-presets.toggle-active', $preset) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-block btn-success btn-sm">
                                <i class="fas fa-check-circle"></i> Activate
                            </button>
                        </form>
                    @endif

                    @if($preset->is_featured)
                        <form action="{{ route('admin.soundscape-presets.toggle-featured', $preset) }}" method="POST" class="mt-2">
                            @csrf
                            <button type="submit" class="btn btn-block btn-outline-warning btn-sm">
                                <i class="fas fa-star"></i> Unfeature
                            </button>
                        </form>
                    @else
                        <form action="{{ route('admin.soundscape-presets.toggle-featured', $preset) }}" method="POST" class="mt-2">
                            @csrf
                            <button type="submit" class="btn btn-block btn-warning btn-sm">
                                <i class="far fa-star"></i> Feature
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card card-danger">
                <div class="card-header">
                    <h3 class="card-title">Danger Zone</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.soundscape-presets.destroy', $preset) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-block btn-danger btn-sm" onclick="return confirm('Are you sure? This cannot be undone.')">
                            <i class="fas fa-trash"></i> Delete Preset
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@extends('adminlte::page')

@section('title', 'Dynamic Soundscape Presets')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1>Dynamic Soundscape Presets</h1>
        </div>
        <div class="col-sm-6">
            <a href="{{ route('admin.soundscape-presets.create') }}" class="btn btn-primary float-right">
                <i class="fas fa-plus"></i> New Preset
            </a>
        </div>
    </div>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Presets</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            @if($presets->isEmpty())
                <p class="text-muted">No presets found. <a href="{{ route('admin.soundscape-presets.create') }}">Create one now</a>.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Featured</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($presets as $preset)
                                <tr>
                                    <td>
                                        <strong>{{ $preset->name }}</strong>
                                        @if($preset->suggested_use)
                                            <br><small class="text-muted">{{ $preset->suggested_use }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-info">{{ ucfirst($preset->category) }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $types = [];
                                            if($preset->settings['monaural']['enabled'] ?? false) $types[] = 'Monaural';
                                            if($preset->settings['isochronic']['enabled'] ?? false) $types[] = 'Isochronic';
                                            if($preset->settings['nature']['enabled'] ?? false) $types[] = 'Nature';
                                            if($preset->settings['noise']['enabled'] ?? false) $types[] = 'Noise';
                                        @endphp
                                        <small>{{ implode(', ', $types) ?: 'Custom' }}</small>
                                    </td>
                                    <td>
                                        @if($preset->is_active)
                                            <form action="{{ route('admin.soundscape-presets.toggle-active', $preset) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-success" title="Click to deactivate">
                                                    <i class="fas fa-check-circle"></i> Active
                                                </button>
                                            </form>
                                        @else
                                            <form action="{{ route('admin.soundscape-presets.toggle-active', $preset) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-danger" title="Click to activate">
                                                    <i class="fas fa-circle"></i> Inactive
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                    <td>
                                        @if($preset->is_featured)
                                            <form action="{{ route('admin.soundscape-presets.toggle-featured', $preset) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-warning" title="Click to unfeature">
                                                    <i class="fas fa-star"></i> Featured
                                                </button>
                                            </form>
                                        @else
                                            <form action="{{ route('admin.soundscape-presets.toggle-featured', $preset) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-secondary" title="Click to feature">
                                                    <i class="far fa-star"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.soundscape-presets.edit', $preset) }}" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.soundscape-presets.destroy', $preset) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $presets->links() }}
                </div>
            @endif
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3 class="card-title">Preset Structure Guide</h3>
        </div>
        <div class="card-body">
            <p><strong>Dynamic Presets</strong> allow you to define backend-driven soundscape configurations that the Flutter app can use directly without downloading audio files.</p>
            
            <h5>Monaural Beats</h5>
            <p>Creates beat frequencies by mixing two tones:</p>
            <ul>
                <li><strong>Start/End Hz:</strong> 0.5–40 Hz (beat frequency)</li>
                <li><strong>Carrier Hz:</strong> 40–1000 Hz (audible tone frequency)</li>
                <li><strong>Duration:</strong> 5–120 minutes</li>
                <li><strong>Curve Types:</strong> Linear, Smoothstep (easing), or Oscillating</li>
            </ul>

            <h5>Isochronic Tones</h5>
            <p>Creates pulsed tones using amplitude modulation:</p>
            <ul>
                <li><strong>Pulse Frequency:</strong> 0.5–40 Hz (pulses per second)</li>
                <li><strong>Pulse Depth:</strong> 0–1 (amplitude modulation intensity)</li>
                <li><strong>Pulse Shape:</strong> Smooth or Sharp</li>
            </ul>

            <h5>Examples</h5>
            <ul>
                <li><strong>Deep Sleep:</strong> Monaural 5→0.8 Hz over 45 minutes, pink noise overlay</li>
                <li><strong>Focus:</strong> Continuous monaural oscillation at 7.6–8 Hz</li>
                <li><strong>Meditation:</strong> Isochronic 8→5 Hz + nature sounds</li>
            </ul>

            <p class="text-muted"><strong>Note:</strong> All preset values are recommendations only and not medical/therapeutic claims.</p>
        </div>
    </div>
@stop

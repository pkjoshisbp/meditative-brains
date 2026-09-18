@extends('adminlte::page')

@section('title', 'Sound Layer Library')

@section('content_header')
    <h1><i class="fas fa-wave-square mr-2"></i>Sound Layer Library</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <div class="callout callout-info">
        <h5>Flutter mixes these files locally</h5>
        <p class="mb-0">
            The API only distributes small loop files. Core tracks are downloaded and cached by the app;
            no mobile request generates or mixes audio on the server. Preset names and frequencies are
            listening options, not medical claims.
        </p>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="small-box bg-info">
                <div class="inner"><h3>{{ $tracks->count() }}</h3><p>Total layer tracks</p></div>
                <div class="icon"><i class="fas fa-wave-square"></i></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="small-box bg-success">
                <div class="inner"><h3>{{ number_format($coreSizeBytes / 1048576, 2) }} MB</h3><p>Core app download</p></div>
                <div class="icon"><i class="fas fa-download"></i></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="small-box bg-secondary">
                <div class="inner"><h3>{{ number_format($totalSizeBytes / 1048576, 2) }} MB</h3><p>Complete library</p></div>
                <div class="icon"><i class="fas fa-hdd"></i></div>
            </div>
        </div>
    </div>

    <div class="card card-success">
        <div class="card-header"><h3 class="card-title">Create the common compact library</h3></div>
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                Generates 38 common 30-second mono M4A loops: 16 isochronic, 9 monaural,
                10 Solfeggio, and white/pink/brown noise. Existing slugs are skipped.
            </div>
            <form method="POST" action="{{ route('admin.soundscape-layers.generate-common') }}"
                  onsubmit="return confirm('Generate every missing common layer track?')">
                @csrf
                <button class="btn btn-success text-nowrap"><i class="fas fa-magic mr-1"></i>Generate Missing Library</button>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card card-primary">
                <div class="card-header"><h3 class="card-title">Generate one layer with FFmpeg</h3></div>
                <form method="POST" action="{{ route('admin.soundscape-layers.generate') }}">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-5 form-group">
                                <label>Name</label>
                                <input class="form-control" name="name" value="{{ old('name') }}" placeholder="Isochronic 9 Hz" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Type</label>
                                <select class="form-control" id="generated_type" name="type" required>
                                    @foreach($generatableTypes as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Length</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="duration_seconds" value="30" min="10" max="120" required>
                                    <div class="input-group-append"><span class="input-group-text">sec</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3 form-group generated-beat">
                                <label>Beat Hz</label><input type="number" step="0.1" class="form-control" name="beat_hz" value="8">
                            </div>
                            <div class="col-md-3 form-group generated-carrier">
                                <label>Carrier Hz</label><input type="number" step="0.1" class="form-control" name="carrier_hz" value="200">
                            </div>
                            <div class="col-md-3 form-group generated-frequency d-none">
                                <label>Frequency Hz</label><input type="number" step="0.1" class="form-control" name="frequency_hz" value="528">
                            </div>
                            <div class="col-md-3 form-group generated-noise d-none">
                                <label>Noise color</label>
                                <select class="form-control" name="noise_color">
                                    @foreach($noiseColors as $color)<option value="{{ $color }}">{{ ucfirst($color) }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Default app volume</label>
                                <input type="number" step="0.01" min="0" max="1" class="form-control" name="default_volume" value="0.08" required>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Sort order</label><input type="number" class="form-control" name="sort_order" value="0" min="0">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea class="form-control" name="description" rows="2" maxlength="1000">{{ old('description') }}</textarea>
                        </div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="generated_core" name="is_core" value="1">
                            <label class="custom-control-label" for="generated_core">Core track: Flutter should download it automatically</label>
                        </div>
                    </div>
                    <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-wave-square mr-1"></i>Generate Track</button></div>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title">Upload a custom loop</h3></div>
                <form method="POST" action="{{ route('admin.soundscape-layers.upload') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                        <div class="form-group"><label>Name</label><input class="form-control" name="name" required></div>
                        <div class="form-group">
                            <label>Type</label>
                            <select class="form-control" name="type">@foreach($types as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select>
                        </div>
                        <div class="form-group"><label>Audio file</label><input type="file" class="form-control-file" name="audio_file" accept=".mp3,.aac,.m4a,.wav,.ogg" required></div>
                        <small class="form-text text-muted mb-3">Use the Nature type for water streams, birds, rain, forest ambience, ocean waves, and similar environmental loops.</small>
                        <div class="form-group"><label>Default app volume</label><input type="number" step="0.01" min="0" max="1" class="form-control" name="default_volume" value="0.08" required></div>
                        <div class="form-group"><label>Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="upload_core" name="is_core" value="1">
                            <label class="custom-control-label" for="upload_core">Core automatic download</label>
                        </div>
                    </div>
                    <div class="card-footer"><button class="btn btn-outline-primary"><i class="fas fa-upload mr-1"></i>Upload and Normalize</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Available Flutter layer assets</h3></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Track</th><th>Parameters</th><th>File</th><th>Flags and defaults</th><th>Description</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                @forelse($tracks as $track)
                    <tr>
                        <td><span class="badge badge-info">{{ $track->type }}</span><br><strong>{{ $track->name }}</strong><br><small><code>{{ $track->slug }}</code></small></td>
                        <td class="small">
                            @if($track->beat_hz)<div>Beat: {{ $track->beat_hz }} Hz</div>@endif
                            @if($track->carrier_hz)<div>Carrier: {{ $track->carrier_hz }} Hz</div>@endif
                            @if($track->frequency_hz)<div>Frequency: {{ $track->frequency_hz }} Hz</div>@endif
                            @if($track->noise_color)<div>Color: {{ ucfirst($track->noise_color) }}</div>@endif
                        </td>
                        <td class="small">{{ number_format($track->size_bytes / 1024) }} KB<br>{{ number_format($track->duration_ms / 1000, 1) }} sec<br>{{ strtoupper($track->format) }}</td>
                        <td style="min-width:220px">
                            <form id="layer-update-{{ $track->id }}" method="POST" action="{{ route('admin.soundscape-layers.update', $track) }}">
                                @csrf
                                <div class="input-group input-group-sm mb-1">
                                    <div class="input-group-prepend"><span class="input-group-text">Vol</span></div>
                                    <input class="form-control" type="number" name="default_volume" value="{{ $track->default_volume }}" min="0" max="1" step="0.01">
                                    <div class="input-group-prepend"><span class="input-group-text">Order</span></div>
                                    <input class="form-control" type="number" name="sort_order" value="{{ $track->sort_order }}" min="0">
                                </div>
                                <label class="mr-2 small"><input type="checkbox" name="is_core" value="1" @checked($track->is_core)> Core</label>
                                <label class="small"><input type="checkbox" name="is_active" value="1" @checked($track->is_active)> Active</label>
                                <button class="btn btn-xs btn-outline-primary ml-1">Save</button>
                            </form>
                        </td>
                        <td style="min-width:240px">
                            <textarea form="layer-update-{{ $track->id }}" class="form-control form-control-sm" name="description" rows="3" maxlength="1000">{{ $track->description }}</textarea>
                        </td>
                        <td class="text-right text-nowrap">
                            <a class="btn btn-xs btn-outline-info" target="_blank" href="{{ route('admin.soundscape-layers.preview', $track) }}"><i class="fas fa-play"></i></a>
                            <form class="d-inline" method="POST" action="{{ route('admin.soundscape-layers.delete', $track) }}" onsubmit="return confirm('Delete {{ $track->name }}?')">
                                @csrf<button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted p-4">No layer tracks yet. Generate the common library above.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('js')
<script>
    function updateGeneratedFields() {
        var type = document.getElementById('generated_type').value;
        document.querySelector('.generated-beat').classList.toggle('d-none', !['isochronic', 'monaural'].includes(type));
        document.querySelector('.generated-carrier').classList.toggle('d-none', !['isochronic', 'monaural'].includes(type));
        document.querySelector('.generated-frequency').classList.toggle('d-none', type !== 'solfeggio');
        document.querySelector('.generated-noise').classList.toggle('d-none', type !== 'noise');
    }
    document.getElementById('generated_type').addEventListener('change', updateGeneratedFields);
    updateGeneratedFields();
</script>
@stop

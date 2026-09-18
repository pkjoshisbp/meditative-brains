<div>
    @if(session()->has('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session()->has('warning')) <div class="alert alert-warning">{{ session('warning') }}</div> @endif

        <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">{{ $editingId ? 'Edit playlist' : 'Create ready-to-use playlist' }}</h3></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label>Name</label><input wire:model="name" class="form-control @error('name') is-invalid @enderror">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Display order</label><input type="number" min="0" wire:model="sortOrder" class="form-control">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Suggested duration</label><div class="input-group"><input type="number" min="1" max="1440" wire:model="durationMinutes" class="form-control"><div class="input-group-append"><span class="input-group-text">min</span></div></div>
                    </div>
                    <div class="col-md-2 d-flex align-items-center"><div class="custom-control custom-switch mt-3">
                        <input id="playlistPublished" type="checkbox" wire:model="isPublished" class="custom-control-input">
                        <label for="playlistPublished" class="custom-control-label">Published in app</label>
                    </div></div>
                </div>
                <div class="form-group"><label>Description</label><textarea wire:model="description" rows="2" class="form-control"></textarea></div>

                <h5 class="mt-3">TTS content <small class="text-muted">(selection order is preserved within each section)</small></h5>
                <p class="text-muted small mb-2">Choose complete storefront categories, individual tracks created under TTS Messages, or both.</p>
                @error('ttsSelection') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                @error('productIds') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                @error('ttsTrackIds') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                <h6>Whole categories (TTS Products)</h6>
                <div class="row" style="max-height:260px;overflow:auto">
                    @forelse($products as $product)
                        <div class="col-md-4"><div class="d-flex align-items-start mb-2">
                            <div class="custom-control custom-checkbox flex-grow-1">
                                <input id="playlistProduct{{ $product['id'] }}" type="checkbox" value="{{ $product['id'] }}" wire:model="productIds" class="custom-control-input">
                                <label for="playlistProduct{{ $product['id'] }}" class="custom-control-label">{{ $product['name'] }} <small class="text-muted">{{ $product['language'] }}</small></label>
                            </div>
                            <input title="Playback order" aria-label="Playback order for {{ $product['name'] }}" type="number" min="1" wire:model="productOrders.{{ $product['id'] }}" class="form-control form-control-sm ml-2" style="width:65px">
                        </div></div>
                    @empty <div class="col-12 text-muted">No active TTS products are available.</div> @endforelse
                </div>

                <h6 class="mt-3">Individual tracks (TTS Messages)</h6>
                <div class="row" style="max-height:260px;overflow:auto">
                    @forelse($ttsTracks as $track)
                        <div class="col-md-4"><div class="d-flex align-items-start mb-2">
                            <div class="custom-control custom-checkbox flex-grow-1">
                                <input id="playlistTtsTrack{{ $track['id'] }}" type="checkbox" value="{{ $track['id'] }}" wire:model="ttsTrackIds" class="custom-control-input">
                                <label for="playlistTtsTrack{{ $track['id'] }}" class="custom-control-label">
                                    {{ $track['category'] }} — {{ $track['name'] }}
                                    <small class="text-muted">{{ $track['language'] }} · {{ $track['audio_count'] }} audio</small>
                                </label>
                            </div>
                            <input title="Playback order" aria-label="Playback order for {{ $track['name'] }}" type="number" min="1" wire:model="ttsTrackOrders.{{ $track['id'] }}" class="form-control form-control-sm ml-2" style="width:65px">
                        </div></div>
                    @empty <div class="col-12 text-muted">No generated TTS message tracks are available.</div> @endforelse
                </div>

                <hr><h5>Message playback</h5>
                <div class="row">
                    <div class="col-md-3 form-group"><label>Gap between messages (seconds)</label><input type="number" min="0" wire:model="messageIntervalSeconds" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>Repeat each message</label><input type="number" min="1" max="20" wire:model="repeatCount" class="form-control"></div>
                    <div class="col-md-3 form-group"><label>Gap between message repeats</label><input type="number" min="0" wire:model="repeatMessageIntervalSeconds" class="form-control"></div>
                    <div class="col-md-3 form-group"><label>Gap before playlist repeats</label><input type="number" min="0" wire:model="repeatIntervalSeconds" class="form-control"></div>
                </div>
                <div class="row">
                    <div class="col-md-2 custom-control custom-checkbox ml-2"><input id="loopPlaylist" type="checkbox" wire:model="loopPlaylist" class="custom-control-input"><label for="loopPlaylist" class="custom-control-label">Loop playlist</label></div>
                    <div class="col-md-2 custom-control custom-checkbox"><input id="fadeIn" type="checkbox" wire:model="fadeIn" class="custom-control-input"><label for="fadeIn" class="custom-control-label">Fade in</label></div>
                    <div class="col-md-2 custom-control custom-checkbox"><input id="fadeOut" type="checkbox" wire:model="fadeOut" class="custom-control-input"><label for="fadeOut" class="custom-control-label">Fade out</label></div>
                </div>

                <hr><h5>Independent audio mix</h5>
                <div class="row">
                    <div class="col-md-5 form-group"><label>Background music</label><select wire:model="backgroundMusicTrack" class="form-control"><option value="">None</option>@foreach($backgroundTracks as $track)<option value="{{ $track['id'] }}">{{ $track['name'] }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>Music volume</label><input type="number" step="0.01" min="0" max="1" wire:model="backgroundMusicVolume" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>Voice volume</label><input type="number" step="0.01" min="0" max="1" wire:model="voiceVolume" class="form-control"></div>
                    <div class="col-md-2 d-flex align-items-center"><div class="custom-control custom-switch"><input id="musicLoop" type="checkbox" wire:model="backgroundMusicLoop" class="custom-control-input"><label for="musicLoop" class="custom-control-label">Loop music</label></div></div>
                </div>

                <h6>Sound layers</h6>
                <div class="row">
                    @forelse($layers as $layer)
                        <div class="col-md-4 mb-2"><div class="input-group input-group-sm">
                            <div class="input-group-prepend"><div class="input-group-text"><input type="checkbox" wire:model="layerSelections.{{ $layer['id'] }}"></div></div>
                            <div class="form-control"><strong>{{ $layer['name'] }}</strong> <small class="text-muted">{{ $layer['type'] }}</small></div>
                            <input aria-label="Volume" title="Volume" type="number" step="0.01" min="0" max="1" wire:model="layerVolumes.{{ $layer['id'] }}" class="form-control" style="max-width:85px">
                        </div></div>
                    @empty <div class="col-12 text-muted">No active sound layers are available.</div> @endforelse
                </div>
            </div>
            <div class="card-footer">
                <button wire:click="save" wire:loading.attr="disabled" class="btn btn-primary"><i class="fas fa-save"></i> {{ $editingId ? 'Update' : 'Create' }}</button>
                @if($editingId)<button wire:click="cancelEdit" class="btn btn-secondary">Cancel</button>@endif
            </div>
        </div>

        <div class="card card-outline">
            <div class="card-header"><h3 class="card-title">Ready playlists</h3></div>
            <div class="card-body p-0"><table class="table table-sm table-bordered mb-0">
                <thead><tr><th>Order</th><th>Name</th><th>Tracks</th><th>Layers</th><th>Used by nudges</th><th>Published</th><th>Actions</th></tr></thead>
                <tbody>@forelse($playlists as $playlist)<tr>
                    <td>{{ $playlist['sort_order'] }}</td><td>{{ $playlist['name'] }}</td><td>{{ $playlist['products_count'] + $playlist['tts_tracks_count'] }}</td><td>{{ $playlist['layers_count'] }}</td><td>{{ $playlist['daily_nudge_blocks_count'] }}</td>
                    <td><button wire:click="togglePublished({{ $playlist['id'] }})" class="btn btn-xs {{ $playlist['is_published'] ? 'btn-success' : 'btn-secondary' }}">{{ $playlist['is_published'] ? 'Yes' : 'No' }}</button></td>
                    <td><button wire:click="edit({{ $playlist['id'] }})" class="btn btn-xs btn-warning"><i class="fas fa-edit"></i></button> <button wire:click="delete({{ $playlist['id'] }})" wire:confirm="Delete this playlist?" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button></td>
                </tr>@empty<tr><td colspan="7" class="text-muted p-3">No ready playlists yet.</td></tr>@endforelse</tbody>
            </table></div>
        </div>
    <div class="alert alert-info"><strong>App API:</strong> <code>GET /api/daily-nudges/ready-programs</code>. User-created synced playlists use <code>/api/mental-fitness/playlists</code>.</div>
</div>

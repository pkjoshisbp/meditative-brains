<div>
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header"><strong>{{ $editingId ? 'Edit update' : 'Add content update' }}</strong></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Section</label>
                    <select wire:model="section" class="form-select">
                        <option value="new_this_week">New this week</option>
                        <option value="recently_added">Recently added</option>
                        <option value="coming_next">Coming next</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Title</label>
                    <input wire:model="title" class="form-control">
                    @error('title')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Badge</label>
                    <input wire:model="badge" class="form-control" placeholder="New, Soon, Oct 15">
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea wire:model="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Action URL (optional)</label>
                    <input wire:model="action_url" class="form-control" placeholder="/library or https://...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Available on</label>
                    <input type="date" wire:model="available_on" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sort</label>
                    <input type="number" wire:model="sort_order" class="form-control" min="0">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="checkbox" wire:model="is_active" class="form-check-input" id="update-active">
                        <label class="form-check-label" for="update-active">Active</label>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <button wire:click="save" class="btn btn-primary">{{ $editingId ? 'Update' : 'Publish' }}</button>
                @if($editingId)<button wire:click="resetForm" class="btn btn-outline-secondary ms-2">Cancel</button>@endif
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header"><strong>App content update feed</strong></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Section</th><th>Title</th><th>Date</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ str_replace('_',' ',ucfirst($item->section)) }}</td>
                        <td><strong>{{ $item->title }}</strong><div class="small text-muted">{{ $item->description }}</div></td>
                        <td>{{ $item->available_on?->format('d M Y') ?: '—' }}</td>
                        <td><span class="badge {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $item->is_active ? 'Visible' : 'Hidden' }}</span></td>
                        <td class="text-nowrap">
                            <button wire:click="edit({{ $item->id }})" class="btn btn-sm btn-outline-primary">Edit</button>
                            <button wire:click="toggle({{ $item->id }})" class="btn btn-sm btn-outline-secondary">{{ $item->is_active ? 'Hide' : 'Show' }}</button>
                            <button wire:click="delete({{ $item->id }})" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this item?')">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No updates published yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

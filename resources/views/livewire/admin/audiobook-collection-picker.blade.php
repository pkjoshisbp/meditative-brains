<div class="row mt-2 align-items-end">
    <div class="col-md-4 mb-2">
        <label for="audiobook-collection-filter" class="small font-weight-bold mb-1">Collection</label>
        <select id="audiobook-collection-filter" class="form-control"
                wire:model.live="collectionFilter"
                wire:loading.attr="disabled" wire:target="loadBook">
            <option value="">All collections</option>
            @foreach ($collectionGroups as $collection)
                <option value="{{ $collection['key'] }}">
                    {{ $collection['name'] }} ({{ $collection['books_count'] }} {{ $collection['books_count'] === 1 ? 'book' : 'books' }})
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-8 mb-2">
        <label for="saved-audiobook-narration" class="small font-weight-bold mb-1">Book and narration</label>
        <select id="saved-audiobook-narration" class="form-control"
                wire:key="saved-book-picker-{{ $collectionFilter ?: 'all' }}"
                wire:change="loadBook($event.target.value)"
                wire:loading.attr="disabled" wire:target="collectionFilter,loadBook">
            <option value="" disabled @selected(!$selectedBookVisible)>— Select a saved narration —</option>
            @foreach ($visibleCollectionGroups as $collection)
                <optgroup label="{{ $collection['name'] }}">
                    @foreach ($collection['variants'] as $sb)
                        <option value="{{ $sb['id'] }}" @selected((int) ($savedBookId ?? 0) === (int) $sb['id'])>
                            @if ($collection['key'] !== 'standalone'){{ $sb['collection_position'] }}. @endif{{ $sb['book_title'] }} — {{ $sb['label'] ?? ($sb['summary'] ?? 'Default narration') }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <small class="text-muted d-block">
            {{ $visibleBookCount }} {{ $visibleBookCount === 1 ? 'book' : 'books' }} · {{ $visibleNarrationCount }} {{ $visibleNarrationCount === 1 ? 'narration' : 'narrations' }}.
            Choose a collection, then load each book's narration in order. Generation buttons apply to the loaded narration.
        </small>
        @if ($loadedSavedVariant)
            <div class="small mt-1">
                <strong>Loaded:</strong> {{ $loadedSavedVariant['book_title'] }} — {{ $loadedSavedVariant['label'] }}
                <span class="badge badge-info">{{ $loadedSavedVariant['collection_name'] }}</span>
                @if ($loadedSavedVariant['collection_key'] !== 'standalone')
                    <span class="text-muted">Book {{ $loadedSavedVariant['collection_position'] }}</span>
                @endif
            </div>
            @if (!$selectedBookVisible)
                <small class="text-warning d-block mt-1">
                    The loaded book belongs to another collection. Load a narration from this list to switch books.
                </small>
            @endif
        @endif
    </div>
</div>

<div class="card mb-3">
 <div class="card-header"><h5 class="mb-0">Audiobook collection settings</h5></div>
 <div class="card-body">
  <p class="text-muted small">For the short audiobook collections. Leave the title key and narration empty for existing music and Practicing Happiness products.</p>
  <div class="row g-3">
   <div class="col-md-5"><label class="form-label">Display title</label><input wire:model="display_title" class="form-control">@error('display_title')<span class="text-danger">{{ $message }}</span>@enderror</div>
   <div class="col-md-4"><label class="form-label">Stable title key</label><input wire:model="catalogue_key" class="form-control" placeholder="practicing-confidence">@error('catalogue_key')<span class="text-danger">{{ $message }}</span>@enderror</div>
   <div class="col-md-3"><label class="form-label">Narration</label><select wire:model.live="edition_language" class="form-control"><option value="">Not a collection edition</option><option value="en-IN">English (India)</option><option value="en-US">English (US)</option></select>@error('edition_language')<span class="text-danger">{{ $message }}</span>@enderror</div>
  </div>
  <div class="d-flex gap-4 flex-wrap mt-3">
   <label><input type="checkbox" wire:model.live="is_bundle"> Collection bundle</label>
   <label><input type="checkbox" wire:model="is_purchasable"> Enable purchasing when release checks pass</label>
   @if(!$is_bundle)<label><input type="checkbox" wire:model="editorial_ready"> Final editorial audit approved</label>@endif
  </div>
  @error('is_bundle')<p class="text-danger">{{ $message }}</p>@enderror
  @if($is_bundle)
   <hr><p class="small">Select the five individual books from this category and narration, then arrange them below. Saved orders retain their original included books if membership changes later.</p>
   <div class="row">@foreach($bundleCandidates as $candidate)
    <div class="col-md-6 mb-2"><label><input type="checkbox" wire:model.live="bundle_item_ids" value="{{ $candidate->id }}"> {{ $candidate->display_title }} · {{ $candidate->editionLabel() }}</label></div>
   @endforeach</div>
   @error('bundle_item_ids')<p class="text-danger">{{ $message }}</p>@enderror
   @error('bundle_item_ids.*')<p class="text-danger">{{ $message }}</p>@enderror
   <ol class="mt-3">@foreach($bundle_item_ids as $i=>$id)
    <li class="mb-2">{{ $bundleCandidates->firstWhere('id',(int)$id)?->display_title ?? 'Choose a book from the matching category and edition' }}
     <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="moveBundleItem({{ $i }}, -1)" aria-label="Move book up">↑</button>
     <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="moveBundleItem({{ $i }}, 1)" aria-label="Move book down">↓</button>
    </li>
   @endforeach</ol>
  @endif
  @if($catalogue_key && $savedReleaseChecks !== null)
   <div class="alert alert-light border mt-3 mb-0">
    <strong>Last saved release checks</strong>
    @if(count($savedReleaseChecks))<ul class="mb-0">@foreach($savedReleaseChecks as $check)<li>{{ $check }}</li>@endforeach</ul>
    @else<p class="mb-0">Content and prices are ready. Active and purchasing switches control release.</p>@endif
    <small>Purchasing also requires the collection to be visible. Bundles require all five included products to be released.</small>
   </div>
  @endif
 </div>
</div>
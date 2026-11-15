@extends('layouts.app-frontend')
@section('title','Moderate Product Reviews')
@section('content')
<main class="container py-5"><h1>Product review moderation</h1>
@if(session('review_success'))<div class="alert alert-success">{{ session('review_success') }}</div>@endif
<section class="card p-4 mb-4"><h2 class="h5">Add review from an offline listener</h2>
<p class="text-muted small">Only submit genuine feedback. Confirm the rating, wording and public name with the listener before approving.</p>
<form method="POST" action="{{ route('admin.product-reviews.offline') }}" class="row g-3">@csrf
<div class="col-md-6"><label class="form-label">Name</label><input name="reviewer_name" class="form-control" maxlength="120" required></div>
<div class="col-md-6"><label class="form-label">City</label><input name="reviewer_city" class="form-control" maxlength="120"></div>
<div class="col-md-8"><label class="form-label">Reviewed edition</label><select name="product_id" class="form-select" required>@foreach($reviewProducts as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Customer-confirmed rating</label><select name="rating" class="form-select" required><option value="">Select</option>@for($r=5;$r>=1;$r--)<option value="{{ $r }}">{{ $r }} stars</option>@endfor</select></div>
<div class="col-12"><label class="form-label">Review title (optional)</label><input name="title" maxlength="140" class="form-control"></div>
<div class="col-12"><label class="form-label">Customer-confirmed feedback</label><textarea name="body" class="form-control" rows="3" minlength="20" maxlength="2500" required></textarea></div>
<div class="col-12"><button class="btn btn-primary">Save pending review</button></div>
</form></section>
<div class="table-responsive"><table class="table table-striped"><thead><tr><th>Product</th><th>Reviewer</th><th>Rating</th><th>Review</th><th>Status</th><th>Moderate</th></tr></thead><tbody>
@foreach($reviews as $review)<tr><td>{{ $review->product?->name }}</td><td>{{ $review->reviewer_name ?: $review->user?->name }} @if($review->reviewer_city)<small class="text-muted">({{ $review->reviewer_city }})</small>@endif</td><td>{{ $review->rating }}/5</td><td><strong>{{ $review->title }}</strong><p>{{ $review->body }}</p></td><td>{{ $review->status }}</td><td>
<form method="POST" action="{{ route('admin.product-reviews.moderate',$review) }}">@csrf @method('PATCH')
<select name="status" class="form-control mb-2"><option value="pending" @selected($review->status==='pending')>Pending</option><option value="approved" @selected($review->status==='approved')>Approve</option><option value="rejected" @selected($review->status==='rejected')>Reject</option></select><button class="btn btn-primary btn-sm">Save</button>
</form></td></tr>@endforeach
</tbody></table></div>{{ $reviews->links() }}</main>
@endsection

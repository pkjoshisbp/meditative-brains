<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;
class ProductReviewController extends Controller {
    public function store(Request $request, Product $product) {
        abort_unless($product->is_active, 404);
        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'title' => 'nullable|string|max:140',
            'body' => 'required|string|min:20|max:2500',
        ]);
        ProductReview::updateOrCreate(
            ['product_id'=>$product->id,'user_id'=>$request->user()->id],
            $data + ['status'=>'pending']
        );
        return back()->with('review_success','Thank you. Your review has been submitted for moderation.');
    }
    public function storeOffline(Request $request) {
        $data=$request->validate([
           'product_id'=>'required|exists:products,id',
           'reviewer_name'=>'required|string|max:120',
           'reviewer_city'=>'nullable|string|max:120',
           'rating'=>'required|integer|between:1,5',
           'title'=>'nullable|string|max:140',
           'body'=>'required|string|min:20|max:2500'
        ]);
        ProductReview::create($data+['status'=>'pending']);
        return back()->with('review_success','Review saved as pending. Approve only after confirming the wording and rating with the listener.');
    }
    public function index() {
        return view('admin.product-reviews',['reviews'=>ProductReview::with(['product','user'])->latest()->paginate(30), 'reviewProducts'=>Product::where('is_active',true)->where('slug','like','practicing-happiness-%')->orderBy('name')->get()]);
    }
    public function moderate(Request $request, ProductReview $review) {
        $data=$request->validate(['status'=>'required|in:approved,rejected,pending']);
        $review->update($data);
        // Only approved reviews affect the public product rating.
        $stats=ProductReview::where('product_id',$review->product_id)->where('status','approved')
            ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')->first();
        Product::whereKey($review->product_id)->update([
            'total_reviews'=>$stats->total,
            'average_rating'=>$stats->avg_rating ?: 0,
        ]);
        return back()->with('review_success','Review status updated.');
    }
}

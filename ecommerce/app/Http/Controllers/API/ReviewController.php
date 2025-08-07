<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    /**
     * Get reviews for a product
     */
    public function index(Request $request, Product $product)
    {
        $query = Review::where('product_id', $product->id)
            ->where('status', 'approved')
            ->with(['user:id,name'])
            ->orderBy('created_at', 'desc');

        // Filter by rating
        if ($request->has('rating')) {
            $query->where('rating', $request->rating);
        }

        // Sort options
        $sortBy = $request->get('sort', 'newest');
        switch ($sortBy) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'highest_rating':
                $query->orderBy('rating', 'desc');
                break;
            case 'lowest_rating':
                $query->orderBy('rating', 'asc');
                break;
            case 'most_helpful':
                $query->orderBy('helpful_count', 'desc');
                break;
            default: // newest
                $query->orderBy('created_at', 'desc');
                break;
        }

        $reviews = $query->paginate(10);

        // Get review statistics
        $stats = [
            'total_reviews' => Review::where('product_id', $product->id)
                ->where('status', 'approved')
                ->count(),
            'average_rating' => Review::where('product_id', $product->id)
                ->where('status', 'approved')
                ->avg('rating'),
            'rating_breakdown' => []
        ];

        // Rating breakdown (1-5 stars)
        for ($i = 1; $i <= 5; $i++) {
            $count = Review::where('product_id', $product->id)
                ->where('status', 'approved')
                ->where('rating', $i)
                ->count();
            $stats['rating_breakdown'][$i] = $count;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'reviews' => $reviews,
                'statistics' => $stats
            ]
        ]);
    }

    /**
     * Create a new review
     */
    public function store(Request $request, Product $product)
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'required|string|max:100',
            'comment' => 'required|string|max:1000',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        // Check if user has purchased this product
        $hasPurchased = OrderItem::whereHas('order', function($query) use ($user) {
            $query->where('user_id', $user->id)
                  ->whereIn('status', ['delivered', 'shipped']);
        })->where('product_id', $product->id)->exists();

        if (!$hasPurchased) {
            return response()->json([
                'success' => false,
                'message' => 'You can only review products you have purchased'
            ], 403);
        }

        // Check if user has already reviewed this product
        $existingReview = Review::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existingReview) {
            return response()->json([
                'success' => false,
                'message' => 'You have already reviewed this product'
            ], 409);
        }

        DB::beginTransaction();

        try {
            // Handle image uploads
            $images = [];
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $fileName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
                    $image->move(public_path('storage/reviews'), $fileName);
                    $images[] = 'storage/reviews/' . $fileName;
                }
            }

            // Create review
            $review = Review::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'rating' => $request->rating,
                'title' => $request->title,
                'comment' => $request->comment,
                'images' => $images,
                'status' => 'pending', // Reviews need approval
                'helpful_count' => 0
            ]);

            DB::commit();

            $review->load('user:id,name');

            return response()->json([
                'success' => true,
                'message' => 'Review submitted successfully. It will be published after approval.',
                'data' => $review
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit review. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Get user's own reviews
     */
    public function myReviews(Request $request)
    {
        $reviews = Review::where('user_id', $request->user()->id)
            ->with(['product:id,name,slug,featured_image'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $reviews
        ]);
    }

    /**
     * Update user's review
     */
    public function update(Request $request, Review $review)
    {
        // Check if review belongs to authenticated user
        if ($review->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Review not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'required|string|max:100',
            'comment' => 'required|string|max:1000',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            $updateData = [
                'rating' => $request->rating,
                'title' => $request->title,
                'comment' => $request->comment,
                'status' => 'pending' // Reset to pending after edit
            ];

            // Handle image uploads if provided
            if ($request->hasFile('images')) {
                // Delete old images
                if ($review->images) {
                    foreach ($review->images as $oldImage) {
                        $oldImagePath = public_path($oldImage);
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
                }

                // Upload new images
                $images = [];
                foreach ($request->file('images') as $image) {
                    $fileName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
                    $image->move(public_path('storage/reviews'), $fileName);
                    $images[] = 'storage/reviews/' . $fileName;
                }
                $updateData['images'] = $images;
            }

            $review->update($updateData);

            DB::commit();

            $review->load(['user:id,name', 'product:id,name']);

            return response()->json([
                'success' => true,
                'message' => 'Review updated successfully. It will be republished after approval.',
                'data' => $review
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to update review. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Delete user's review
     */
    public function destroy(Review $review, Request $request)
    {
        // Check if review belongs to authenticated user
        if ($review->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Review not found'
            ], 404);
        }

        // Delete associated images
        if ($review->images) {
            foreach ($review->images as $image) {
                $imagePath = public_path($image);
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }
        }

        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Review deleted successfully'
        ]);
    }

    /**
     * Mark review as helpful
     */
    public function markHelpful(Review $review, Request $request)
    {
        if ($review->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Review not found'
            ], 404);
        }

        // Prevent users from marking their own reviews as helpful
        if ($review->user_id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot mark your own review as helpful'
            ], 400);
        }

        $review->increment('helpful_count');

        return response()->json([
            'success' => true,
            'message' => 'Review marked as helpful',
            'helpful_count' => $review->helpful_count
        ]);
    }

    /**
     * Admin: Get all reviews
     */
    public function adminIndex(Request $request)
    {
        $query = Review::with(['user:id,name,email', 'product:id,name,slug']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by rating
        if ($request->has('rating')) {
            $query->where('rating', $request->rating);
        }

        // Filter by product
        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Search in title or comment
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('comment', 'like', "%{$search}%");
            });
        }

        $reviews = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $reviews
        ]);
    }

    /**
     * Admin: Update review status
     */
    public function updateStatus(Request $request, Review $review)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $review->update([
            'status' => $request->status,
            'admin_notes' => $request->admin_notes,
            'reviewed_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review status updated successfully',
            'data' => $review
        ]);
    }

    /**
     * Admin: Get review statistics
     */
    public function statistics()
    {
        $stats = [
            'total_reviews' => Review::count(),
            'pending_reviews' => Review::where('status', 'pending')->count(),
            'approved_reviews' => Review::where('status', 'approved')->count(),
            'rejected_reviews' => Review::where('status', 'rejected')->count(),
            'average_rating' => Review::where('status', 'approved')->avg('rating'),
            'recent_reviews' => Review::with(['user:id,name', 'product:id,name'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
            'rating_distribution' => []
        ];

        // Rating distribution
        for ($i = 1; $i <= 5; $i++) {
            $count = Review::where('status', 'approved')
                ->where('rating', $i)
                ->count();
            $stats['rating_distribution'][$i] = $count;
        }

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}

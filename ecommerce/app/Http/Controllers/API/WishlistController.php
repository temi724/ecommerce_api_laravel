<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use App\Models\Product;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class WishlistController extends Controller
{
    /**
     * Get user's wishlist
     */
    public function index(Request $request)
    {
        $wishlistItems = Wishlist::where('user_id', $request->user()->id)
            ->with(['product' => function($query) {
                $query->select('id', 'name', 'slug', 'price', 'sale_price', 'featured_image', 'stock_quantity', 'status', 'track_inventory')
                      ->where('status', 'active');
            }])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Filter out products that no longer exist or are inactive
        $filteredItems = $wishlistItems->getCollection()->filter(function($item) {
            return $item->product !== null;
        });

        $wishlistItems->setCollection($filteredItems);

        // Calculate summary
        $summary = [
            'total_items' => $filteredItems->count(),
            'available_items' => $filteredItems->where('product.stock_quantity', '>', 0)->count(),
            'out_of_stock_items' => $filteredItems->where('product.stock_quantity', '<=', 0)->count()
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $wishlistItems,
                'summary' => $summary
            ]
        ]);
    }

    /**
     * Add product to wishlist
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $productId = $request->product_id;

        // Check if product exists and is active
        $product = Product::where('id', $productId)
            ->where('status', 'active')
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found or not available'
            ], 404);
        }

        // Check if already in wishlist
        $existingItem = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($existingItem) {
            return response()->json([
                'success' => false,
                'message' => 'Product is already in your wishlist'
            ], 409);
        }

        try {
            $wishlistItem = Wishlist::create([
                'user_id' => $user->id,
                'product_id' => $productId
            ]);

            $wishlistItem->load('product:id,name,slug,price,sale_price,featured_image,stock_quantity');

            return response()->json([
                'success' => true,
                'message' => 'Product added to wishlist successfully',
                'data' => $wishlistItem
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add product to wishlist. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Remove product from wishlist
     */
    public function destroy(Request $request, $productId)
    {
        $wishlistItem = Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->first();

        if (!$wishlistItem) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found in wishlist'
            ], 404);
        }

        $wishlistItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product removed from wishlist successfully'
        ]);
    }

    /**
     * Toggle product in wishlist (add if not exists, remove if exists)
     */
    public function toggle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $productId = $request->product_id;

        // Check if product exists and is active
        $product = Product::where('id', $productId)
            ->where('status', 'active')
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found or not available'
            ], 404);
        }

        $wishlistItem = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($wishlistItem) {
            // Remove from wishlist
            $wishlistItem->delete();
            $action = 'removed';
            $inWishlist = false;
        } else {
            // Add to wishlist
            $wishlistItem = Wishlist::create([
                'user_id' => $user->id,
                'product_id' => $productId
            ]);
            $action = 'added';
            $inWishlist = true;
        }

        return response()->json([
            'success' => true,
            'message' => "Product {$action} " . ($action === 'added' ? 'to' : 'from') . " wishlist successfully",
            'data' => [
                'in_wishlist' => $inWishlist,
                'action' => $action
            ]
        ]);
    }

    /**
     * Clear entire wishlist
     */
    public function clear(Request $request)
    {
        $deletedCount = Wishlist::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => "Cleared {$deletedCount} items from wishlist",
            'deleted_count' => $deletedCount
        ]);
    }

    /**
     * Move wishlist item to cart
     */
    public function moveToCart(Request $request, $productId)
    {
        $user = $request->user();

        // Find wishlist item
        $wishlistItem = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->with('product')
            ->first();

        if (!$wishlistItem) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found in wishlist'
            ], 404);
        }

        $product = $wishlistItem->product;

        // Check if product is still available
        if (!$product || $product->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Product is no longer available'
            ], 400);
        }

        // Check stock
        if ($product->track_inventory && $product->stock_quantity < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Product is out of stock'
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Check if already in cart
            $cartItem = Cart::where('user_id', $user->id)
                ->where('product_id', $productId)
                ->first();

            if ($cartItem) {
                // Update quantity in cart
                $newQuantity = $cartItem->quantity + 1;

                // Check stock for new quantity
                if ($product->track_inventory && $product->stock_quantity < $newQuantity) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient stock to add more items'
                    ], 400);
                }

                $cartItem->update([
                    'quantity' => $newQuantity,
                    'total_price' => ($product->sale_price ?? $product->price) * $newQuantity
                ]);
            } else {
                // Add new item to cart
                $cartItem = Cart::create([
                    'user_id' => $user->id,
                    'product_id' => $productId,
                    'quantity' => 1,
                    'price' => $product->sale_price ?? $product->price,
                    'total_price' => $product->sale_price ?? $product->price
                ]);
            }

            // Remove from wishlist
            $wishlistItem->delete();

            DB::commit();

            $cartItem->load('product:id,name,slug,featured_image,price,sale_price');

            return response()->json([
                'success' => true,
                'message' => 'Product moved to cart successfully',
                'data' => $cartItem
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to move product to cart. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Move all available wishlist items to cart
     */
    public function moveAllToCart(Request $request)
    {
        $user = $request->user();

        $wishlistItems = Wishlist::where('user_id', $user->id)
            ->with(['product' => function($query) {
                $query->where('status', 'active');
            }])
            ->get();

        if ($wishlistItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No items in wishlist'
            ], 400);
        }

        $movedItems = 0;
        $skippedItems = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            foreach ($wishlistItems as $wishlistItem) {
                $product = $wishlistItem->product;

                // Skip if product is not available
                if (!$product || $product->status !== 'active') {
                    $skippedItems++;
                    $productName = $product ? $product->name : 'Unknown';
                    $errors[] = "Product '{$productName}' is no longer available";
                    continue;
                }

                // Skip if out of stock
                if ($product->track_inventory && $product->stock_quantity < 1) {
                    $skippedItems++;
                    $errors[] = "Product '{$product->name}' is out of stock";
                    continue;
                }

                // Check if already in cart
                $cartItem = Cart::where('user_id', $user->id)
                    ->where('product_id', $product->id)
                    ->first();

                if ($cartItem) {
                    // Update quantity in cart
                    $newQuantity = $cartItem->quantity + 1;

                    // Check stock for new quantity
                    if ($product->track_inventory && $product->stock_quantity < $newQuantity) {
                        $skippedItems++;
                        $errors[] = "Insufficient stock for '{$product->name}'";
                        continue;
                    }

                    $cartItem->update([
                        'quantity' => $newQuantity,
                        'total_price' => ($product->sale_price ?? $product->price) * $newQuantity
                    ]);
                } else {
                    // Add new item to cart
                    Cart::create([
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'price' => $product->sale_price ?? $product->price,
                        'total_price' => $product->sale_price ?? $product->price
                    ]);
                }

                // Remove from wishlist
                $wishlistItem->delete();
                $movedItems++;
            }

            DB::commit();

            $message = "Successfully moved {$movedItems} items to cart";
            if ($skippedItems > 0) {
                $message .= ", {$skippedItems} items were skipped";
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'moved_items' => $movedItems,
                    'skipped_items' => $skippedItems,
                    'errors' => $errors
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to move items to cart. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Check if product is in user's wishlist
     */
    public function check(Request $request, $productId)
    {
        $inWishlist = Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->exists();

        return response()->json([
            'success' => true,
            'data' => [
                'in_wishlist' => $inWishlist
            ]
        ]);
    }

    /**
     * Get wishlist count
     */
    public function count(Request $request)
    {
        $count = Wishlist::where('user_id', $request->user()->id)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'count' => $count
            ]
        ]);
    }

    /**
     * Share wishlist (get shareable data)
     */
    public function share(Request $request)
    {
        $user = $request->user();

        $wishlistItems = Wishlist::where('user_id', $user->id)
            ->with(['product' => function($query) {
                $query->select('id', 'name', 'slug', 'price', 'sale_price', 'featured_image', 'description')
                      ->where('status', 'active');
            }])
            ->get()
            ->filter(function($item) {
                return $item->product !== null;
            });

        $shareableData = [
            'user_name' => $user->name,
            'items_count' => $wishlistItems->count(),
            'items' => $wishlistItems->map(function($item) {
                return [
                    'name' => $item->product->name,
                    'slug' => $item->product->slug,
                    'price' => $item->product->price,
                    'sale_price' => $item->product->sale_price,
                    'image' => $item->product->featured_image,
                    'description' => $item->product->description
                ];
            }),
            'created_at' => now()
        ];

        return response()->json([
            'success' => true,
            'data' => $shareableData
        ]);
    }
}

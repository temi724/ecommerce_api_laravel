<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EcommerceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Truncate all tables first
        $this->truncateTables();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->command->info('Creating users...');
        $this->createUsers();

        $this->command->info('Creating categories...');
        $this->createCategories();

        $this->command->info('Creating products...');
        $this->createProducts();

        $this->command->info('Creating product images...');
        $this->createProductImages();

        $this->command->info('Creating orders...');
        $this->createOrders();

        $this->command->info('Creating reviews...');
        $this->createReviews();

        $this->command->info('Creating cart items...');
        $this->createCartItems();

        $this->command->info('Creating wishlists...');
        $this->createWishlists();

        $this->command->info('Ecommerce data seeding completed successfully!');
    }

    private function truncateTables(): void
    {
        $tables = [
            'wishlists',
            'reviews',
            'order_items',
            'orders',
            'carts',
            'product_images',
            'products',
            'categories',
            'users'
        ];

        foreach ($tables as $table) {
            DB::table($table)->truncate();
        }
    }

    private function createUsers(): void
    {
        // Create admin users
        User::factory()
            ->admin()
            ->create([
                'name' => 'Admin User',
                'email' => 'admin@gadgetstore.com',
                'password' => bcrypt('password')
            ]);

        User::factory()
            ->admin()
            ->create([
                'name' => 'Super Admin',
                'email' => 'superadmin@gadgetstore.com',
                'password' => bcrypt('password')
            ]);

        // Create customer users
        User::factory()
            ->create([
                'name' => 'John Customer',
                'email' => 'customer@example.com',
                'password' => bcrypt('password')
            ]);

        // Create additional customers
        User::factory(47)->create(); // Total 50 users

        // Create some suspended users
        User::factory(3)->suspended()->create();
    }

    private function createCategories(): void
    {
        // Main categories
        $electronics = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'description' => 'Latest electronic gadgets and devices'
        ]);

        $computers = Category::factory()->create([
            'name' => 'Computers & Laptops',
            'slug' => 'computers-laptops',
            'description' => 'Computers, laptops and accessories'
        ]);

        $phones = Category::factory()->create([
            'name' => 'Mobile Phones',
            'slug' => 'mobile-phones',
            'description' => 'Smartphones and mobile accessories'
        ]);

        $gaming = Category::factory()->create([
            'name' => 'Gaming',
            'slug' => 'gaming',
            'description' => 'Gaming consoles, games and accessories'
        ]);

        $accessories = Category::factory()->create([
            'name' => 'Accessories',
            'slug' => 'accessories',
            'description' => 'Electronic accessories and peripherals'
        ]);

        // Subcategories
        Category::factory()->subcategory($electronics->id)->create([
            'name' => 'Tablets',
            'slug' => 'tablets'
        ]);

        Category::factory()->subcategory($computers->id)->create([
            'name' => 'Laptops',
            'slug' => 'laptops'
        ]);

        Category::factory()->subcategory($computers->id)->create([
            'name' => 'Desktop PCs',
            'slug' => 'desktop-pcs'
        ]);

        Category::factory()->subcategory($phones->id)->create([
            'name' => 'Smartphones',
            'slug' => 'smartphones'
        ]);

        Category::factory()->subcategory($phones->id)->create([
            'name' => 'Feature Phones',
            'slug' => 'feature-phones'
        ]);

        Category::factory()->subcategory($gaming->id)->create([
            'name' => 'Gaming Consoles',
            'slug' => 'gaming-consoles'
        ]);

        Category::factory()->subcategory($gaming->id)->create([
            'name' => 'PC Games',
            'slug' => 'pc-games'
        ]);

        Category::factory()->subcategory($accessories->id)->create([
            'name' => 'Headphones',
            'slug' => 'headphones'
        ]);

        Category::factory()->subcategory($accessories->id)->create([
            'name' => 'Keyboards & Mice',
            'slug' => 'keyboards-mice'
        ]);

        // Create additional random categories
        Category::factory(5)->create();
    }

    private function createProducts(): void
    {
        $categories = Category::all();

        // Create featured products with category assignments
        foreach ($categories->take(5) as $category) {
            Product::factory(2)
                ->featured()
                ->onSale()
                ->create(['category_id' => $category->id]);
        }

        // Create products on sale
        foreach ($categories->take(8) as $category) {
            Product::factory(3)
                ->onSale()
                ->create(['category_id' => $category->id]);
        }

        // Create out of stock products
        Product::factory(5)
            ->outOfStock()
            ->create(['category_id' => $categories->random()->id]);

        // Create inactive products
        Product::factory(2)
            ->inactive()
            ->create(['category_id' => $categories->random()->id]);

        // Create regular products for each category
        foreach ($categories as $category) {
            Product::factory(rand(3, 8))
                ->create(['category_id' => $category->id]);
        }

        // Create additional random products
        foreach (range(1, 30) as $i) {
            Product::factory()->create(['category_id' => $categories->random()->id]);
        }
    }

    private function createProductImages(): void
    {
        $products = Product::all();

        foreach ($products as $product) {
            // Create primary image
            ProductImage::factory()
                ->primary()
                ->create(['product_id' => $product->id]);

            // Create additional images (1-4 per product)
            ProductImage::factory(rand(1, 4))
                ->create(['product_id' => $product->id]);
        }
    }

    private function createOrders(): void
    {
        $users = User::where('role', 'customer')->get();
        $products = Product::where('status', 'active')->get();

        foreach ($users as $user) {
            // Create 0-5 orders per user
            $orderCount = rand(0, 5);

            for ($i = 0; $i < $orderCount; $i++) {
                $order = Order::factory()->create(['user_id' => $user->id]);

                // Add 1-5 items per order
                $itemCount = rand(1, 5);
                $orderProducts = $products->random(min($itemCount, $products->count()));

                foreach ($orderProducts as $product) {
                    OrderItem::factory()
                        ->create([
                            'order_id' => $order->id,
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'product_sku' => $product->sku,
                            'unit_price' => $product->compare_price ?? $product->price
                        ]);
                }
            }
        }

        // Create some specific order states with proper user assignment
        $customerUsers = User::where('role', 'customer')->get();

        Order::factory(10)->pending()->create([
            'user_id' => fn() => $customerUsers->random()->id
        ]);
        Order::factory(15)->completed()->create([
            'user_id' => fn() => $customerUsers->random()->id
        ]);
        Order::factory(8)->shipped()->create([
            'user_id' => fn() => $customerUsers->random()->id
        ]);
        Order::factory(3)->cancelled()->create([
            'user_id' => fn() => $customerUsers->random()->id
        ]);
    }

    private function createReviews(): void
    {
        $users = User::where('role', 'customer')->get();
        $products = Product::where('status', 'active')->get();

        // Create reviews for products that have been ordered
        $orderItems = OrderItem::with(['order.user', 'product'])
            ->whereHas('order', function($query) {
                $query->whereIn('status', ['delivered', 'shipped']);
            })
            ->get();

        foreach ($orderItems->take(100) as $orderItem) {
            // 60% chance of leaving a review
            if (rand(1, 100) <= 60) {
                // Check if review already exists to avoid duplicates
                $existingReview = Review::where('user_id', $orderItem->order->user_id)
                    ->where('product_id', $orderItem->product_id)
                    ->first();

                if (!$existingReview) {
                    Review::factory()
                        ->approved()
                        ->create([
                            'user_id' => $orderItem->order->user_id,
                            'product_id' => $orderItem->product_id
                        ]);
                }
            }
        }

        // Create additional reviews with different states
        foreach (range(1, 20) as $i) {
            Review::factory()->pending()->create([
                'user_id' => $users->random()->id,
                'product_id' => $products->random()->id
            ]);
        }

        foreach (range(1, 30) as $i) {
            Review::factory()->highRating()->create([
                'user_id' => $users->random()->id,
                'product_id' => $products->random()->id
            ]);
        }

        foreach (range(1, 10) as $i) {
            Review::factory()->lowRating()->create([
                'user_id' => $users->random()->id,
                'product_id' => $products->random()->id
            ]);
        }

        foreach (range(1, 15) as $i) {
            Review::factory()->withImages()->create([
                'user_id' => $users->random()->id,
                'product_id' => $products->random()->id
            ]);
        }

        foreach (range(1, 5) as $i) {
            Review::factory()->rejected()->create([
                'user_id' => $users->random()->id,
                'product_id' => $products->random()->id
            ]);
        }
    }

    private function createCartItems(): void
    {
        $users = User::where('role', 'customer')->take(20)->get();
        $products = Product::where('status', 'active')
            ->where('stock_quantity', '>', 0)
            ->get();

        foreach ($users as $user) {
            // 70% chance of having items in cart
            if (rand(1, 100) <= 70) {
                $itemCount = rand(1, 4);
                $cartProducts = $products->random(min($itemCount, $products->count()));

                foreach ($cartProducts as $product) {
                    // Use compare_price if available (sale price), otherwise regular price
                    $price = $product->compare_price ? $product->price : $product->price;
                    $quantity = rand(1, 3);

                    Cart::factory()->create([
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'price' => $price,
                        'total_price' => $price * $quantity
                    ]);
                }
            }
        }
    }

    private function createWishlists(): void
    {
        $users = User::where('role', 'customer')->get();
        $products = Product::where('status', 'active')->get();

        foreach ($users as $user) {
            // 50% chance of having wishlist items
            if (rand(1, 100) <= 50) {
                $itemCount = rand(1, 8);
                $wishlistProducts = $products->random($itemCount);

                foreach ($wishlistProducts as $product) {
                    Wishlist::factory()->create([
                        'user_id' => $user->id,
                        'product_id' => $product->id
                    ]);
                }
            }
        }
    }
}

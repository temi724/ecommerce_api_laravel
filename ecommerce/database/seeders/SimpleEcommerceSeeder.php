<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class SimpleEcommerceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating admin users...');

        // Create admin user
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@gadgetstore.com',
            'password' => bcrypt('password')
        ]);

        $this->command->info('Creating customer users...');

        // Create customer users
        User::factory()->create([
            'name' => 'John Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password')
        ]);

        // Create 20 more customers
        User::factory(20)->create();

        $this->command->info('Creating categories...');

        // Create main categories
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

        // Create 5 more categories
        Category::factory(5)->create();

        $this->command->info('Creating products...');

        // Create products for each category
        $categories = Category::all();
        foreach ($categories as $category) {
            Product::factory(5)->create(['category_id' => $category->id]);
        }

        // Create some featured products
        Product::factory(10)->featured()->create(['category_id' => $categories->random()->id]);        $this->command->info('Simple ecommerce data seeding completed!');
    }
}

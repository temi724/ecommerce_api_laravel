<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Smartphones',
                'slug' => 'smartphones',
                'description' => 'Latest smartphones and mobile devices',
                'sort_order' => 1,
                'children' => [
                    ['name' => 'iPhone', 'slug' => 'iphone', 'description' => 'Apple iPhone devices'],
                    ['name' => 'Samsung Galaxy', 'slug' => 'samsung-galaxy', 'description' => 'Samsung Galaxy series'],
                    ['name' => 'Google Pixel', 'slug' => 'google-pixel', 'description' => 'Google Pixel phones'],
                    ['name' => 'OnePlus', 'slug' => 'oneplus', 'description' => 'OnePlus smartphones'],
                ]
            ],
            [
                'name' => 'Laptops & Computers',
                'slug' => 'laptops-computers',
                'description' => 'Laptops, desktops and computer accessories',
                'sort_order' => 2,
                'children' => [
                    ['name' => 'Gaming Laptops', 'slug' => 'gaming-laptops', 'description' => 'High-performance gaming laptops'],
                    ['name' => 'Business Laptops', 'slug' => 'business-laptops', 'description' => 'Professional business laptops'],
                    ['name' => 'MacBooks', 'slug' => 'macbooks', 'description' => 'Apple MacBook series'],
                    ['name' => 'Desktop PCs', 'slug' => 'desktop-pcs', 'description' => 'Desktop computers and workstations'],
                ]
            ],
            [
                'name' => 'Tablets',
                'slug' => 'tablets',
                'description' => 'Tablets and e-readers',
                'sort_order' => 3,
                'children' => [
                    ['name' => 'iPad', 'slug' => 'ipad', 'description' => 'Apple iPad tablets'],
                    ['name' => 'Android Tablets', 'slug' => 'android-tablets', 'description' => 'Android-based tablets'],
                    ['name' => 'Surface', 'slug' => 'surface', 'description' => 'Microsoft Surface devices'],
                ]
            ],
            [
                'name' => 'Audio & Headphones',
                'slug' => 'audio-headphones',
                'description' => 'Headphones, speakers and audio equipment',
                'sort_order' => 4,
                'children' => [
                    ['name' => 'Wireless Headphones', 'slug' => 'wireless-headphones', 'description' => 'Bluetooth and wireless headphones'],
                    ['name' => 'Gaming Headsets', 'slug' => 'gaming-headsets', 'description' => 'Gaming headsets and microphones'],
                    ['name' => 'Speakers', 'slug' => 'speakers', 'description' => 'Bluetooth and wired speakers'],
                    ['name' => 'Earbuds', 'slug' => 'earbuds', 'description' => 'Wireless and wired earbuds'],
                ]
            ],
            [
                'name' => 'Smart Home',
                'slug' => 'smart-home',
                'description' => 'Smart home devices and IoT gadgets',
                'sort_order' => 5,
                'children' => [
                    ['name' => 'Smart Speakers', 'slug' => 'smart-speakers', 'description' => 'Voice-activated smart speakers'],
                    ['name' => 'Security Cameras', 'slug' => 'security-cameras', 'description' => 'Home security cameras'],
                    ['name' => 'Smart Lighting', 'slug' => 'smart-lighting', 'description' => 'Smart bulbs and lighting systems'],
                    ['name' => 'Smart Thermostats', 'slug' => 'smart-thermostats', 'description' => 'Intelligent climate control'],
                ]
            ],
            [
                'name' => 'Wearables',
                'slug' => 'wearables',
                'description' => 'Smartwatches and fitness trackers',
                'sort_order' => 6,
                'children' => [
                    ['name' => 'Apple Watch', 'slug' => 'apple-watch', 'description' => 'Apple Watch series'],
                    ['name' => 'Fitness Trackers', 'slug' => 'fitness-trackers', 'description' => 'Health and fitness monitoring devices'],
                    ['name' => 'Smartwatches', 'slug' => 'smartwatches', 'description' => 'Android and other smartwatches'],
                ]
            ],
            [
                'name' => 'Gaming',
                'slug' => 'gaming',
                'description' => 'Gaming consoles and accessories',
                'sort_order' => 7,
                'children' => [
                    ['name' => 'PlayStation', 'slug' => 'playstation', 'description' => 'Sony PlayStation consoles and games'],
                    ['name' => 'Xbox', 'slug' => 'xbox', 'description' => 'Microsoft Xbox consoles and games'],
                    ['name' => 'Nintendo Switch', 'slug' => 'nintendo-switch', 'description' => 'Nintendo Switch and accessories'],
                    ['name' => 'Gaming Accessories', 'slug' => 'gaming-accessories', 'description' => 'Controllers, keyboards, mice'],
                ]
            ],
            [
                'name' => 'Accessories',
                'slug' => 'accessories',
                'description' => 'Cables, chargers and other accessories',
                'sort_order' => 8,
                'children' => [
                    ['name' => 'Chargers', 'slug' => 'chargers', 'description' => 'Phone and device chargers'],
                    ['name' => 'Cases & Covers', 'slug' => 'cases-covers', 'description' => 'Protective cases and covers'],
                    ['name' => 'Cables', 'slug' => 'cables', 'description' => 'USB, HDMI and other cables'],
                    ['name' => 'Power Banks', 'slug' => 'power-banks', 'description' => 'Portable battery packs'],
                ]
            ]
        ];

        foreach ($categories as $categoryData) {
            $children = $categoryData['children'] ?? [];
            unset($categoryData['children']);

            $category = Category::create($categoryData);

            foreach ($children as $childData) {
                $childData['parent_id'] = $category->id;
                $childData['sort_order'] = $childData['sort_order'] ?? 1;
                Category::create($childData);
            }
        }
    }
}

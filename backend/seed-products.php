<?php
/**
 * Utility script to seed sample products
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Product.php';

$productModel = new Product();

$sampleProducts = [
    [
        'name' => 'Sony WH-1000XM5 Headphones',
        'slug' => 'sony-wh-1000xm5',
        'description' => 'Industry-leading noise canceling with two processors controlling 8 microphones, and specially developed driver unit.',
        'short_description' => 'Premium noise canceling headphones.',
        'price' => 45000.00,
        'discount_price' => 42000.00,
        'category_id' => 1, // Electronics
        'brand_id' => null,
        'stock_quantity' => 25,
        'sku' => 'SNY-XM5-BLK',
        'images' => ['https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 1,
        'is_active' => 1
    ],
    [
        'name' => 'MacBook Pro 14-inch',
        'slug' => 'macbook-pro-14-m2',
        'description' => 'Supercharged by M2 Pro or M2 Max, MacBook Pro takes its power and efficiency further than ever.',
        'short_description' => 'Powerful M2 Pro MacBook Pro.',
        'price' => 280000.00,
        'discount_price' => null,
        'category_id' => 1, // Electronics
        'brand_id' => 2, // Apple
        'stock_quantity' => 10,
        'sku' => 'APL-MBP14-M2',
        'images' => ['https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 1,
        'is_active' => 1
    ],
    [
        'name' => 'Levi\'s 501 Original Jeans',
        'slug' => 'levis-501-original',
        'description' => 'The original blue jean since 1873. The 501 Original is the ultimate icon of American culture.',
        'short_description' => 'Classic Levi\'s 501 straight fit.',
        'price' => 8500.00,
        'discount_price' => 7500.00,
        'category_id' => 2, // Fashion
        'brand_id' => null,
        'stock_quantity' => 40,
        'sku' => 'LEV-501-BLU',
        'images' => ['https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
        'is_active' => 1
    ],
    [
        'name' => 'Atomic Habits - James Clear',
        'slug' => 'atomic-habits-book',
        'description' => 'An easy & proven way to build good habits & break bad ones. The definitive guide to habit change.',
        'short_description' => 'Bestselling habit formation book.',
        'price' => 1200.00,
        'discount_price' => 950.00,
        'category_id' => 4, // Books
        'brand_id' => null,
        'stock_quantity' => 100,
        'sku' => 'BOK-AH-JC',
        'images' => ['https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 1,
        'is_active' => 1
    ],
    [
        'name' => 'Ergonomic Office Chair',
        'slug' => 'ergonomic-office-chair',
        'description' => 'Professional ergonomic office chair with lumbar support, adjustable headrest, and breathable mesh.',
        'short_description' => 'Comfortable mesh office chair.',
        'price' => 25000.00,
        'discount_price' => 22000.00,
        'category_id' => 3, // Home & Living
        'brand_id' => null,
        'stock_quantity' => 15,
        'sku' => 'HOM-CHR-ERG',
        'images' => ['https://images.unsplash.com/photo-1505797149-43b007664976?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
        'is_active' => 1
    ],
    [
        'name' => 'Premium Yoga Mat',
        'slug' => 'premium-yoga-mat',
        'description' => 'Eco-friendly non-slip yoga mat with extra cushioning for maximum comfort during your practice.',
        'short_description' => 'Non-slip eco yoga mat.',
        'price' => 3500.00,
        'discount_price' => 3000.00,
        'category_id' => 5, // Sports
        'brand_id' => null,
        'stock_quantity' => 60,
        'sku' => 'SPT-YGA-MAT',
        'images' => ['https://images.unsplash.com/photo-1592432678899-3a36db28022a?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
        'is_active' => 1
    ],
    [
        'name' => 'Nintendo Switch OLED',
        'slug' => 'nintendo-switch-oled',
        'description' => 'Features a vibrant 7-inch OLED screen, a wide adjustable stand, and wired LAN port.',
        'short_description' => 'Latest Nintendo Switch with OLED.',
        'price' => 55000.00,
        'discount_price' => null,
        'category_id' => 1, // Electronics
        'brand_id' => null,
        'stock_quantity' => 20,
        'sku' => 'NIN-SW-OLED',
        'images' => ['https://images.unsplash.com/photo-1612036782180-6f0b6cd846fe?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 1,
        'is_active' => 1
    ],
    [
        'name' => 'Leather Messenger Bag',
        'slug' => 'leather-messenger-bag',
        'description' => 'Handcrafted genuine leather messenger bag with multiple compartments for laptops and accessories.',
        'short_description' => 'Handcrafted leather laptop bag.',
        'price' => 12000.00,
        'discount_price' => 10500.00,
        'category_id' => 2, // Fashion
        'brand_id' => null,
        'stock_quantity' => 12,
        'sku' => 'FSH-BAG-LTR',
        'images' => ['https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
        'is_active' => 1
    ],
    [
        'name' => 'Mechanical Gaming Keyboard',
        'slug' => 'mechanical-gaming-keyboard',
        'description' => 'RGB mechanical gaming keyboard with tactile switches and programmable macro keys.',
        'short_description' => 'Tactile RGB gaming keyboard.',
        'price' => 8500.00,
        'discount_price' => 7200.00,
        'category_id' => 1, // Electronics
        'brand_id' => null,
        'stock_quantity' => 35,
        'sku' => 'ELC-KBD-RGB',
        'images' => ['https://images.unsplash.com/photo-1511467687858-23d96c32e4ae?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
        'is_active' => 1
    ],
    [
        'name' => 'Adjustable Dumbbell Set',
        'slug' => 'adjustable-dumbbell-set',
        'description' => 'Pair of adjustable dumbbells ranging from 2.5kg to 24kg. Compact and perfect for home workouts.',
        'short_description' => 'Space-saving home dumbbells.',
        'price' => 22000.00,
        'discount_price' => null,
        'category_id' => 5, // Sports
        'brand_id' => null,
        'stock_quantity' => 8,
        'sku' => 'SPT-DB-ADJ',
        'images' => ['https://images.unsplash.com/photo-1583454110551-21f2fa2ec617?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 1,
        'is_active' => 1
    ]
];

header('Content-Type: text/plain');

$count = 0;
foreach ($sampleProducts as $data) {
    try {
        if ($productModel->create($data)) {
            echo "Created: " . $data['name'] . "\n";
            $count++;
        } else {
            echo "Failed: " . $data['name'] . "\n";
        }
    } catch (Exception $e) {
        echo "Error creating " . $data['name'] . ": " . $e->getMessage() . "\n";
    }
}

echo "\nTotal products seeded: $count\n";

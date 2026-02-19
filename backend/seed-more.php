<?php
/**
 * Utility script to seed sample products - Part 2
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Product.php';

$productModel = new Product();

$sampleProducts = [
    [
        'name' => 'Sony Alpha A7 III Camera',
        'slug' => 'sony-alpha-a7-iii',
        'description' => 'Advanced 24.2MP full-frame image sensor with back-illuminated design. Higher sensitivity, faster readout, and wider dynamic range.',
        'short_description' => 'Professional full-frame mirrorless camera.',
        'price' => 210000.00,
        'discount_price' => 195000.00,
        'category_id' => 1, // Electronics
        'brand_id' => null,
        'stock_quantity' => 55,
        'sku' => 'SNY-A7M3-BLK',
        'images' => ['https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 1,
        'is_active' => 1
    ],
    [
        'name' => 'Adidas Ultraboost 5.0 DNA',
        'slug' => 'adidas-ultraboost-5-dna',
        'description' => 'Iconic running shoes with a focus on cushioning and energy return. Features Primeknit upper and Boost midsole.',
        'short_description' => 'Performance running shoes with Boost.',
        'price' => 22000.00,
        'discount_price' => 19800.00,
        'category_id' => 5, // Sports
        'brand_id' => 4, // Adidas
        'stock_quantity' => 30,
        'sku' => 'ADI-UB5-DNA',
        'images' => ['https://images.unsplash.com/photo-1587563871167-1ee9c731aefb?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 1,
        'is_active' => 1
    ],
    [
        'name' => 'Nike Sportswear Tech Fleece',
        'slug' => 'nike-tech-fleece-hoodie',
        'description' => 'Premium, lightweight fleece—smooth both inside and out—gives you plenty of warmth without adding bulk.',
        'short_description' => 'Lightweight warmth tech hoodie.',
        'price' => 14500.00,
        'discount_price' => null,
        'category_id' => 2, // Fashion
        'brand_id' => 3, // Nike
        'stock_quantity' => 25,
        'sku' => 'NKE-TECH-HOOD',
        'images' => ['https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
        'is_active' => 1
    ],
    [
        'name' => 'Mid-Century Modern Sofa',
        'slug' => 'mid-century-modern-sofa',
        'description' => 'A timeless design featuring tapered wood legs and button-tufted upholstery. Perfect for style and comfort.',
        'short_description' => 'Classic mid-century velvet sofa.',
        'price' => 85000.00,
        'discount_price' => 78000.00,
        'category_id' => 3, // Home & Living
        'brand_id' => null,
        'stock_quantity' => 4,
        'sku' => 'HOM-SOFA-MID',
        'images' => ['https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
        'is_active' => 1
    ],
    [
        'name' => 'Minimalist Pendant Light',
        'slug' => 'minimalist-pendant-light',
        'description' => 'Sleek matte black pendant light with gold accents. Ideal for dining areas or kitchens.',
        'short_description' => 'Modern black & gold pendant light.',
        'price' => 4500.00,
        'discount_price' => 3800.00,
        'category_id' => 3, // Home & Living
        'brand_id' => null,
        'stock_quantity' => 20,
        'sku' => 'HOM-LT-MIN',
        'images' => ['https://images.unsplash.com/photo-1513506494265-99b15f8c0dc0?auto=format&fit=crop&q=80&w=800'],
        'is_featured' => 0,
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

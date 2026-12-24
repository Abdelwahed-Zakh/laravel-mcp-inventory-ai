<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(42);

        $catalog = [
            'Computers' => [
                'prefix' => 'CMP',
                'brands' => ['Dell', 'HP', 'Lenovo', 'Asus', 'Acer'],
                'products' => [
                    'Laptop i5' => [1200, 2400],
                    'Laptop i7' => [2400, 4500],
                    'Desktop PC' => [900, 3000],
                    'Gaming Laptop' => [3000, 6500],
                ],
            ],

            'Accessories' => [
                'prefix' => 'ACC',
                'brands' => ['Logitech', 'HP', 'Razer', 'Microsoft', 'Trust'],
                'products' => [
                    'Wireless Mouse' => [25, 180],
                    'Mechanical Keyboard' => [80, 350],
                    'USB Hub' => [30, 150],
                    'Webcam' => [60, 300],
                ],
            ],

            'Monitors' => [
                'prefix' => 'MON',
                'brands' => ['Samsung', 'LG', 'Dell', 'Asus', 'AOC'],
                'products' => [
                    'Monitor 24 inch' => [300, 650],
                    'Monitor 27 inch' => [500, 1000],
                    'Gaming Monitor 144Hz' => [700, 1600],
                    'Monitor 4K' => [1000, 2500],
                ],
            ],

            'Audio' => [
                'prefix' => 'AUD',
                'brands' => ['JBL', 'Sony', 'Bose', 'Anker', 'Philips'],
                'products' => [
                    'Wireless Headset' => [80, 450],
                    'Bluetooth Speaker' => [60, 500],
                    'Wireless Earbuds' => [70, 350],
                    'Gaming Headset' => [100, 400],
                ],
            ],

            'Storage' => [
                'prefix' => 'STG',
                'brands' => ['Samsung', 'Kingston', 'Crucial', 'WD', 'Seagate'],
                'products' => [
                    'SSD 256GB' => [60, 130],
                    'SSD 512GB' => [100, 220],
                    'SSD 1TB' => [180, 400],
                    'External HDD 2TB' => [180, 350],
                ],
            ],

            'Networking' => [
                'prefix' => 'NET',
                'brands' => ['TP-Link', 'D-Link', 'Asus', 'Netgear', 'Tenda'],
                'products' => [
                    'WiFi Router' => [80, 300],
                    'Network Switch' => [60, 350],
                    'WiFi Extender' => [50, 180],
                    'Mesh WiFi System' => [250, 800],
                ],
            ],

            'Smartphones' => [
                'prefix' => 'PHN',
                'brands' => ['Samsung', 'Xiaomi', 'Oppo', 'Realme', 'Honor'],
                'products' => [
                    'Smartphone 64GB' => [350, 650],
                    'Smartphone 128GB' => [500, 1000],
                    'Smartphone 256GB' => [800, 1600],
                    'Smartphone 5G' => [1000, 2500],
                ],
            ],

            'Tablets' => [
                'prefix' => 'TAB',
                'brands' => ['Samsung', 'Lenovo', 'Huawei', 'Xiaomi', 'Honor'],
                'products' => [
                    'Tablet 8 inch' => [250, 500],
                    'Tablet 10 inch' => [400, 800],
                    'Tablet 128GB' => [600, 1200],
                    'Tablet Pro' => [1000, 2200],
                ],
            ],

            'Printers' => [
                'prefix' => 'PRT',
                'brands' => ['HP', 'Canon', 'Epson', 'Brother', 'Lexmark'],
                'products' => [
                    'Inkjet Printer' => [150, 400],
                    'Laser Printer' => [300, 800],
                    'Multifunction Printer' => [350, 1000],
                    'Office Printer' => [600, 1800],
                ],
            ],

            'Power & Cables' => [
                'prefix' => 'PWR',
                'brands' => ['Anker', 'Belkin', 'Ugreen', 'Baseus', 'Hama'],
                'products' => [
                    'USB-C Cable' => [10, 45],
                    'HDMI Cable' => [15, 60],
                    'Power Bank 20000mAh' => [70, 180],
                    'USB-C Charger 65W' => [60, 150],
                ],
            ],
        ];

        $products = [];
        $now = now();

        foreach ($catalog as $category => $data) {

            $index = 1;

            foreach ($data['brands'] as $brand) {

                foreach ($data['products'] as $product => $range) {

                    $stock = match (true) {
                        $index % 10 === 0 => 0,
                        $index % 5 === 0 => mt_rand(1, 4),
                        $index % 3 === 0 => mt_rand(5, 9),
                        default => mt_rand(10, 150),
                    };

                    $products[] = [
                        'name' => "{$product} {$brand}",

                        'sku' => sprintf(
                            'DEMO-%s-%03d',
                            $data['prefix'],
                            $index
                        ),

                        'category' => $category,

                        'price' => mt_rand(
                            $range[0] * 100,
                            $range[1] * 100
                        ) / 100,

                        'stock' => $stock,

                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $index++;
                }
            }
        }

        DB::table('products')->upsert(
            $products,
            ['sku'],
            [
                'name',
                'category',
                'price',
                'stock',
                'updated_at',
            ]
        );

        $this->command->info(
            count($products).' demo products seeded successfully!'
        );
    }
}

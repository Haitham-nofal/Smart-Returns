<?php

namespace Database\Factories;

use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturnItem>
 */
class ReturnItemFactory extends Factory
{
    protected $model = ReturnItem::class;

    /**
     * Curated catalog of realistic eCommerce items with matching names and Unsplash CDN images.
     */
    public const CATALOG = [
        501 => [
            'product_id'        => 501,
            'product_name'      => 'Classic Cotton Crewneck T-Shirt',
            'variant_id'        => 5012,
            'product_image_url' => 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=300',
            'unit_price'        => 899.00,
            'delivered_units'   => 460,
        ],
        502 => [
            'product_id'        => 502,
            'product_name'      => 'Slim Fit Denim Jeans',
            'variant_id'        => 5013,
            'product_image_url' => 'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=300',
            'unit_price'        => 1200.00,
            'delivered_units'   => 180,
        ],
        503 => [
            'product_id'        => 503,
            'product_name'      => 'Wireless Noise-Canceling Headphones',
            'variant_id'        => 5014,
            'product_image_url' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=300',
            'unit_price'        => 350.00,
            'delivered_units'   => 580,
        ],
        504 => [
            'product_id'        => 504,
            'product_name'      => 'Breathable Running Sneakers',
            'variant_id'        => 5015,
            'product_image_url' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=300',
            'unit_price'        => 650.00,
            'delivered_units'   => 260,
        ],
        505 => [
            'product_id'        => 505,
            'product_name'      => 'Leather Bifold Minimalist Wallet',
            'variant_id'        => 5016,
            'product_image_url' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=300',
            'unit_price'        => 800.00,
            'delivered_units'   => 140,
        ],
        506 => [
            'product_id'        => 506,
            'product_name'      => 'Stainless Steel Insulated Water Bottle',
            'variant_id'        => 5017,
            'product_image_url' => 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=300',
            'unit_price'        => 500.00,
            'delivered_units'   => 85,
        ],
        507 => [
            'product_id'        => 507,
            'product_name'      => 'Vintage Polarized Aviator Sunglasses',
            'variant_id'        => 5018,
            'product_image_url' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?w=300',
            'unit_price'        => 250.00,
            'delivered_units'   => 65,
        ],
        508 => [
            'product_id'        => 508,
            'product_name'      => 'Water-Resistant Commuter Backpack',
            'variant_id'        => 5019,
            'product_image_url' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=300',
            'unit_price'        => 450.00,
            'delivered_units'   => 60,
        ],
        509 => [
            'product_id'        => 509,
            'product_name'      => 'Merino Wool Knit Beanie Hat',
            'variant_id'        => 5020,
            'product_image_url' => 'https://images.unsplash.com/photo-1576871337622-98d48d1cf531?w=300',
            'unit_price'        => 1000.00,
            'delivered_units'   => 35,
        ],
        510 => [
            'product_id'        => 510,
            'product_name'      => 'Smart Fitness Tracker with HRM',
            'variant_id'        => 5021,
            'product_image_url' => 'https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?w=300',
            'unit_price'        => 600.00,
            'delivered_units'   => 160,
        ],
        511 => [
            'product_id'        => 511,
            'product_name'      => 'Mechanical RGB Gaming Keyboard',
            'variant_id'        => 5022,
            'product_image_url' => 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=300',
            'unit_price'        => 149.00,
            'delivered_units'   => 50,
        ],
        512 => [
            'product_id'        => 512,
            'product_name'      => 'Ceramic Pour-Over Coffee Dripper',
            'variant_id'        => 5023,
            'product_image_url' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=300',
            'unit_price'        => 38.00,
            'delivered_units'   => 60,
        ],
        513 => [
            'product_id'        => 513,
            'product_name'      => 'Ergonomic Memory Foam Pillow',
            'variant_id'        => 5024,
            'product_image_url' => 'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?w=300',
            'unit_price'        => 65.00,
            'delivered_units'   => 45,
        ],
        514 => [
            'product_id'        => 514,
            'product_name'      => 'Portable Waterproof Bluetooth Speaker',
            'variant_id'        => 5025,
            'product_image_url' => 'https://images.unsplash.com/photo-1545454675-3531b543be5d?w=300',
            'unit_price'        => 95.00,
            'delivered_units'   => 40,
        ],
        515 => [
            'product_id'        => 515,
            'product_name'      => 'Compression Athletic Running Socks (3-Pack)',
            'variant_id'        => 5026,
            'product_image_url' => 'https://images.unsplash.com/photo-1586350977771-b3b0abd50c82?w=300',
            'unit_price'        => 22.00,
            'delivered_units'   => 50,
        ],
        516 => [
            'product_id'        => 516,
            'product_name'      => 'Heavy Duty Organic Canvas Tote Bag',
            'variant_id'        => 5027,
            'product_image_url' => 'https://images.unsplash.com/photo-1544816155-12df9643f363?w=300',
            'unit_price'        => 35.00,
            'delivered_units'   => 45,
        ],
        517 => [
            'product_id'        => 517,
            'product_name'      => '4K Ultra-HD Waterproof Action Camera',
            'variant_id'        => 5028,
            'product_image_url' => 'https://images.unsplash.com/photo-1526170375885-4d8ecf77b99f?w=300',
            'unit_price'        => 399.00,
            'delivered_units'   => 35,
        ],
        518 => [
            'product_id'        => 518,
            'product_name'      => 'Automatic Chronograph Luxury Watch',
            'variant_id'        => 5029,
            'product_image_url' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=300',
            'unit_price'        => 1150.00,
            'delivered_units'   => 30,
        ],
        519 => [
            'product_id'        => 519,
            'product_name'      => 'Polarized Aerodynamic Sport Sunglasses',
            'variant_id'        => 5030,
            'product_image_url' => 'https://images.unsplash.com/photo-1508296695146-257a814070b4?w=300',
            'unit_price'        => 120.00,
            'delivered_units'   => 40,
        ],
        520 => [
            'product_id'        => 520,
            'product_name'      => 'Ultra-Warm Goose Down Puffer Jacket',
            'variant_id'        => 5031,
            'product_image_url' => 'https://images.unsplash.com/photo-1544923246-77307dd654cb?w=300',
            'unit_price'        => 480.00,
            'delivered_units'   => 25,
        ],
    ];

    public function definition(): array
    {
        $preset = fake()->randomElement(self::CATALOG);

        return [
            'return_id'         => fn () => ReturnRequest::query()->first()?->id ?? ReturnRequest::factory()->create()->id,
            'order_item_id'     => fake()->numberBetween(1111111000, 1111119999),
            'product_id'        => $preset['product_id'],
            'product_name'      => $preset['product_name'],
            'variant_id'        => $preset['variant_id'],
            'product_image_url' => $preset['product_image_url'],
            'quantity'          => 1,
            'unit_price'        => $preset['unit_price'],
            'inspection_result' => null,
            'restock_flag'      => null,
        ];
    }

    /**
     * Populate snapshot fields directly from a catalog preset.
     */
    public function forCatalogProduct(int $productId): static
    {
        $product = self::CATALOG[$productId] ?? self::CATALOG[501];

        return $this->state(fn () => [
            'product_id'        => $product['product_id'],
            'product_name'      => $product['product_name'],
            'variant_id'        => $product['variant_id'],
            'product_image_url' => $product['product_image_url'],
            'unit_price'        => $product['unit_price'],
        ]);
    }

    public function forReturnRequest(ReturnRequest|int $returnRequest): static
    {
        $id = $returnRequest instanceof ReturnRequest ? $returnRequest->id : $returnRequest;

        return $this->state(fn () => ['return_id' => $id]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => [
            'inspection_result' => 'accepted',
            'restock_flag'      => true,
        ]);
    }

    public function acceptedWithDeduction(): static
    {
        return $this->state(fn () => [
            'inspection_result' => 'accepted_with_deduction',
            'restock_flag'      => true,
        ]);
    }

    public function rejectedInspection(): static
    {
        return $this->state(fn () => [
            'inspection_result' => 'rejected',
            'restock_flag'      => false,
        ]);
    }

    public function withQuantity(int $quantity): static
    {
        return $this->state(fn () => ['quantity' => $quantity]);
    }

    public function withPrice(float $unitPrice): static
    {
        return $this->state(fn () => ['unit_price' => $unitPrice]);
    }
}

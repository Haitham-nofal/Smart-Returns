<?php

namespace Database\Seeders;

use App\Models\ReturnItem;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ReturnItemSeeder extends Seeder
{
    /**
     * Clean Mock Catalog for returns demo data.
     */
    private const CATALOG = [
        1001 => ['id' => 501, 'name' => 'Classic Cotton Crewneck T-Shirt', 'variant_id' => 5012, 'image' => 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=300'],
        1002 => ['id' => 502, 'name' => 'Slim Fit Denim Jeans', 'variant_id' => 5013, 'image' => 'https://images.unsplash.com/photo-1542272604-780c96856592?w=300'],
        1003 => ['id' => 503, 'name' => 'Wireless Noise-Canceling Headphones', 'variant_id' => 5014, 'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=300'],
        1004 => ['id' => 504, 'name' => 'Breathable Running Sneakers', 'variant_id' => 5015, 'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=300'],
        1005 => ['id' => 505, 'name' => 'Leather Bifold Minimalist Wallet', 'variant_id' => 5016, 'image' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=300'],
        1006 => ['id' => 506, 'name' => 'Stainless Steel Insulated Water Bottle', 'variant_id' => 5017, 'image' => 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=300'],
        1007 => ['id' => 507, 'name' => 'Vintage Polarized Aviator Sunglasses', 'variant_id' => 5018, 'image' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?w=300'],
        1008 => ['id' => 508, 'name' => 'Water-Resistant Commuter Backpack', 'variant_id' => 5019, 'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=300'],
        1009 => ['id' => 509, 'name' => 'Merino Wool Knit Beanie Hat', 'variant_id' => 5020, 'image' => 'https://images.unsplash.com/photo-1576871337622-98d48d1cf531?w=300'],
        1010 => ['id' => 510, 'name' => 'Smart Fitness Tracker with HRM', 'variant_id' => 5021, 'image' => 'https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?w=300'],
    ];

    public function run(): void
    {
        $seller = Seller::query()->where('email', 'demo-seller@example.com')->firstOrFail();

        $scenarios = [
            1001 => ['status' => 'pending',   'amount' => 899.00],
            1002 => ['status' => 'refunded',  'amount' => 1200.00],
            1003 => ['status' => 'approved',  'amount' => 350.00],
            1004 => ['status' => 'in_transit','amount' => 650.00],
            1005 => ['status' => 'received',  'amount' => 800.00],
            1006 => ['status' => 'received',  'amount' => 500.00],
            1007 => ['status' => 'rejected',  'amount' => 250.00],
            1008 => ['status' => 'cancelled', 'amount' => 450.00],
            1009 => ['status' => 'refunded',  'amount' => 1000.00],
            1010 => ['status' => 'refunded',  'amount' => 600.00],
        ];

        foreach ($scenarios as $rmaNumber => $config) {
            $returnRequest = $seller->returnRequests()
                ->where('rma_no', "RMA-DEMO-{$rmaNumber}")
                ->first();

            if (! $returnRequest) {
                continue;
            }

            $product = self::CATALOG[$rmaNumber];
            $isAccepted = in_array($config['status'], ['received', 'refunded'], true);

            ReturnItem::updateOrCreate(
                [
                    'return_id'  => $returnRequest->id,
                    'product_id' => $product['id'],
                ],
                [
                    'order_item_id'     => 1111111000 + $rmaNumber,
                    'variant_id'        => $product['variant_id'],
                    'product_name'      => $product['name'],
                    'product_image_url' => $product['image'],
                    'quantity'          => 1,
                    'unit_price'        => $config['amount'],
                    'inspection_result' => $isAccepted ? 'accepted' : null,
                    'restock_flag'      => $isAccepted && $rmaNumber !== 1002,
                ]
            );
        }
    }
}
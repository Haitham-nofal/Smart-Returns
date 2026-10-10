<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ExchangeRequest;
use App\Models\Seller;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_index_returns_exchange_requests_with_exact_12_columns_format(): void
    {
        $response = $this->getJson('/api/v1/exchanges');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Exchange requests retrieved successfully',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'exchange_id',
                        'order_id',
                        'product_delivered',
                        'requested_product',
                        'buyer',
                        'price_difference',
                        'stock_availability',
                        'exchange_reason',
                        'buyer_notes',
                        'photos',
                        'exchange_settings_status',
                    ],
                ],
            ]);
    }

    public function test_index_filters_by_status(): void
    {
        $completedResponse = $this->getJson('/api/v1/exchanges?status=completed');
        $completedResponse->assertOk();
        foreach ($completedResponse->json('data') as $item) {
            $this->assertSame('Completed', $item['exchange_settings_status']);
        }

        $pendingResponse = $this->getJson('/api/v1/exchanges?status=pending');
        $pendingResponse->assertOk();
        foreach ($pendingResponse->json('data') as $item) {
            $this->assertSame('Pending', $item['exchange_settings_status']);
        }

        $rejectedResponse = $this->getJson('/api/v1/exchanges?status=rejected');
        $rejectedResponse->assertOk();
        foreach ($rejectedResponse->json('data') as $item) {
            $this->assertSame('Rejected', $item['exchange_settings_status']);
        }

        $allResponse = $this->getJson('/api/v1/exchanges?status=all');
        $allResponse->assertOk();
        $this->assertCount(4, $allResponse->json('data'));
    }

    public function test_show_returns_exchange_request_details(): void
    {
        $exchange = ExchangeRequest::where('exchange_number', 'EX-10482')->firstOrFail();

        $response = $this->getJson("/api/v1/exchanges/{$exchange->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'exchange_id'              => '#EX-10482',
                    'order_id'                 => '#ORD-58291',
                    'product_delivered'        => 'iPhone 14 128GB',
                    'requested_product'        => 'iPhone 14 256GB',
                    'buyer'                    => 'Sara Mohammed',
                    'price_difference'         => '120$',
                    'stock_availability'       => 'Available',
                    'exchange_reason'          => 'Wronge storage',
                    'buyer_notes'              => 'I want bigger storage',
                    'exchange_settings_status' => 'Completed',
                ],
            ]);
    }

    public function test_show_returns_404_when_not_found(): void
    {
        $response = $this->getJson('/api/v1/exchanges/999999');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Exchange request not found',
            ]);
    }

    public function test_api_prefix_without_v1_also_works(): void
    {
        $response = $this->getJson('/api/exchanges');
        $response->assertOk();
    }
}

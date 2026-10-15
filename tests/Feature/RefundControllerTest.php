<?php

namespace Tests\Feature;

use App\Models\Refund;
use App\Models\SellerUser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RefundControllerTest extends TestCase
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

    public function test_login_returns_valid_sanctum_token(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email'    => 'owner@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                        'seller_id',
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_index_returns_paginated_refunds_with_tab_counts(): void
    {
        $response = $this->getJson('/api/v1/refunds');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'counts' => [
                    'total_refund' => ['value', 'percentage'],
                    'refunded_amount' => ['value', 'percentage'],
                    'completed' => ['value', 'percentage'],
                    'pending' => ['value', 'percentage'],
                    'rejected' => ['value', 'percentage'],
                ],
                'data' => [
                    '*' => [
                        'id',
                        'order_id',
                        'order_number',
                        'order_date',
                        'customer' => [
                            'id',
                            'name',
                            'email',
                            'avatar_url',
                        ],
                        'refund_reason',
                        'refund_amount',
                        'status',
                        'refund_date',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);

        $this->assertTrue($response->json('success'));
        $this->assertSame('Refunds retrieved successfully', $response->json('message'));
    }

    public function test_show_returns_refund_details_successfully(): void
    {
        $refund = Refund::firstOrFail();
        $user = SellerUser::where('seller_id', $refund->seller_id)->firstOrFail();
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/refunds/{$refund->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'order_id',
                    'order_number',
                    'return_id',
                    'refund_amount',
                    'original_amount',
                    'method',
                    'status',
                    'status_label',
                    'customer',
                    'return_request' => [
                        'id',
                        'items',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Refund retrieved successfully',
                'data'    => [
                    'id' => $refund->id,
                ],
            ]);
    }

    public function test_show_returns_not_found_error_for_invalid_id(): void
    {
        $user = SellerUser::where('email', 'owner@example.com')->firstOrFail();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/refunds/999999');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Refund not found.',
            ]);
    }

    public function test_export_returns_streamed_csv(): void
    {
        $user = SellerUser::where('email', 'owner@example.com')->firstOrFail();
        Sanctum::actingAs($user);

        $response = $this->get('/api/v1/refunds/export');

        $response->assertOk();
        $this->assertTrue(str_contains($response->headers->get('content-disposition'), 'refunds_export_'));
    }

    public function test_index_returns_all_refunds_across_all_sellers(): void
    {
        $user = SellerUser::where('email', 'owner@example.com')->firstOrFail();
        Sanctum::actingAs($user);

        $totalInDb = Refund::count();

        $response = $this->getJson('/api/v1/refunds?per_page=100');

        $response->assertOk();
        $this->assertEquals($totalInDb, $response->json('meta.total'));
    }
}

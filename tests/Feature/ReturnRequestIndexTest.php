<?php

namespace Tests\Feature;

use App\Models\ReturnRequest;
use App\Models\Seller;
use App\Models\SellerUser;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReturnRequestIndexTest extends TestCase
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

    public function test_guests_receive_json_unauthorized_even_without_accept_header(): void
    {
        $this->get('/api/return-requests')->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.', 'errors' => null]);
    }

    public function test_default_web_users_cannot_access_seller_returns(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->getJson('/api/return-requests')->assertUnauthorized();
    }

    public function test_seller_session_is_loaded_by_the_guard(): void
    {
        $owner = $this->owner();
        $key = auth()->guard('seller')->getName();
        $this->withSession([$key => $owner->id])->getJson('/api/return-requests')
            ->assertOk()->assertJsonPath('data.pagination.total', 8);
    }

    public function test_list_is_scoped_to_seller_with_all_items_and_stable_pagination(): void
    {
        $foreignSeller = Seller::create([
            'name' => 'Other store', 'email' => 'other@example.com', 'phone' => '+201000000001',
            'status' => 'active', 'language' => 'en',
        ]);
        $foreignPolicy = $this->owner()->seller->returnPolicies()->first()->replicate();
        $foreignPolicy->seller_id = $foreignSeller->id;
        $foreignPolicy->save();
        $foreignReturn = ReturnRequest::first()->replicate();
        $foreignReturn->fill(['seller_id' => $foreignSeller->id, 'policy_id' => $foreignPolicy->id, 'rma_no' => 'OTHER-RETURN']);
        $foreignReturn->save();

        $returns = $this->owner()->seller->returnRequests()->orderByDesc('created_at')->orderByDesc('id')->get();
        $returns->first()->items()->create([
            'order_item_id' => 999, 'product_id' => 999, 'quantity' => 2, 'unit_price' => 25,
        ]);

        $first = $this->actingAs($this->owner(), 'seller')->getJson('/api/return-requests?per_page=2&seller_id='.$foreignSeller->id);
        $first->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('data.pagination.total', 8)
            ->assertJsonPath('data.pagination.last_page', 4)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonCount(2, 'data.items.0.items')
            ->assertJsonPath('data.items.0.id', $returns[0]->id)
            ->assertJsonMissing(['rma_no' => 'OTHER-RETURN'])
            ->assertJsonMissingPath('data.items.0.buyer_id');

        $this->getJson('/api/return-requests?per_page=2&page=2')->assertOk()
            ->assertJsonPath('data.items.0.id', $returns[2]->id)
            ->assertJsonPath('data.pagination.from', 3)
            ->assertJsonPath('data.pagination.to', 4);
    }

    public function test_each_status_can_be_filtered(): void
    {
        $this->actingAs($this->owner(), 'seller');
        foreach (ReturnRequest::distinct()->pluck('status') as $status) {
            $response = $this->getJson('/api/return-requests?status='.$status)->assertOk();
            $this->assertSame(ReturnRequest::where('status', $status)->count(), $response->json('data.pagination.total'));
            foreach ($response->json('data.items') as $item) {
                $this->assertSame($status, $item['status']);
            }
        }
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_return_field_errors(string $query, string $field): void
    {
        $this->actingAs($this->owner(), 'seller')->getJson('/api/return-requests?'.$query)
            ->assertUnprocessable()->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => [$field]]);
    }

    public static function invalidFilters(): array
    {
        return [
            ['status=accepted', 'status'], ['status[]=pending', 'status'],
            ['page=0', 'page'], ['page=abc', 'page'],
            ['per_page=101', 'per_page'], ['per_page=-1', 'per_page'], ['per_page=1.5', 'per_page'],
        ];
    }

    public function test_empty_and_out_of_range_pages_are_successful(): void
    {
        $this->actingAs($this->owner(), 'seller')->getJson('/api/return-requests?page=100')
            ->assertOk()->assertJsonPath('data.items', [])->assertJsonPath('data.pagination.from', null);

        $this->owner()->seller->returnRequests()->delete();
        $this->getJson('/api/return-requests')->assertOk()
            ->assertJsonPath('data.items', [])->assertJsonPath('data.pagination.total', 0);
    }

    public function test_inactive_sellers_are_forbidden(): void
    {
        $owner = $this->owner();
        $owner->seller->update(['status' => 'suspended']);
        $this->actingAs($owner, 'seller')->getJson('/api/return-requests')
            ->assertForbidden()->assertJsonPath('success', false);
    }

    private function owner(): SellerUser
    {
        return SellerUser::where('email', 'owner@example.com')->firstOrFail();
    }
}

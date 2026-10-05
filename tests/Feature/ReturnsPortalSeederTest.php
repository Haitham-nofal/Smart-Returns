<?php

namespace Tests\Feature;

use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\SellerUser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReturnsPortalSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
    }

    public function test_demo_data_is_consistent_and_can_be_seeded_again_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(7, ReturnRequest::distinct()->count('status'));
        foreach (ReturnRequest::with(['items', 'policy'])->get() as $return) {
            $this->assertNotEmpty($return->items);
            $this->assertSame($return->seller_id, $return->policy->seller_id);
        }
        foreach (Refund::with('returnRequest.items')->get() as $refund) {
            $this->assertSame($refund->seller_id, $refund->returnRequest->seller_id);
            $this->assertEquals($refund->original_amount, $refund->returnRequest->items->sum(
                fn ($item) => $item->quantity * $item->unit_price
            ));
            $this->assertSame($refund->status === 'completed', $refund->refunded_at !== null);
        }

        $tables = ['sellers', 'seller_users', 'return_policies', 'return_requests', 'return_items',
            'refunds', 'exchange_requests', 'otps', 'notifications', 'status_events', 'support_tickets', 'ticket_messages'];
        $counts = collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);
        $owner = SellerUser::where('email', 'owner@example.com')->firstOrFail();
        $owner->update(['name' => 'Edited owner']);
        $password = $owner->password;

        $this->seed(DatabaseSeeder::class);

        foreach ($counts as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertSame('Edited owner', $owner->fresh()->name);
        $this->assertSame($password, $owner->fresh()->password);
    }
}

<?php

namespace Tests\Feature;

use App\Models\SupportAgent;
use App\Models\Seller;
use App\Models\SellerUser;
use App\Models\Chat;
use App\Models\Message;
use App\Models\SupportTicket;
use App\Models\TicketAttachment;
use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Policies\SupportAgentPolicy;
use App\Policies\SupportTicketPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SupportChatApiRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    public function test_support_and_chat_routes_resolve_to_existing_authenticated_actions(): void
    {
        $routes = [
            'support.index' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketController@index',
            'support.store' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketController@store',
            'support.show' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketController@show',
            'support.update' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketController@update',
            'support.destroy' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketController@destroy',
            'api.support-agents.index' => 'App\\Http\\Controllers\\Api\\Support\\SupportAgentController@index',
            'api.support.assign' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketWorkflowController@assign',
            'api.support.status' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketWorkflowController@updateStatus',
            'api.support.close' => 'App\\Http\\Controllers\\Api\\Support\\SupportTicketWorkflowController@close',
            'api.chats.open' => 'App\\Http\\Controllers\\Api\\ChatController@openForTicket',
            'api.chats.messages.index' => 'App\\Http\\Controllers\\Api\\ChatController@indexMessages',
            'api.chats.messages.store' => 'App\\Http\\Controllers\\Api\\ChatController@storeMessage',
            'api.chats.messages.update' => 'App\\Http\\Controllers\\Api\\ChatController@updateMessage',
            'api.chats.messages.destroy' => 'App\\Http\\Controllers\\Api\\ChatController@destroyMessage',
            'api.chats.read' => 'App\\Http\\Controllers\\Api\\ChatController@markAsRead',
        ];

        foreach ($routes as $name => $action) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Missing route [{$name}].");
            $this->assertSame($action, $route->getActionName());
            $this->assertContains('auth:api', $route->middleware());
        }

        $attachmentRoute = collect(Route::getRoutes()->getRoutes())
            ->firstWhere('uri', 'api/support/{support}/attachments');

        $this->assertNotNull($attachmentRoute);
        $this->assertSame(
            'App\\Http\\Controllers\\Api\\Support\\SupportTicketAttachmentController@index',
            $attachmentRoute->getActionName()
        );
        $this->assertContains('auth:api', $attachmentRoute->middleware());
    }

    public function test_support_policies_are_discovered_for_their_models(): void
    {
        $this->assertInstanceOf(
            SupportAgentPolicy::class,
            Gate::getPolicyFor(SupportAgent::class)
        );
        $this->assertInstanceOf(
            SupportTicketPolicy::class,
            Gate::getPolicyFor(SupportTicket::class)
        );
    }

    public function test_ticket_attachments_description_and_seller_scope_work(): void
    {
        Storage::fake('public');
        $sellerUser = $this->makeSellerUser('seller');
        $otherSellerUser = $this->makeSellerUser('seller');
        $file = UploadedFile::fake()->create(
            'return-evidence.pdf',
            2,
            'application/pdf'
        );

        $this->actingAs($sellerUser, 'api');

        $response = $this->post('/api/support', [
            'category' => 'returns',
            'subject' => 'Return label unavailable',
            'description' => 'The approved return has no downloadable label.',
            'attachments' => [$file],
        ], [
            'Accept' => 'application/json',
        ]);

        $response->assertCreated()
            ->assertJsonPath(
                'data.description',
                'The approved return has no downloadable label.'
            )
            ->assertJsonPath(
                'data.attachments.0.file_name',
                'return-evidence.pdf'
            )
            ->assertJsonPath('data.attachments.0.mime_type', 'application/pdf');

        $ticketId = $response->json('data.id');
        $attachment = TicketAttachment::query()->firstOrFail();
        $this->assertTrue(
            Storage::disk('public')->exists($attachment->path)
        );
        $this->assertStringContainsString(
            '/storage/ticket-attachments/',
            $response->json('data.attachments.0.url')
        );

        $this->getJson('/api/support')
            ->assertOk()
            ->assertJsonPath('data.tickets.0.id', $ticketId);
        $this->getJson("/api/support/{$ticketId}/attachments")
            ->assertOk()
            ->assertJsonPath(
                'data.attachments.0.file_name',
                'return-evidence.pdf'
            );

        $otherTicket = $this->makeTicket($otherSellerUser);
        $this->getJson("/api/support/{$otherTicket->id}")
            ->assertForbidden();
        $this->getJson("/api/support/{$otherTicket->id}/attachments")
            ->assertForbidden();

        $this->deleteJson("/api/support/{$ticketId}")
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->assertFalse(
            Storage::disk('public')->exists($attachment->path)
        );
        $this->assertDatabaseMissing('ticket_attachments', [
            'id' => $attachment->id,
        ]);
    }

    public function test_only_owner_can_list_agents_and_run_ticket_workflow(): void
    {
        $sellerUser = $this->makeSellerUser('seller');
        $owner = $this->makeSellerUser('owner');
        $ticket = $this->makeTicket($sellerUser);
        $agent = SupportAgent::query()->create([
            'name' => 'Active Agent',
            'email' => 'agent@example.test',
            'status' => 'active',
        ]);
        SupportAgent::query()->create([
            'name' => 'Inactive Agent',
            'email' => 'inactive-agent@example.test',
            'status' => 'inactive',
        ]);

        $this->actingAs($sellerUser, 'api');
        $this->getJson('/api/support-agents')->assertForbidden();
        $this->patchJson("/api/support/{$ticket->id}/status", [
            'status' => 'in_progress',
        ])->assertForbidden();

        $this->actingAs($owner, 'api');
        $this->getJson('/api/support-agents')
            ->assertOk()
            ->assertJsonCount(1, 'data.agents')
            ->assertJsonPath('data.agents.0.id', $agent->id);
        $this->patchJson("/api/support/{$ticket->id}/assign", [
            'assigned_agent_id' => $agent->id,
        ])->assertOk()
            ->assertJsonPath('data.assigned_agent_id', $agent->id);
        $this->patchJson("/api/support/{$ticket->id}/status", [
            'status' => 'in_progress',
        ])->assertOk()
            ->assertJsonPath('data.status', 'in_progress');
        $this->patchJson("/api/support/{$ticket->id}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_chat_message_rules_events_read_state_and_latest_preview(): void
    {
        Storage::fake('public');
        Event::fake([
            MessageSent::class,
            MessageUpdated::class,
            MessageDeleted::class,
        ]);

        $sellerUser = $this->makeSellerUser('seller');
        $peer = $this->makeSellerUser('seller');
        $otherSellerUser = $this->makeSellerUser('seller');
        $ticket = $this->makeTicket($sellerUser);

        $this->actingAs($sellerUser, 'api');

        $chatResponse = $this->postJson(
            "/api/chats/tickets/{$ticket->id}"
        )->assertOk();
        $chatId = $chatResponse->json('data.id');
        $this->postJson("/api/chats/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $chatId);

        $this->postJson("/api/chats/{$chatId}/messages", [
            'body' => 'First message',
        ])->assertCreated();
        $ownMessage = Message::query()->firstOrFail();

        $this->patchJson(
            "/api/chats/{$chatId}/messages/{$ownMessage->id}",
            ['body' => 'Edited first message']
        )->assertOk()
            ->assertJsonPath('data.body', 'Edited first message');
        $this->assertDatabaseHas('chats', [
            'id' => $chatId,
            'last_message' => 'Edited first message',
        ]);

        $incomingMessage = $peer->sentMessages()->create([
            'chat_id' => $chatId,
            'type' => 'text',
            'body' => 'Incoming reply',
        ]);
        $this->patchJson(
            "/api/chats/{$chatId}/messages/{$incomingMessage->id}",
            ['body' => 'Not my message']
        )->assertForbidden();

        $this->postJson("/api/chats/{$chatId}/read")
            ->assertOk()
            ->assertJsonPath('data.updated_count', 1);
        $this->assertNotNull($incomingMessage->fresh()->read_at);
        $this->assertNull($ownMessage->fresh()->read_at);

        $this->actingAs($otherSellerUser, 'api')
            ->getJson("/api/chats/{$chatId}/messages")
            ->assertNotFound();
        $foreignTicket = $this->makeTicket($otherSellerUser);
        $owner = $this->makeSellerUser('owner');
        $this->actingAs($owner, 'api')
            ->postJson("/api/chats/tickets/{$foreignTicket->id}")
            ->assertOk();
        $this->actingAs($sellerUser, 'api');

        $attachmentResponse = $this->post(
            "/api/chats/{$chatId}/messages",
            [
                'attachments' => [UploadedFile::fake()->create(
                    'details.pdf',
                    2,
                    'application/pdf'
                )],
            ],
            ['Accept' => 'application/json']
        )->assertCreated();

        $attachmentMessageId = $attachmentResponse->json('data.id');
        $attachmentMessage = Message::query()->findOrFail(
            $attachmentMessageId
        );
        $attachmentPath = $attachmentMessage->attachments()->value('path');
        $this->assertTrue(
            Storage::disk('public')->exists($attachmentPath)
        );

        $this->getJson("/api/chats/{$chatId}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.attachments.0.mime_type', 'application/pdf');
        $this->patchJson(
            "/api/chats/{$chatId}/messages/{$attachmentMessageId}",
            ['body' => 'Cannot edit an attachment-only message']
        )->assertUnprocessable();

        $this->deleteJson(
            "/api/chats/{$chatId}/messages/{$attachmentMessageId}"
        )->assertOk();

        $this->assertDatabaseHas('chats', [
            'id' => $chatId,
            'last_message' => 'Incoming reply',
        ]);
        $this->assertEquals(
            $incomingMessage->created_at->toISOString(),
            Chat::query()->findOrFail($chatId)->last_message_at->toISOString()
        );
        $this->assertFalse(
            Storage::disk('public')->exists($attachmentPath)
        );
        Event::assertDispatched(MessageSent::class);
        Event::assertDispatched(MessageUpdated::class);
        Event::assertDispatched(MessageDeleted::class);
    }

    private function makeSellerUser(string $role): SellerUser
    {
        $id = Seller::query()->count() + 1;
        $seller = Seller::query()->create([
            'name' => "Seller {$id}",
            'email' => "seller{$id}@example.test",
            'phone' => "555000000{$id}",
            'status' => 'active',
            'language' => 'en',
        ]);

        return SellerUser::query()->forceCreate([
            'seller_id' => $seller->id,
            'name' => "Test {$role} {$id}",
            'email' => "{$role}{$id}@example.test",
            'phone' => "555100000{$id}",
            'password' => 'not-used-in-test',
            'role' => $role,
        ]);
    }

    private function makeTicket(SellerUser $sellerUser): SupportTicket
    {
        return SupportTicket::query()->create([
            'seller_id' => $sellerUser->seller_id,
            'created_by' => $sellerUser->id,
            'category' => 'returns',
            'subject' => 'Test support ticket',
            'description' => 'Test description',
            'status' => 'open',
        ]);
    }
}
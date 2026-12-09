<?php

namespace Tests\Feature;

use App\Filament\Pages\Messenger;
use App\Models\Message;
use App\Models\User;
use App\Services\Messenger\MessengerService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MessengerNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_incoming_participant_messages_are_returned_even_with_view_all_permission(): void
    {
        $recipient = User::factory()->create();
        $recipient->givePermissionTo(Permission::findOrCreate('messenger.view_all', 'web'));
        $sender = User::factory()->create();
        $other = User::factory()->create();
        $service = app(MessengerService::class);
        $chat = $service->findOrCreateDirect($sender, $recipient);
        $private = $service->findOrCreateDirect($sender, $other);
        $incoming = $service->sendMessage($chat, $sender, 'Новое сообщение');
        $service->sendMessage($chat, $recipient, 'Своё сообщение');
        $service->sendMessage($private, $sender, 'Чужой секрет');
        $deleted = $service->sendMessage($chat, $sender, 'Удалено');
        $deleted->update(['deleted_at' => now()]);
        $chat->messages()->create(['type' => Message::TYPE_SYSTEM, 'body' => 'Системное']);

        $response = $this->actingAs($recipient)->getJson(route('messenger.notifications.index', ['after' => 0]))->assertOk();
        $response->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.id', $incoming->id)
            ->assertJsonPath('messages.0.sender', $sender->name)
            ->assertJsonPath('messages.0.url', route('filament.admin.pages.messenger', ['selectedConversationId' => $chat->id]));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('Чужой секрет', $response->getContent());
    }

    public function test_cursor_batches_do_not_drop_messages_and_attachment_preview_is_safe(): void
    {
        [$recipient, $sender] = User::factory()->count(2)->create()->all();
        $chat = app(MessengerService::class)->findOrCreateDirect($sender, $recipient);
        for ($index = 0; $index < 23; $index++) {
            $chat->messages()->create(['sender_id' => $sender->id, 'body' => null, 'type' => Message::TYPE_ATTACHMENT]);
        }
        $this->actingAs($recipient);
        $first = $this->getJson(route('messenger.notifications.index', ['after' => 0]))->assertOk()->assertJsonCount(20, 'messages')->assertJsonPath('has_more', true);
        $second = $this->getJson(route('messenger.notifications.index', ['after' => $first->json('cursor')]))->assertOk()->assertJsonCount(3, 'messages')->assertJsonPath('has_more', false)->assertJsonPath('messages.0.preview', 'Вложение');
        $this->getJson(route('messenger.notifications.index', ['after' => $second->json('cursor')]))->assertOk()->assertJsonCount(0, 'messages');
    }

    public function test_mute_is_persisted_only_for_the_current_participant_and_can_be_reversed(): void
    {
        [$recipient, $sender] = User::factory()->count(2)->create()->all();
        $service = app(MessengerService::class);
        $chat = $service->findOrCreateDirect($sender, $recipient);
        $message = $service->sendMessage($chat, $sender, 'Проверка');
        $this->actingAs($recipient)->postJson(route('messenger.notifications.mute', $chat), ['muted' => true])->assertOk()->assertJsonPath('muted', true);
        $this->assertTrue($chat->participants()->where('user_id', $recipient->id)->firstOrFail()->isMuted());
        $this->assertFalse($chat->participants()->where('user_id', $sender->id)->firstOrFail()->isMuted());
        $this->getJson(route('messenger.notifications.index', ['after' => 0]))->assertOk()->assertJsonCount(0, 'messages');
        $this->postJson(route('messenger.notifications.mute', $chat), ['muted' => false])->assertOk();
        $this->getJson(route('messenger.notifications.index', ['after' => 0]))->assertOk()->assertJsonPath('messages.0.id', $message->id);
    }

    public function test_expired_mute_allows_alerts_and_archived_chat_does_not(): void
    {
        [$recipient, $sender] = User::factory()->count(2)->create()->all();
        $service = app(MessengerService::class);
        $chat = $service->findOrCreateDirect($sender, $recipient);
        $service->sendMessage($chat, $sender, 'Новое');
        $participant = $chat->participants()->where('user_id', $recipient->id)->firstOrFail();
        $participant->update(['muted_until' => now()->subMinute()]);
        $this->actingAs($recipient)->getJson(route('messenger.notifications.index', ['after' => 0]))->assertOk()->assertJsonCount(1, 'messages');
        $participant->update(['is_archived' => true]);
        $this->getJson(route('messenger.notifications.index', ['after' => 0]))->assertOk()->assertJsonCount(0, 'messages');
    }

    public function test_outsider_cannot_mute_and_guests_cannot_read_alerts(): void
    {
        $this->getJson(route('messenger.notifications.index', ['after' => 0]))->assertUnauthorized();
        [$recipient, $sender, $outsider] = User::factory()->count(3)->create()->all();
        $outsider->givePermissionTo(Permission::findOrCreate('messenger.view_all', 'web'));
        $chat = app(MessengerService::class)->findOrCreateDirect($sender, $recipient);
        $this->actingAs($outsider)->postJson(route('messenger.notifications.mute', $chat), ['muted' => true])->assertForbidden();
        $this->assertNull($chat->participants()->where('user_id', $recipient->id)->value('muted_until'));
    }

    public function test_messenger_button_mutes_and_unmutes_without_affecting_membership(): void
    {
        [$recipient, $sender] = User::factory()->count(2)->create()->all();
        $chat = app(MessengerService::class)->findOrCreateDirect($sender, $recipient);
        $this->actingAs($recipient);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(Messenger::class, ['selectedConversationId' => $chat->id])
            ->call('toggleMute')->assertDispatched('messenger-mute-changed')
            ->assertSee('Включить уведомления')->call('toggleMute')->assertSee('Без уведомлений');
        $this->assertDatabaseCount('conversation_participants', 2);
        $this->assertNull($chat->participants()->where('user_id', $recipient->id)->value('muted_until'));
    }

    public function test_alerts_are_in_staff_layouts_but_not_in_guest_pages(): void
    {
        $this->get('/catalog3')->assertOk()->assertDontSee('id="messenger-alerts"', false);
        $staff = User::factory()->create();
        $staff->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->actingAs($staff);
        foreach (['/catalog3', '/catalog', '/business', '/', '/admin/messenger', '/admin/products'] as $url) {
            $this->get($url)->assertOk()->assertSee('id="messenger-alerts"', false);
        }
    }
}

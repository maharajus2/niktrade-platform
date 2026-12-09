<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\Messenger\MessengerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MessengerNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('web');
        abort_if($user->isArchived(), 403);
        $data = $request->validate(['after' => ['required', 'integer', 'min:0']]);
        $ceiling = (int) Message::max('id');

        $messages = Message::query()
            ->where('id', '>', $data['after'])
            ->where('id', '<=', $ceiling)
            ->where('sender_id', '!=', $user->id)
            ->where('type', '!=', Message::TYPE_SYSTEM)
            ->whereNull('deleted_at')
            ->whereHas('conversation', fn ($query) => $query
                ->where('is_archived', false)
                ->whereHas('participants', fn ($participants) => $participants
                    ->where('user_id', $user->id)
                    ->where('is_archived', false)
                    ->where(fn ($mute) => $mute->whereNull('muted_until')->orWhere('muted_until', '<=', now()))))
            ->with(['sender:id,name', 'conversation.users:id,name'])
            ->orderBy('id')
            ->limit(20)
            ->get();

        return response()->json([
            'cursor' => $messages->count() === 20 ? (int) $messages->last()->id : max((int) $data['after'], $ceiling),
            'has_more' => $messages->count() === 20,
            'messages' => $messages->map(fn (Message $message): array => [
                'id' => $message->id,
                'conversation_id' => $message->conversation_id,
                'sender' => $message->sender?->name ?: 'Сотрудник',
                'title' => $message->conversation->displayTitleFor($user),
                'preview' => Str::limit($message->body ?: 'Вложение', 180),
                'url' => route('filament.admin.pages.messenger', ['selectedConversationId' => $message->conversation_id]),
                'mute_url' => route('messenger.notifications.mute', $message->conversation_id),
            ]),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function mute(Request $request, Conversation $conversation, MessengerService $messenger): JsonResponse
    {
        $user = $request->user('web');
        abort_if($user->isArchived(), 403);
        $data = $request->validate(['muted' => ['required', 'boolean']]);
        $messenger->setMuted($conversation, $user, (bool) $data['muted']);

        return response()->json(['muted' => (bool) $data['muted']])->header('Cache-Control', 'no-store, private');
    }
}

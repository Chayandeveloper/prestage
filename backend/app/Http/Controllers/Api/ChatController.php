<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /**
     * Get all conversations for the authenticated user.
     * Auto-syncs any accepted connections so they always appear in the chat list.
     */
    public function getConversations(Request $request)
    {
        $userId = $request->user()->id;

        // Auto-ensure 1-to-1 direct conversations exist for all accepted connections of this user (no N+1)
        $connections = Connection::where('user1_id', $userId)
            ->orWhere('user2_id', $userId)
            ->get(['user1_id', 'user2_id']);

        if ($connections->isNotEmpty()) {
            $connectedUserIds = $connections->map(function ($conn) use ($userId) {
                return (int) ($conn->user1_id == $userId ? $conn->user2_id : $conn->user1_id);
            })->unique()->values()->all();

            // Fetch IDs of users who already share a direct conversation with current user in one query
            $existingOtherUserIds = DB::table('conversation_user as cu_me')
                ->join('conversation_user as cu_other', function ($join) use ($userId) {
                    $join->on('cu_me.conversation_id', '=', 'cu_other.conversation_id')
                        ->where('cu_other.user_id', '!=', $userId);
                })
                ->join('conversations as c', 'c.id', '=', 'cu_me.conversation_id')
                ->where('cu_me.user_id', $userId)
                ->where('c.conversation_type', 'direct')
                ->whereIn('cu_other.user_id', $connectedUserIds)
                ->pluck('cu_other.user_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

            $missingUserIds = array_diff($connectedUserIds, $existingOtherUserIds);

            foreach ($missingUserIds as $otherId) {
                $newConv = Conversation::create([
                    'conversation_type' => 'direct',
                    'last_message' => 'Connected! Say hello.',
                    'last_message_at' => now(),
                ]);
                $newConv->participants()->syncWithoutDetaching([$userId, $otherId]);
            }
        }

        // Return 1-to-1 direct conversations and accepted plan group conversations
        $conversations = Conversation::whereIn('conversation_type', ['direct', 'group'])
            ->whereHas('participants', function ($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->with(['participants:id,name,role,city', 'lastMessageSender:id,name'])
            ->orderBy('last_message_at', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();

        // Attach linked customer plan metadata (if any) in one query
        $convIds = $conversations->pluck('id')->all();
        $plansByConv = empty($convIds)
            ? collect()
            : \App\Models\CustomerPlan::whereIn('conversation_id', $convIds)
                ->get(['id', 'conversation_id', 'title', 'category', 'venue_name', 'city', 'scheduled_at', 'meetup_type', 'status'])
                ->keyBy('conversation_id');

        $conversations->transform(function ($conv) use ($plansByConv) {
            $plan = $plansByConv->get($conv->id);
            if ($plan) {
                $conv->setAttribute('planId', $plan->id);
                $conv->setAttribute('planTitle', $plan->title);
                $conv->setAttribute('planCategory', $plan->category);
                $conv->setAttribute('planVenue', $plan->venue_name . ', ' . $plan->city);
                $conv->setAttribute('planScheduledAt', $plan->scheduled_at?->toIso8601String());
                $conv->setAttribute('planStatus', $plan->status);
            }
            return $conv;
        });

        return response()->json($conversations);
    }

    /**
     * Get messages for a given conversation.
     * Ordered by created_at DESC so frontend's .reverse() restores natural chronological order.
     */
    public function getMessages(Request $request, $id)
    {
        $userId = $request->user()->id;

        $membership = DB::table('conversation_user')
            ->where('conversation_id', $id)
            ->where('user_id', $userId)
            ->first(['unread_count']);

        if (!$membership) {
            return response()->json(['message' => 'Unauthorized conversation access'], 403);
        }

        // Only run write queries when there are actually unread messages
        if (($membership->unread_count ?? 0) > 0) {
            DB::table('conversation_user')
                ->where('conversation_id', $id)
                ->where('user_id', $userId)
                ->update(['unread_count' => 0]);

            Message::where('conversation_id', $id)
                ->where('sender_id', '!=', $userId)
                ->where('status', '!=', 'read')
                ->update(['status' => 'read']);
        }

        $messages = Message::where('conversation_id', $id)
            ->select('id', 'conversation_id', 'sender_id', 'content', 'message_type', 'status', 'reply_to_id', 'created_at', 'updated_at')
            ->with(['sender:id,name', 'replyTo:id,conversation_id,sender_id,content,message_type,created_at', 'replyTo.sender:id,name'])
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json($messages);
    }

    /**
     * Send a text-only message to a specific 1-to-1 conversation.
     */
    public function sendMessageToConversation(Request $request, $id)
    {
        $userId = $request->user()->id;

        $isAllowedType = Conversation::where('id', $id)
            ->whereIn('conversation_type', ['direct', 'group'])
            ->exists();

        if (!$isAllowedType) {
            return response()->json(['message' => 'Conversation type not supported'], 403);
        }

        $isMember = DB::table('conversation_user')
            ->where('conversation_id', $id)
            ->where('user_id', $userId)
            ->exists();

        if (!$isMember) {
            return response()->json(['message' => 'Unauthorized conversation access'], 403);
        }

        $content = $request->input('content') ?? $request->input('message') ?? '';
        $messageType = $request->input('messageType') ?? $request->input('message_type') ?? 'text';
        $image = $request->input('image');
        $replyToId = $request->input('reply_to_id') ?? $request->input('replyToId');
        if (is_array($replyToId) && isset($replyToId['id'])) {
            $replyToId = $replyToId['id'];
        } elseif (is_array($replyToId) && isset($replyToId['_id'])) {
            $replyToId = $replyToId['_id'];
        }

        // Strictly disallow image/picture sharing in chat
        $containsImageData = $messageType === 'image'
            || !empty($image)
            || (is_string($content) && preg_match('/^data:image\//i', ltrim($content)))
            || (is_string($content) && str_contains($content, '|||CAPTION|||'));

        if ($containsImageData) {
            return response()->json([
                'message' => 'Sharing pictures and images is disabled. Only text messages are allowed.'
            ], 422);
        }

        $trimmed = trim((string) $content);
        if ($trimmed === '') {
            return response()->json(['message' => 'Message content is required'], 422);
        }

        if (mb_strlen($trimmed) > 2000) {
            return response()->json(['message' => 'Message must be 2000 characters or fewer'], 422);
        }

        $messageData = [
            'conversation_id' => $id,
            'sender_id' => $userId,
            'content' => $trimmed,
            'message_type' => 'text',
            'status' => 'sent',
        ];

        if (!empty($replyToId)) {
            $messageData['reply_to_id'] = $replyToId;
        }

        $message = Message::create($messageData);

        Conversation::where('id', $id)->update([
            'last_message' => mb_substr($trimmed, 0, 150),
            'last_message_at' => now(),
            'last_message_sender_id' => $userId,
        ]);

        // Increment unread count for other participant
        DB::table('conversation_user')
            ->where('conversation_id', $id)
            ->where('user_id', '!=', $userId)
            ->increment('unread_count');

        $message->load(['sender:id,name', 'replyTo:id,conversation_id,sender_id,content,message_type,created_at', 'replyTo.sender:id,name']);
        return response()->json($message, 201);
    }

    /**
     * General send endpoint supporting receiverId or conversationId.
     */
    public function sendMessage(Request $request)
    {
        $userId = $request->user()->id;
        $conversationId = $request->input('conversationId') ?? $request->input('conversation_id');
        $receiverId = $request->input('receiverId') ?? $request->input('receiver_id');

        if ($conversationId) {
            return $this->sendMessageToConversation($request, $conversationId);
        }

        if (!$receiverId) {
            return response()->json(['message' => 'Either conversationId or receiverId is required'], 422);
        }

        // Check privacy / connection
        $sender = $request->user();
        $receiver = User::find($receiverId);

        if (!$receiver) {
            return response()->json(['message' => 'Recipient user not found'], 404);
        }

        if ($sender->role === 'customer' && $receiver->role === 'customer') {
            $connected = Connection::where(function($q) use ($userId, $receiverId) {
                $q->where('user1_id', $userId)->where('user2_id', $receiverId);
            })->orWhere(function($q) use ($userId, $receiverId) {
                $q->where('user1_id', $receiverId)->where('user2_id', $userId);
            })->exists();

            if (!$connected) {
                return response()->json(['message' => 'You must connect with this user first before messaging.'], 403);
            }
        }

        // Find or create direct conversation
        $conversation = Conversation::where('conversation_type', 'direct')
            ->whereHas('participants', function($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->whereHas('participants', function($q) use ($receiverId) {
                $q->where('users.id', $receiverId);
            })
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'conversation_type' => 'direct',
                'last_message_at' => now(),
            ]);
            $conversation->participants()->syncWithoutDetaching([$userId, $receiverId]);
        }

        return $this->sendMessageToConversation($request, $conversation->id);
    }

    /**
     * Create or get a direct conversation.
     */
    public function createDirectConversation(Request $request)
    {
        $request->validate(['receiverId' => 'required']);
        $senderId = $request->user()->id;
        $receiverId = $request->receiverId;

        $sender = $request->user();
        $receiver = User::find($receiverId);

        if ($sender->role === 'customer' && $receiver?->role === 'customer') {
            $connected = Connection::where(function($q) use ($senderId, $receiverId) {
                $q->where('user1_id', $senderId)->where('user2_id', $receiverId);
            })->orWhere(function($q) use ($senderId, $receiverId) {
                $q->where('user1_id', $receiverId)->where('user2_id', $senderId);
            })->exists();

            if (!$connected) {
                return response()->json(['message' => 'You must connect with this user first before messaging.'], 403);
            }
        }

        $conversation = Conversation::where('conversation_type', 'direct')
            ->whereHas('participants', function($q) use ($senderId) {
                $q->where('users.id', $senderId);
            })
            ->whereHas('participants', function($q) use ($receiverId) {
                $q->where('users.id', $receiverId);
            })
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'conversation_type' => 'direct',
                'last_message' => 'Connected! Say hello.',
                'last_message_at' => now(),
            ]);
            $conversation->participants()->attach([$senderId, $receiverId]);
        }

        return response()->json($conversation->load('participants:id,name,role,city'), 201);
    }

    /**
     * Get contacts list for ChatInterface component.
     */
    public function getContacts(Request $request)
    {
        $userId = $request->user()->id;
        $city = $request->query('city');

        $connections = Connection::where('user1_id', $userId)
            ->orWhere('user2_id', $userId)
            ->get(['user1_id', 'user2_id']);

        $contactIds = $connections->map(function($conn) use ($userId) {
            return $conn->user1_id == $userId ? $conn->user2_id : $conn->user1_id;
        })->unique();

        $query = User::whereIn('id', $contactIds);
        if (!empty($city) && $city !== 'All Cities') {
            $query->where('city', $city);
        }

        $contacts = $query->select('id', 'name', 'role', 'city')->get();
        return response()->json($contacts);
    }

    /**
     * Get direct message history with a specific contact ID for ChatInterface.
     */
    public function getDirectMessagesWithUser(Request $request, $otherUserId)
    {
        $userId = $request->user()->id;

        $conversation = Conversation::where('conversation_type', 'direct')
            ->whereHas('participants', function($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->whereHas('participants', function($q) use ($otherUserId) {
                $q->where('users.id', $otherUserId);
            })
            ->first();

        if (!$conversation) {
            return response()->json([]);
        }

        $messages = Message::where('conversation_id', $conversation->id)
            ->select('id', 'conversation_id', 'sender_id', 'content', 'message_type', 'status', 'reply_to_id', 'created_at', 'updated_at')
            ->with(['sender:id,name', 'replyTo:id,conversation_id,sender_id,content,message_type,created_at', 'replyTo.sender:id,name'])
            ->orderBy('created_at', 'asc')
            ->limit(100)
            ->get();

        return response()->json($messages);
    }

    /**
     * Mark messages in a conversation as read.
     */
    public function markMessagesAsRead(Request $request, $id)
    {
        $userId = $request->user()->id;

        $isMember = DB::table('conversation_user')
            ->where('conversation_id', $id)
            ->where('user_id', $userId)
            ->exists();

        if (!$isMember) {
            return response()->json(['message' => 'Unauthorized conversation access'], 403);
        }

        Message::where('conversation_id', $id)
            ->where('sender_id', '!=', $userId)
            ->where('status', '!=', 'read')
            ->update(['status' => 'read']);

        DB::table('conversation_user')
            ->where('conversation_id', $id)
            ->where('user_id', $userId)
            ->update(['unread_count' => 0]);

        return response()->json(['message' => 'Messages marked as read']);
    }
}

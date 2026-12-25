<?php

namespace App\Models;

class Message extends BaseModel
{
    protected $casts = [
        'deleted' => 'boolean',
        'edited' => 'boolean',
    ];

    protected $appends = ['conversationId', 'messageType', 'createdAt', 'replyToId'];

    public function getConversationIdAttribute()
    {
        return (string) ($this->attributes['conversation_id'] ?? '');
    }

    public function getMessageTypeAttribute()
    {
        return $this->attributes['message_type'] ?? 'text';
    }

    public function getCreatedAtAttribute()
    {
        return isset($this->attributes['created_at']) && $this->attributes['created_at']
            ? (is_string($this->attributes['created_at']) ? $this->attributes['created_at'] : $this->asDateTime($this->attributes['created_at'])->toISOString())
            : null;
    }

    public function getReplyToIdAttribute()
    {
        return isset($this->attributes['reply_to_id']) && $this->attributes['reply_to_id']
            ? (string) $this->attributes['reply_to_id']
            : null;
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function replyTo()
    {
        return $this->belongsTo(Message::class, 'reply_to_id');
    }
}

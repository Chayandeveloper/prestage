<?php

namespace App\Models;

class Conversation extends BaseModel
{
    protected $casts = [
        'is_archived' => 'boolean',
        'last_message_at' => 'datetime',
    ];

    protected $appends = ['conversationType', 'lastMessage', 'lastMessageAt', 'unreadCount'];

    public function getConversationTypeAttribute()
    {
        return $this->attributes['conversation_type'] ?? 'direct';
    }

    public function getLastMessageAttribute()
    {
        return $this->attributes['last_message'] ?? null;
    }

    public function getLastMessageAtAttribute()
    {
        return isset($this->attributes['last_message_at']) && $this->attributes['last_message_at']
            ? (is_string($this->attributes['last_message_at']) ? $this->attributes['last_message_at'] : $this->asDateTime($this->attributes['last_message_at'])->toISOString())
            : null;
    }

    public function getUnreadCountAttribute()
    {
        $counts = [];
        if ($this->relationLoaded('participants')) {
            foreach ($this->participants as $p) {
                $counts[(string)$p->id] = (int)($p->pivot->unread_count ?? 0);
            }
        }
        return (object) $counts;
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'conversation_user')->withPivot('unread_count');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function lastMessageSender()
    {
        return $this->belongsTo(User::class, 'last_message_sender_id');
    }
}

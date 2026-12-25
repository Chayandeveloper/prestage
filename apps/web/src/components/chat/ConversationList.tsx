import React, { useState, useMemo } from 'react';
import { cn } from '@/lib/utils';
import { Conversation, useChatStore } from '@/store/useChatStore';
import { Search } from 'lucide-react';

interface Props {
  conversations: Conversation[];
  userId: string;
}

export function ConversationList({ conversations, userId }: Props) {
  const { activeConversation, setActiveConversation, onlineUsers, typingUsers } = useChatStore();
  const [search, setSearch] = useState('');

  const formatMessageTime = (dateString?: string) => {
    if (!dateString) return '';
    try {
      const date = new Date(dateString);
      if (isNaN(date.getTime())) return '';
      const now = new Date();
      const diffMs = now.getTime() - date.getTime();
      const diffMin = Math.floor(diffMs / 60000);

      if (diffMin < 1) return 'Just now';
      if (diffMin < 60) return `${diffMin}m`;
      
      const isToday = now.toDateString() === date.toDateString();
      if (isToday) {
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      }

      const yesterday = new Date();
      yesterday.setDate(now.getDate() - 1);
      if (yesterday.toDateString() === date.toDateString()) {
        return 'Yesterday';
      }

      return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
    } catch {
      return '';
    }
  };

  const filteredConversations = useMemo(() => {
    if (!search.trim()) return conversations;
    const q = search.toLowerCase();
    return conversations.filter((conv) => {
      const otherUser = conv.participants.find((p) => p._id !== userId) || conv.participants[0];
      return (
        conv.planTitle?.toLowerCase().includes(q) ||
        otherUser?.name?.toLowerCase().includes(q) ||
        conv.lastMessage?.toLowerCase().includes(q)
      );
    });
  }, [conversations, search, userId]);

  return (
    <div className={cn(
      "w-full md:w-80 border-r border-[#101010]/20 bg-[#E6D5BD] h-full min-h-0 flex flex-col shrink-0",
      activeConversation ? "hidden md:flex" : "flex"
    )}>
      <div className="p-4 border-b border-[#101010]/15">
        <div className="flex items-center justify-between">
          <h2 className="text-xl font-extrabold text-[#101010] tracking-tight">Messages</h2>
          <span className="text-xs font-bold text-[#E6D5BD] bg-[#101010] px-2 py-0.5 rounded-full">
            {conversations.length}
          </span>
        </div>
        <div className="relative mt-3">
          <Search className="w-4 h-4 text-[#101010]/60 absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search conversations..."
            className="w-full bg-[#dcc7aa] border border-[#101010]/20 rounded-xl pl-9 pr-4 py-2 text-sm text-[#101010] placeholder:text-[#101010]/50 focus:outline-none focus:ring-1 focus:ring-[#D5360C] focus:border-[#D5360C] transition-all"
          />
        </div>
      </div>
      
      <div className="flex-1 overflow-y-auto overflow-x-hidden overscroll-contain p-2 space-y-1">
        {filteredConversations.map((conv) => {
          const convId = String(conv._id || (conv as any).id);
          const isActive = String(activeConversation) === convId;
          const otherUser = conv.participants.find(p => String(p._id || (p as any).id) !== String(userId)) || conv.participants[0];
          const otherParticipantNames = conv.participants
            .filter(p => String(p._id || (p as any).id) !== String(userId))
            .map(p => p.name)
            .filter(Boolean)
            .join(', ');
          const otherUserId = otherUser ? String(otherUser._id || (otherUser as any).id) : '';
          const isOnline = otherUserId ? onlineUsers.has(otherUserId) : false;
          const isTyping = typingUsers[convId];
          const unreadCount = !isActive ? (conv.unreadCount?.[userId] || (conv.unreadCount as any)?.[String(userId)] || 0) : 0;

          return (
            <button
              key={convId}
              onClick={() => setActiveConversation(convId)}
              className={cn(
                "w-full flex items-center gap-3 p-3 rounded-xl transition-all duration-150 text-left relative group",
                isActive
                  ? "bg-[#D5360C] text-[#E6D5BD] shadow-md"
                  : "hover:bg-[#101010]/10 border border-transparent text-[#101010]"
              )}
            >
              <div className="relative flex-shrink-0">
                <div className={cn(
                  "w-11 h-11 rounded-full flex items-center justify-center font-bold text-base shadow-sm",
                  isActive ? "bg-[#101010] text-[#E6D5BD]" : "bg-[#D5360C] text-[#E6D5BD]"
                )}>
                  {(conv.planTitle || otherUser?.name || '?').charAt(0).toUpperCase()}
                </div>
                {isOnline && (
                  <div className="absolute bottom-0 right-0 w-3 h-3 bg-[#101010] border-2 border-[#E6D5BD] rounded-full" />
                )}
              </div>

              <div className="flex-1 min-w-0">
                <div className="flex justify-between items-baseline mb-1">
                  <h3 className={cn(
                    "text-sm font-bold truncate",
                    isActive ? "text-[#E6D5BD]" : "text-[#101010]"
                  )}>
                    {conv.planTitle
                      ? `${conv.planTitle}${otherParticipantNames ? ` · ${otherParticipantNames}` : ''}`
                      : (otherUser?.name || 'User')}
                  </h3>
                  {conv.lastMessageAt && (
                    <span className={cn("text-[11px] flex-shrink-0 ml-1", isActive ? "text-[#E6D5BD]/80" : "text-[#101010]/60")}>
                      {formatMessageTime(conv.lastMessageAt)}
                    </span>
                  )}
                </div>
                <div className="flex justify-between items-center gap-2">
                  <p className={cn(
                    "text-xs truncate max-w-[200px]",
                    isActive ? "text-[#E6D5BD]/85" : unreadCount > 0 ? "text-[#101010] font-semibold" : "text-[#101010]/65"
                  )}>
                    {conv.planTitle ? (
                      <span>{conv.planCategory ? `${conv.planCategory} · ` : ''}{conv.lastMessage || 'Plan chat'}</span>
                    ) : isTyping ? (
                      <span className="font-medium italic animate-pulse">Typing...</span>
                    ) : conv.lastMessage?.startsWith('data:image/') || conv.lastMessage?.includes('|||CAPTION|||') ? (
                      'Message'
                    ) : (
                      conv.lastMessage || 'No messages yet'
                    )}
                  </p>
                  {unreadCount > 0 && (
                    <span className="bg-[#101010] text-[#E6D5BD] text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0">
                      {unreadCount}
                    </span>
                  )}
                </div>
              </div>
            </button>
          );
        })}

        {filteredConversations.length === 0 && (
          <div className="text-center text-zinc-400 mt-12 text-sm px-4">
            {search ? 'No conversations match your search.' : 'No conversations yet.'}
          </div>
        )}
      </div>
    </div>
  );
}

import { create } from 'zustand';
import { useAuthStore } from './useAuthStore';
import { soundManager } from '@/lib/sound';
import api from '@/lib/api';

export interface Message {
  _id: string;
  id?: string | number;
  tempId?: string;
  conversationId: string;
  sender: { _id?: string; id?: string | number; name: string; email?: string };
  content: string;
  messageType: 'text' | 'image';
  status: 'sending' | 'sent' | 'delivered' | 'read' | 'error';
  createdAt: string;
  reply_to_id?: string | number | null;
  replyToId?: string | number | null;
  reply_to?: Message | null;
  replyTo?: Message | null;
}

export interface Conversation {
  _id: string;
  id?: string | number;
  participants: { _id: string; id?: string | number; name: string }[];
  conversationType: 'direct' | 'group';
  lastMessage?: string;
  lastMessageAt?: string;
  unreadCount: Record<string, number>;
  planId?: number;
  planTitle?: string;
  planCategory?: string;
  planVenue?: string;
  planScheduledAt?: string;
  planStatus?: string;
}

interface ChatState {
  conversations: Conversation[];
  messages: Message[];
  activeConversation: string | null;
  loadingMessages: boolean;
  onlineUsers: Set<string>;
  typingUsers: Record<string, boolean>;
  soundEnabled: boolean;
  replyingTo: Message | null;
  highlightedMessageId: string | null;

  // Actions
  setConversations: (conversations: Conversation[]) => void;
  setActiveConversation: (id: string | null) => void;
  setLoadingMessages: (loading: boolean) => void;
  setMessages: (messages: Message[]) => void;
  addMessage: (message: Message) => void;
  setReplyingTo: (message: Message | null) => void;
  setHighlightedMessageId: (id: string | null) => void;
  sendMessage: (conversationId: string, content: string, replyTo?: Message | null) => Promise<void>;
  resendMessage: (tempId: string) => Promise<void>;
  markAsRead: (conversationId: string) => Promise<void>;
  toggleSound: () => boolean;
}

export const useChatStore = create<ChatState>((set, get) => ({
  conversations: [],
  messages: [],
  activeConversation: null,
  loadingMessages: false,
  onlineUsers: new Set(),
  typingUsers: {},
  soundEnabled: soundManager.isEnabled(),
  replyingTo: null,
  highlightedMessageId: null,

  setReplyingTo: (message) => set({ replyingTo: message }),
  setHighlightedMessageId: (id) => set({ highlightedMessageId: id }),

  setConversations: (conversations) => {
    const { activeConversation } = get();
    const currentUser = useAuthStore.getState().user;
    const currentUserId = currentUser?._id || String((currentUser as any)?.id || '');

    const sanitized = conversations
      .filter((c: any) => !c.conversationType || c.conversationType === 'direct' || c.conversationType === 'group')
      .map((c: any) => {
        const convId = String(c._id || c.id);
        if (activeConversation && convId === String(activeConversation)) {
          const unread = { ...(c.unreadCount || {}) };
          if (currentUserId) unread[currentUserId] = 0;
          return { ...c, unreadCount: unread };
        }
        return c;
      });

    set({ conversations: sanitized });
  },

  setActiveConversation: (id) => {
    const { activeConversation } = get();
    const currentUser = useAuthStore.getState().user;
    const currentUserId = currentUser?._id || String((currentUser as any)?.id || '');

    if (activeConversation === id) {
      return;
    }

    // Notify Service Worker to suppress OS notifications for this conversation
    if (typeof navigator !== 'undefined' && 'serviceWorker' in navigator && navigator.serviceWorker.controller) {
      navigator.serviceWorker.controller.postMessage({
        type: 'SET_ACTIVE_CONVERSATION',
        conversationId: id,
      });
    }

    const prevConv = id
      ? get().conversations.find((c) => String(c._id || (c as any).id) === String(id))
      : undefined;
    const hasUnread =
      Boolean(prevConv && currentUserId && (prevConv.unreadCount?.[currentUserId] || 0) > 0);

    set((state) => ({
      activeConversation: id,
      messages: [],
      replyingTo: null,
      loadingMessages: id !== null,
      conversations: id
        ? state.conversations.map((c) => {
            if (String(c._id || (c as any).id) === String(id)) {
              const updatedUnread = { ...(c.unreadCount || {}) };
              if (currentUserId) updatedUnread[currentUserId] = 0;
              return { ...c, unreadCount: updatedUnread };
            }
            return c;
          })
        : state.conversations,
    }));

    if (id && hasUnread) {
      get().markAsRead(id);
    }
  },

  setLoadingMessages: (loading) => set({ loadingMessages: loading }),

  setMessages: (rawMessages) => {
    const currentUserId = useAuthStore.getState().user?._id;
    const reversed = [...rawMessages].reverse().map((m: any) => ({
      ...m,
      _id: String(m._id || m.id),
      status: m.status || 'sent',
    }));

    set((state) => {
      const pendingOptimistic = state.messages.filter((m) => {
        if (m.status !== 'sending') return false;
        return !reversed.some(
          (rm: any) => (m.tempId && rm.tempId === m.tempId) || rm._id === m._id
        );
      });

      const prevMessageIds = new Set(state.messages.map((m) => m._id));
      const hasNewMessageFromOther = reversed.some(
        (m: any) =>
          !prevMessageIds.has(m._id) &&
          m.sender?._id !== currentUserId &&
          String(m.sender?.id) !== String(currentUserId)
      );

      if (hasNewMessageFromOther && state.messages.length > 0) {
        soundManager.playNotificationSound();
      }

      return {
        messages: [...reversed, ...pendingOptimistic],
        loadingMessages: false,
      };
    });
  },

  addMessage: (message) => set((state) => ({ messages: [...state.messages, message] })),

  sendMessage: async (conversationId: string, content: string, replyToParam?: Message | null) => {
    const trimmed = content.trim();
    if (!trimmed) return;

    const targetReply = replyToParam !== undefined ? replyToParam : get().replyingTo;
    set({ replyingTo: null });

    const currentUser = useAuthStore.getState().user;
    const currentUserId = currentUser?._id || '';
    const currentUserName = currentUser?.name || 'Me';
    const tempId = `temp_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
    const nowIso = new Date().toISOString();
    const targetReplyId = targetReply ? String(targetReply._id || (targetReply as any).id) : null;

    const optimisticMessage: Message = {
      _id: tempId,
      tempId,
      conversationId,
      sender: { _id: currentUserId, name: currentUserName },
      content: trimmed,
      messageType: 'text',
      status: 'sending',
      createdAt: nowIso,
      replyTo: targetReply,
      reply_to: targetReply,
      replyToId: targetReplyId,
      reply_to_id: targetReplyId,
    };

    // Optimistic append
    set((state) => ({
      messages: [...state.messages, optimisticMessage],
      conversations: state.conversations
        .map((c) =>
          String(c._id || (c as any).id) === String(conversationId)
            ? { ...c, lastMessage: trimmed, lastMessageAt: nowIso }
            : c
        )
        .sort((a, b) => new Date(b.lastMessageAt || 0).getTime() - new Date(a.lastMessageAt || 0).getTime()),
    }));

    soundManager.playSentSound();

    try {
      const res = await api.post(`/chat/conversations/${conversationId}/messages`, {
        content: trimmed,
        messageType: 'text',
        reply_to_id: targetReplyId,
      });
      const savedMessage = res.data;
      set((state) => ({
        messages: state.messages.map((m) =>
          m._id === tempId || m.tempId === tempId
            ? {
                ...savedMessage,
                _id: String(savedMessage._id || savedMessage.id),
                status: 'sent',
                replyTo: savedMessage.replyTo || savedMessage.reply_to || targetReply,
                reply_to: savedMessage.replyTo || savedMessage.reply_to || targetReply,
              }
            : m
        ),
      }));
    } catch (err) {
      console.error('Failed to send message via API', err);
      set((state) => ({
        messages: state.messages.map((m) =>
          m._id === tempId || m.tempId === tempId ? { ...m, status: 'error' } : m
        ),
      }));
    }
  },

  resendMessage: async (tempId: string) => {
    const msg = get().messages.find((m) => m._id === tempId || m.tempId === tempId);
    if (!msg) return;

    set((state) => ({
      messages: state.messages.map((m) =>
        m._id === tempId || m.tempId === tempId ? { ...m, status: 'sending' } : m
      ),
    }));

    try {
      const res = await api.post(`/chat/conversations/${msg.conversationId}/messages`, {
        content: msg.content,
        messageType: 'text',
        reply_to_id: msg.replyToId || msg.reply_to_id,
      });
      const savedMessage = res.data;
      set((state) => ({
        messages: state.messages.map((m) =>
          m._id === tempId || m.tempId === tempId
            ? {
                ...savedMessage,
                status: 'sent',
                _id: String(savedMessage._id || savedMessage.id),
                replyTo: savedMessage.replyTo || savedMessage.reply_to || m.replyTo,
                reply_to: savedMessage.replyTo || savedMessage.reply_to || m.reply_to,
              }
            : m
        ),
      }));
    } catch (err) {
      console.error('Failed to resend message via API', err);
      set((state) => ({
        messages: state.messages.map((m) =>
          m._id === tempId || m.tempId === tempId ? { ...m, status: 'error' } : m
        ),
      }));
    }
  },

  markAsRead: async (conversationId: string) => {
    if (!conversationId) return;
    const currentUser = useAuthStore.getState().user;
    const currentUserId = currentUser?._id || String((currentUser as any)?.id || '');

    set((state) => ({
      conversations: state.conversations.map((c) => {
        if (String(c._id || (c as any).id) === String(conversationId)) {
          const updatedUnread = { ...(c.unreadCount || {}) };
          if (currentUserId) updatedUnread[currentUserId] = 0;
          return { ...c, unreadCount: updatedUnread };
        }
        return c;
      }),
    }));

    try {
      await api.patch(`/chat/conversations/${conversationId}/read`);
    } catch {
      // ignore transient error
    }
  },

  toggleSound: () => {
    const nextState = soundManager.toggle();
    set({ soundEnabled: nextState });
    return nextState;
  },
}));

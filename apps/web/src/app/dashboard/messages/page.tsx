'use client';

import React, { useEffect, useState, useRef, Suspense } from 'react';
import { useSearchParams } from 'next/navigation';
import { ConversationList } from '@/components/chat/ConversationList';
import { ChatWindow } from '@/components/chat/ChatWindow';
import { useChatStore } from '@/store/useChatStore';
import { useAuthStore } from '@/store/useAuthStore';
import api from '@/lib/api';

function MessagesContent() {
  const { user, token } = useAuthStore();
  const searchParams = useSearchParams();
  const recipientId = searchParams.get('recipientId') || searchParams.get('userId');

  const {
    setConversations,
    conversations,
    activeConversation,
    setActiveConversation,
    setMessages,
  } = useChatStore();
  const [loading, setLoading] = useState(true);
  const initialSelectHandledRef = useRef(false);

  // Fetch conversations and poll only when tab is visible
  useEffect(() => {
    if (!token || !user) return;

    let isSubscribed = true;

    const fetchConversations = async (isInitial = false) => {
      if (!isInitial && typeof document !== 'undefined' && document.hidden) {
        return;
      }
      try {
        const res = await api.get('/chat/conversations');
        if (!isSubscribed) return;
        const convList = res.data || [];
        setConversations(convList);

        // Only perform auto-selection ONCE on initial load
        if (isInitial && !initialSelectHandledRef.current) {
          initialSelectHandledRef.current = true;
          const currentActive = useChatStore.getState().activeConversation;

          if (recipientId) {
            const existing = convList.find((c: any) =>
              c.participants?.some(
                (p: any) => String(p._id) === String(recipientId) || String(p.id) === String(recipientId)
              )
            );

            if (existing) {
              setActiveConversation(existing._id || String(existing.id));
            } else {
              try {
                const created = await api.post('/chat/conversations', { receiverId: recipientId });
                if (created.data && isSubscribed) {
                  setConversations([created.data, ...convList]);
                  setActiveConversation(created.data._id || String(created.data.id));
                }
              } catch (e) {
                console.error('Could not create direct conversation with recipient', e);
              }
            }
          } else if (
            !currentActive &&
            convList.length > 0 &&
            typeof window !== 'undefined' &&
            window.innerWidth >= 768
          ) {
            setActiveConversation(convList[0]._id || String(convList[0].id));
          }
        }
      } catch (error) {
        console.error('Failed to fetch conversations', error);
      } finally {
        if (isSubscribed) setLoading(false);
      }
    };

    fetchConversations(true);

    // Poll conversation list every 15s when visible
    const convInterval = setInterval(() => fetchConversations(false), 15000);
    const handleVisibility = () => {
      if (!document.hidden && isSubscribed) fetchConversations(false);
    };
    window.addEventListener('visibilitychange', handleVisibility);

    return () => {
      isSubscribed = false;
      clearInterval(convInterval);
      window.removeEventListener('visibilitychange', handleVisibility);
    };
  }, [token, user, recipientId, setConversations, setActiveConversation]);

  // Fetch messages for active conversation & poll only while tab is visible
  useEffect(() => {
    if (!activeConversation || !token) return;

    let isSubscribed = true;
    let timer: NodeJS.Timeout | undefined;

    const fetchMessages = async () => {
      if (typeof document !== 'undefined' && document.hidden) return;
      try {
        const res = await api.get(`/chat/conversations/${activeConversation}/messages`);
        if (isSubscribed && res.data) {
          setMessages(res.data);
        }
      } catch (error) {
        console.error('Failed to fetch messages', error);
      }
    };

    fetchMessages();

    const scheduleNext = () => {
      timer = setTimeout(async () => {
        if (!isSubscribed) return;
        await fetchMessages();
        scheduleNext();
      }, 3000);
    };
    scheduleNext();

    const handleVisibilityChange = () => {
      if (!document.hidden && isSubscribed) {
        fetchMessages();
      }
    };

    window.addEventListener('visibilitychange', handleVisibilityChange);
    window.addEventListener('focus', handleVisibilityChange);

    return () => {
      isSubscribed = false;
      if (timer) clearTimeout(timer);
      window.removeEventListener('visibilitychange', handleVisibilityChange);
      window.removeEventListener('focus', handleVisibilityChange);
    };
  }, [activeConversation, token, setMessages]);

  if (!user) return null;

  return (
    <div className="h-full w-full bg-[#E6D5BD] overflow-hidden">
      <div className="flex h-full w-full min-h-0 bg-[#E6D5BD]">
        {loading ? (
          <div className="w-full flex items-center justify-center">
            <div className="w-10 h-10 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
          </div>
        ) : (
          <>
            <ConversationList conversations={conversations} userId={user._id} />
            <ChatWindow userId={user._id} />
          </>
        )}
      </div>
    </div>
  );
}

export default function MessagesPage() {
  return (
    <Suspense
      fallback={
        <div className="w-full h-full flex items-center justify-center bg-[#E6D5BD]">
          <div className="w-10 h-10 border-4 border-[#101010]/20 border-t-[#D5360C] rounded-full animate-spin"></div>
        </div>
      }
    >
      <MessagesContent />
    </Suspense>
  );
}

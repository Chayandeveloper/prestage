import React, { useState, useEffect, useRef } from 'react';
import { useChatStore } from '@/store/useChatStore';
import { Send, Smile, Heart, CornerUpLeft, X } from 'lucide-react';

interface Props {
  conversationId: string;
}

export function ChatInput({ conversationId }: Props) {
  const [content, setContent] = useState('');

  const textareaRef = useRef<HTMLTextAreaElement>(null);

  const { sendMessage, replyingTo, setReplyingTo } = useChatStore();

  // Focus textarea when replyingTo changes
  useEffect(() => {
    if (replyingTo && textareaRef.current) {
      textareaRef.current.focus();
    }
  }, [replyingTo]);

  // Auto-resize textarea smoothly (compact style)
  useEffect(() => {
    const textarea = textareaRef.current;
    if (textarea) {
      textarea.style.height = 'auto';
      const newHeight = Math.min(textarea.scrollHeight, 100);
      textarea.style.height = `${Math.max(newHeight, 22)}px`;
    }
  }, [content]);

  const handleContentChange = (e: React.ChangeEvent<HTMLTextAreaElement>) => {
    setContent(e.target.value);
  };

  const handleSend = (e?: React.FormEvent) => {
    if (e) e.preventDefault();
    const trimmed = content.trim();
    if (!trimmed) return;

    sendMessage(conversationId, trimmed, replyingTo);
    setContent('');

    if (textareaRef.current) {
      textareaRef.current.style.height = '22px';
      textareaRef.current.focus();
    }
  };

  const handleSendHeart = () => {
    sendMessage(conversationId, '❤️', replyingTo);
  };

  const hasText = content.trim().length > 0;
  const replyPreviewText =
    replyingTo?.messageType === 'image' || replyingTo?.content?.startsWith('data:image/')
      ? 'Image disabled'
      : replyingTo?.content || '';

  return (
    <div className="w-full bg-zinc-950/95 backdrop-blur-xl border-t border-white/5 shrink-0 z-20 px-4 sm:px-6 lg:px-8 py-2.5 sm:py-3 pl-[max(1rem,env(safe-area-inset-left))] pr-[max(1rem,env(safe-area-inset-right))] pb-[max(0.625rem,env(safe-area-inset-bottom))]">
      <div className="max-w-4xl mx-auto w-full">
        {/* Replying-To Floating Bar */}
        {replyingTo && (
          <div className="flex items-center justify-between px-3.5 py-2 mb-2 bg-zinc-900/90 border border-indigo-500/30 rounded-2xl backdrop-blur-md shadow-lg animate-in slide-in-from-bottom-2 fade-in duration-200">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-7 h-7 rounded-full bg-indigo-500/20 text-indigo-400 flex items-center justify-center shrink-0">
                <CornerUpLeft className="w-3.5 h-3.5" />
              </div>
              <div className="min-w-0 text-xs">
                <div className="flex items-center gap-1.5 text-zinc-400">
                  <span>Replying to</span>
                  <span className="font-semibold text-white truncate max-w-[140px] sm:max-w-[200px]">
                    {replyingTo.sender?.name || 'User'}
                  </span>
                </div>
                <p className="text-zinc-300 truncate max-w-[240px] sm:max-w-md text-[11px] mt-0.5">
                  {replyPreviewText}
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => setReplyingTo(null)}
              className="text-zinc-400 hover:text-white p-1 rounded-full hover:bg-white/10 transition-colors ml-2 shrink-0 cursor-pointer"
              title="Cancel reply (Esc)"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        )}

        <form onSubmit={handleSend} className="flex items-center gap-2 sm:gap-3 w-full min-w-0">
          {/* Center Capsule Pill (Text Only) */}
          <div className="flex-1 min-w-0 bg-zinc-900/90 hover:bg-zinc-900 border border-zinc-800/80 focus-within:border-zinc-700 rounded-full px-3 sm:px-3.5 py-1.5 flex items-center gap-1.5 sm:gap-2 transition-all min-h-[40px]">
            <textarea
              ref={textareaRef}
              value={content}
              onChange={handleContentChange}
              onKeyDown={(e) => {
                if (e.key === 'Escape') {
                  if (replyingTo) {
                    e.preventDefault();
                    setReplyingTo(null);
                  }
                } else if (e.key === 'Enter' && !e.shiftKey) {
                  e.preventDefault();
                  handleSend();
                }
              }}
              placeholder={replyingTo ? `Reply to ${replyingTo.sender?.name || 'User'}...` : "Message... (text only)"}
              rows={1}
              maxLength={2000}
              className="flex-1 min-w-0 bg-transparent border-0 text-sm text-white placeholder:text-zinc-500 focus:outline-none resize-none leading-relaxed py-1 px-1 min-h-[22px] max-h-[100px]"
            />

            {/* Emoji Button (inside pill) */}
            <button
              type="button"
              className="text-zinc-400 hover:text-white p-1.5 rounded-full transition-colors shrink-0 active:scale-90 cursor-pointer"
              title="Emoji"
              onClick={() => setContent((prev) => prev + ' 😊')}
            >
              <Smile className="w-4 h-4" />
            </button>
          </div>

          {/* Right Action: Send Button when typing, Heart when empty */}
          {hasText ? (
            <button
              type="submit"
              title="Send message"
              className="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-400 hover:to-purple-500 text-white flex items-center justify-center shrink-0 shadow-md active:scale-95 transition-all cursor-pointer animate-in zoom-in-75 duration-150"
            >
              <Send className="w-4 h-4 sm:w-4.5 sm:h-4.5" />
            </button>
          ) : (
            <button
              type="button"
              onClick={handleSendHeart}
              title="Send a like"
              className="w-9 h-9 sm:w-10 sm:h-10 rounded-full text-zinc-400 hover:text-pink-500 hover:bg-pink-500/10 flex items-center justify-center shrink-0 active:scale-90 transition-all cursor-pointer"
            >
              <Heart className="w-5 h-5 fill-pink-500/30 text-pink-500 transition-transform active:scale-125" />
            </button>
          )}
        </form>
      </div>
    </div>
  );
}


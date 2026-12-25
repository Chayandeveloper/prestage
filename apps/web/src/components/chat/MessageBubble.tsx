import React from 'react';
import { cn } from '@/lib/utils';
import { Message, useChatStore } from '@/store/useChatStore';
import { useAuthStore } from '@/store/useAuthStore';
import { Check, CheckCheck, Clock, AlertCircle, RotateCcw, CornerUpLeft } from 'lucide-react';

interface Props {
  message: Message;
  isOwnMessage: boolean;
  showAvatar?: boolean;
  isLastInGroup?: boolean;
  onScrollToReply?: (replyId: string) => void;
}

export function MessageBubble({
  message,
  isOwnMessage,
  showAvatar = false,
  isLastInGroup = true,
  onScrollToReply,
}: Props) {
  const { resendMessage, setReplyingTo, highlightedMessageId, messages } = useChatStore();
  const currentUserId = useAuthStore((state) => state.user?._id);

  // Format time gracefully
  const time = React.useMemo(() => {
    try {
      const date = new Date(message.createdAt);
      if (isNaN(date.getTime())) return '';
      return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch {
      return '';
    }
  }, [message.createdAt]);

  const isError = message.status === 'error';
  const isSending = message.status === 'sending';
  const msgId = String(message._id || (message as any).id || message.tempId || '');
  const isHighlighted = highlightedMessageId === msgId;

  // Resolve replied-to message object
  const repliedMsg: Message | null = React.useMemo(() => {
    if (message.replyTo) return message.replyTo;
    if (message.reply_to) return message.reply_to;
    const repId = message.replyToId || message.reply_to_id;
    if (repId) {
      const found = messages.find((m) => String(m._id || (m as any).id) === String(repId));
      if (found) return found;
    }
    return null;
  }, [message.replyTo, message.reply_to, message.replyToId, message.reply_to_id, messages]);

  const isLegacyImageMessage =
    message.messageType === 'image' ||
    message.content.startsWith('data:image/') ||
    message.content.includes('|||CAPTION|||');

  const displayContent = isLegacyImageMessage
    ? 'Image sharing is disabled in chat.'
    : message.content;

  // Quoted reply banner component
  const renderQuotedReply = () => {
    if (!repliedMsg) return null;
    const isReplyingToMe =
      repliedMsg.sender?._id === currentUserId ||
      String(repliedMsg.sender?.id) === String(currentUserId);
    const replyAuthor = isReplyingToMe ? 'You' : (repliedMsg.sender?.name || 'User');
    const isReplyPhoto =
      repliedMsg.messageType === 'image' ||
      repliedMsg.content?.startsWith('data:image/') ||
      repliedMsg.content?.includes('|||CAPTION|||');
    const replySnippet = isReplyPhoto ? 'Image disabled' : repliedMsg.content;
    const targetId = String(repliedMsg._id || (repliedMsg as any).id || '');

    return (
      <div
        onClick={(e) => {
          e.stopPropagation();
          if (targetId && onScrollToReply) {
            onScrollToReply(targetId);
          }
        }}
        title="Jump to quoted message"
        className={cn(
          "mb-1.5 px-3 py-1.5 rounded-xl border-l-[3px] cursor-pointer transition-all select-none text-left",
          isOwnMessage
            ? "bg-black/25 hover:bg-black/40 border-white/70 text-indigo-100"
            : "bg-white/5 hover:bg-white/10 border-indigo-400 text-zinc-300"
        )}
      >
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-1.5 text-[11px] font-semibold text-white/95">
            <CornerUpLeft className="w-3 h-3 text-indigo-300 shrink-0" />
            <span className="truncate">{replyAuthor}</span>
          </div>
          <p className="text-[11px] opacity-80 truncate mt-0.5 max-w-[200px] sm:max-w-xs">
            {replySnippet}
          </p>
        </div>
      </div>
    );
  };

  return (
    <div
      id={msgId ? `msg-${msgId}` : undefined}
      className={cn(
        "flex w-full group/msg relative transition-all duration-300 fill-mode-both animate-in fade-in-50 slide-in-from-bottom-1.5",
        isLastInGroup ? "mb-3" : "mb-1",
        isOwnMessage ? "justify-end" : "justify-start"
      )}
    >
      {!isOwnMessage && showAvatar && (
        <div className="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white font-semibold text-xs mr-2.5 flex-shrink-0 self-end shadow-md">
          {message.sender?.name?.charAt(0)?.toUpperCase() || '?'}
        </div>
      )}
      {!isOwnMessage && !showAvatar && <div className="w-8 mr-2.5 flex-shrink-0" />}

      {/* Hover Reply Action (own message) */}
      {isOwnMessage && (
        <button
          type="button"
          onClick={() => setReplyingTo(message)}
          title="Reply"
          className="self-center mr-2 w-7 h-7 rounded-full bg-zinc-800/80 hover:bg-zinc-700 text-zinc-400 hover:text-white flex items-center justify-center opacity-0 group-hover/msg:opacity-100 transition-opacity backdrop-blur-md border border-white/10 shadow-sm shrink-0 cursor-pointer active:scale-90"
        >
          <CornerUpLeft className="w-3.5 h-3.5" />
        </button>
      )}

      <div className={cn(
        "flex items-end gap-2 max-w-[85%] sm:max-w-[72%] transition-all duration-300",
        isHighlighted && "ring-2 ring-indigo-400/90 rounded-2xl shadow-[0_0_20px_rgba(99,102,241,0.5)] scale-[1.02]"
      )}>
        {isOwnMessage && isError && (
          <button
            onClick={() => resendMessage(message._id)}
            title="Failed to send. Click to retry."
            className="flex items-center gap-1 text-[11px] text-red-400 hover:text-red-300 bg-red-500/10 hover:bg-red-500/20 px-2 py-1 rounded-full transition-colors self-center"
          >
            <RotateCcw className="w-3 h-3 animate-spin-reverse" />
            <span>Retry</span>
          </button>
        )}

        {/* Text Message Bubble */}
        <div className={cn(
          "rounded-2xl px-4 py-2.5 relative group shadow-sm transition-all duration-150",
          isOwnMessage
            ? "bg-[#101010] text-[#E6D5BD] rounded-br-sm"
            : "bg-[#E6D5BD] text-[#101010] rounded-bl-sm border border-[#101010]/20",
          isError && "border-2 border-[#101010]",
          isSending && "opacity-85"
        )}>
          {renderQuotedReply()}

          <p className={cn(
            "text-sm leading-relaxed whitespace-pre-wrap break-words select-text",
            isLegacyImageMessage && "italic opacity-60 text-xs"
          )}>
            {displayContent}
          </p>

          <div className={cn(
            "flex items-center gap-1.5 mt-1 text-[10px] select-none",
            isOwnMessage ? "justify-end text-[#E6D5BD]/70" : "justify-start text-[#101010]/60"
          )}>
            {time && <span>{time}</span>}

            {isOwnMessage && (
              <span className="flex items-center ml-0.5">
                {isSending && (
                  <Clock className="w-3 h-3 text-indigo-300 animate-pulse" />
                )}
                {message.status === 'sent' && (
                  <Check className="w-3.5 h-3.5 text-indigo-200" />
                )}
                {message.status === 'delivered' && (
                  <CheckCheck className="w-3.5 h-3.5 text-indigo-200" />
                )}
                {message.status === 'read' && (
                  <CheckCheck className="w-3.5 h-3.5 text-cyan-300 drop-shadow-[0_0_4px_rgba(103,232,249,0.7)]" />
                )}
                {isError && (
                  <AlertCircle className="w-3.5 h-3.5 text-red-400" />
                )}
              </span>
            )}
          </div>
        </div>
      </div>

      {/* Hover Reply Action (recipient message) */}
      {!isOwnMessage && (
        <button
          type="button"
          onClick={() => setReplyingTo(message)}
          title="Reply"
          className="self-center ml-2 w-7 h-7 rounded-full bg-zinc-800/80 hover:bg-zinc-700 text-zinc-400 hover:text-white flex items-center justify-center opacity-0 group-hover/msg:opacity-100 transition-opacity backdrop-blur-md border border-white/10 shadow-sm shrink-0 cursor-pointer active:scale-90"
        >
          <CornerUpLeft className="w-3.5 h-3.5" />
        </button>
      )}
    </div>
  );
}


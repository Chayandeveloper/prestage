'use client';

import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { 
  Flame, Loader2, MessageCircle, MapPin, UserPlus, Calendar, 
  X, Heart, HeartCrack, Sparkles, BadgeCheck, 
  MessageSquare, Clock, Coffee, Utensils, Mic2, 
  BookOpen, Dumbbell, Palette, Camera, Laptop, 
  Gamepad2, Plane, Smile, ArrowRight, Music, Ticket, Star,
  ChevronLeft, ChevronRight, UserCircle
} from 'lucide-react';
import Link from 'next/link';
import api from '@/lib/api';
import { useAuthStore } from '@/store/useAuthStore';
import { useRouter } from 'next/navigation';
import confetti from 'canvas-confetti';

const getCosmetics = (id: string) => {
  let hash = 0;
  for (let i = 0; i < id.length; i++) {
    hash = ((hash << 5) - hash) + id.charCodeAt(i);
    hash |= 0; 
  }
  
  const absHash = Math.abs(hash);
  
  const reasons = [
    "Both enjoy live music",
    "Both attended similar events",
    "Looking for networking partners",
    "Active this evening",
    "Shared interest in exploring cafes",
    "Both recently attended a live show",
    "High community engagement",
    "Similar activity patterns on weekends"
  ];
  
  const activities = [
    { label: "Active 5m ago", color: "text-emerald-400 bg-emerald-500/10 border-emerald-500/25" },
    { label: "Going out tonight", color: "text-indigo-400 bg-indigo-500/10 border-indigo-500/25" },
    { label: "Attending live show", color: "text-amber-400 bg-amber-500/10 border-amber-500/25" },
    { label: "Exploring cafes", color: "text-pink-400 bg-pink-500/10 border-pink-500/25" }
  ];
  
  return {
    reason: reasons[absHash % reasons.length],
    activity: activities[absHash % activities.length]
  };
};

const getInterestIcon = (tag: string) => {
  const lower = (tag || '').toLowerCase();
  if (lower.includes('coffee') || lower.includes('cafe')) return Coffee;
  if (lower.includes('food') || lower.includes('dine') || lower.includes('cook') || lower.includes('eat')) return Utensils;
  if (lower.includes('music') || lower.includes('sing') || lower.includes('band') || lower.includes('concert')) return Mic2;
  if (lower.includes('book') || lower.includes('read')) return BookOpen;
  if (lower.includes('fitness') || lower.includes('gym') || lower.includes('workout') || lower.includes('sport')) return Dumbbell;
  if (lower.includes('art') || lower.includes('paint') || lower.includes('design')) return Palette;
  if (lower.includes('photo')) return Camera;
  if (lower.includes('tech') || lower.includes('code') || lower.includes('program')) return Laptop;
  if (lower.includes('game') || lower.includes('gaming')) return Gamepad2;
  if (lower.includes('travel') || lower.includes('trip')) return Plane;
  if (lower.includes('comedy') || lower.includes('laugh')) return Smile;
  return Sparkles;
};

const formatChatTime = (dateStr?: string) => {
  if (!dateStr) return '';
  try {
    const date = new Date(dateStr);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / (1000 * 60));
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    const diffHours = Math.floor(diffMins / 60);
    if (diffHours < 24) return `${diffHours}h ago`;
    const diffDays = Math.floor(diffHours / 24);
    if (diffDays < 7) return `${diffDays}d ago`;
    return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
  } catch {
    return '';
  }
};

export default function AudienceDashboard() {
  const [upcomingPlans, setUpcomingPlans] = useState<any[]>([]);
  const [conversations, setConversations] = useState<any[]>([]);
  const [tonightEvents, setTonightEvents] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  const { user } = useAuthStore();
  const router = useRouter();

  const fetchDashboardData = async () => {
    try {
      const [profileRes, plansRes, convRes, eventsRes] = await Promise.allSettled([
        api.get('/profile/customer/dashboard'),
        api.get('/plans', { params: { date_filter: 'upcoming', per_page: 6 } }),
        api.get('/chat/conversations'),
        api.get('/events?status=upcoming')
      ]);

      if (plansRes.status === 'fulfilled') {
        setUpcomingPlans(plansRes.value.data?.data || []);
      }
      if (convRes.status === 'fulfilled') setConversations(convRes.value.data || []);
      if (eventsRes.status === 'fulfilled' && Array.isArray(eventsRes.value.data)) {
        setTonightEvents(eventsRes.value.data);
      } else if (profileRes.status === 'fulfilled' && profileRes.value.data?.trendingEvents) {
        setTonightEvents(profileRes.value.data.trendingEvents);
      }
    } catch (err) {
      console.error('Failed to fetch dashboard data', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchDashboardData();
  }, []);

  if (loading) {
    return (
      <div className="flex justify-center items-center h-80">
        <Loader2 className="w-10 h-10 animate-spin text-emerald-500" />
      </div>
    );
  }

  return (
    <div className="space-y-8 pb-20 w-full">
      {/* Sleek Minimalist Top Title & Quick Counter Pills */}
      <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-zinc-800/80 w-full">
        <div className="flex items-center gap-2.5">
          <div className="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_10px_#10b981]" />
          <h1 className="text-xl sm:text-2xl font-black text-white tracking-[0.14em]">
            Audience Lounge
          </h1>
        </div>

        {/* Quick Shortcut Counters */}
        <div className="flex flex-wrap items-center gap-2">
          <Link href="/dashboard/messages">
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-bold hover:bg-emerald-500/20 transition cursor-pointer">
              <MessageCircle size={13} className="text-emerald-400" />
              <span>{conversations.length} Chats</span>
            </div>
          </Link>

          <Link href="/dashboard/audience/plans">
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D5360C]/10 border border-[#D5360C]/30 text-[#8c2308] text-xs font-bold hover:bg-[#D5360C]/20 transition cursor-pointer">
              <Calendar size={13} className="text-[#D5360C]" />
              <span>{upcomingPlans.length} Plans</span>
            </div>
          </Link>

          <Link href="/dashboard/audience/events">
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/10 border border-red-500/30 text-red-300 text-xs font-bold hover:bg-red-500/20 transition cursor-pointer">
              <Flame size={13} className="text-red-400" />
              <span>{tonightEvents.length} Tonight</span>
            </div>
          </Link>
        </div>
      </div>

      {/* ============================================================ */}
      {/* 1. UPCOMING PLANS SECTION ("Who's Going Out?")               */}
      {/* ============================================================ */}
      <section className="w-full space-y-3">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 w-full">
          <div className="flex items-center gap-2.5">
            <div className="w-8 h-8 rounded-xl bg-[#D5360C]/15 border border-[#D5360C]/30 flex items-center justify-center text-[#D5360C]">
              <Calendar size={16} />
            </div>
            <div className="flex items-center gap-2">
              <h2 className="text-base sm:text-lg font-black text-[#101010] tracking-[0.14em]">Upcoming Plans</h2>
              <span className="text-[10px] font-bold bg-[#D5360C]/15 border border-[#D5360C]/30 text-[#8c2308] px-2.5 py-0.5 rounded-full">
                {upcomingPlans.length} Posted
              </span>
            </div>
          </div>

          <Link href="/dashboard/audience/plans">
            <Button variant="ghost" size="sm" className="text-[#D5360C] hover:bg-[#D5360C]/10 text-xs font-semibold gap-1 h-7 px-2.5 rounded-xl border border-[#D5360C]/25 cursor-pointer">
              <span>Who&apos;s Going Out?</span>
              <ArrowRight size={13} />
            </Button>
          </Link>
        </div>

        {upcomingPlans.length > 0 ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 w-full">
            {upcomingPlans.map((plan) => (
              <Link
                key={plan.id}
                href="/dashboard/audience/plans"
                className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-4 flex flex-col justify-between gap-3 hover:border-[#D5360C]/60 transition shadow-sm"
              >
                <div className="space-y-2">
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-[10px] font-bold uppercase tracking-wider text-[#D5360C]">
                      {plan.category}
                    </span>
                    <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                      plan.status === 'open'
                        ? 'bg-[#101010] text-[#E6D5BD]'
                        : 'bg-[#D5360C]/15 text-[#8c2308]'
                    }`}>
                      {plan.status}
                    </span>
                  </div>
                  <h3 className="text-sm font-extrabold text-[#101010] line-clamp-2 leading-snug">
                    {plan.title}
                  </h3>
                  <p className="text-xs text-[#101010]/70 line-clamp-2">
                    {plan.description}
                  </p>
                </div>

                <div className="space-y-1 pt-2 border-t border-[#101010]/10 text-[11px] text-[#101010]/80">
                  <div className="flex items-center gap-1.5 truncate">
                    <MapPin className="w-3.5 h-3.5 text-[#D5360C] shrink-0" />
                    <span className="truncate font-medium">{plan.venueName}, {plan.city}</span>
                  </div>
                  <div className="flex items-center justify-between gap-2">
                    <span className="truncate">
                      {plan.scheduledAt
                        ? new Date(plan.scheduledAt).toLocaleString('en-IN', {
                            day: 'numeric',
                            month: 'short',
                            hour: 'numeric',
                            minute: '2-digit',
                          })
                        : 'TBD'}
                    </span>
                    <span className="font-bold text-[#101010] shrink-0">
                      {plan.acceptedCount}/{plan.maxGuests} joined
                    </span>
                  </div>

                  {/* Host-only view: who joined & pending requests */}
                  {plan.isCreator && (
                    <div className="pt-2 mt-1 border-t border-[#101010]/10 space-y-1.5">
                      <div className="flex flex-wrap items-center gap-1">
                        <span className="text-[10px] font-bold uppercase text-[#101010]/60 mr-0.5">Joined:</span>
                        {plan.acceptedParticipants?.length > 0 ? (
                          plan.acceptedParticipants.map((ap: any) => (
                            <span
                              key={ap.requestId}
                              className="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-[#101010] text-[#E6D5BD] text-[10px] font-bold"
                            >
                              @{ap.user?.username}
                            </span>
                          ))
                        ) : (
                          <span className="text-[10px] text-[#101010]/55">None yet</span>
                        )}
                      </div>

                      <div className="flex flex-wrap items-center gap-1">
                        <span className="text-[10px] font-bold uppercase text-[#8c2308] mr-0.5">
                          Requests ({plan.pendingRequestsCount || 0}):
                        </span>
                        {plan.pendingRequests?.length > 0 ? (
                          plan.pendingRequests.map((pr: any) => (
                            <span
                              key={pr.id}
                              className="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-[#D5360C]/15 text-[#8c2308] text-[10px] font-bold"
                            >
                              @{pr.user?.username}
                              {pr.status === 'waitlisted' ? ' (WL)' : ''}
                            </span>
                          ))
                        ) : (
                          <span className="text-[10px] text-[#101010]/55">No pending requests</span>
                        )}
                      </div>
                    </div>
                  )}
                </div>
              </Link>
            ))}
          </div>
        ) : (
          <div className="flex flex-col sm:flex-row items-center justify-between gap-3 p-4 rounded-2xl bg-[#F4EAD9] border border-dashed border-[#101010]/25 w-full">
            <div className="flex items-center gap-3">
              <div className="w-9 h-9 rounded-xl bg-[#101010] text-[#E6D5BD] flex items-center justify-center shrink-0">
                <Calendar size={18} />
              </div>
              <div>
                <p className="text-xs font-bold text-[#101010]">No upcoming plans yet</p>
                <p className="text-[11px] text-[#101010]/70 mt-0.5">
                  Create a plan in Who&apos;s Going Out? and invite others to join.
                </p>
              </div>
            </div>

            <Link href="/dashboard/audience/plans">
              <Button size="sm" className="bg-[#D5360C] hover:bg-[#b92d09] text-[#F4EAD9] font-bold rounded-xl text-xs px-3.5 h-8 shadow-sm cursor-pointer">
                <ArrowRight size={13} className="mr-1" />
                Explore Plans
              </Button>
            </Link>
          </div>
        )}
      </section>

      {/* ============================================================ */}
      {/* 3. TONIGHT SECTION (No Outside Container - Full Width)       */}
      {/* ============================================================ */}
      <section className="w-full space-y-3">
        <div className="flex items-center justify-between w-full">
          <div className="flex items-center gap-2.5">
            <div className="w-8 h-8 rounded-xl bg-red-500/20 border border-red-500/30 flex items-center justify-center text-red-400">
              <Flame size={16} />
            </div>
            <div className="flex items-center gap-2">
              <h2 className="text-base sm:text-lg font-black text-white tracking-[0.14em]">Tonight</h2>
              <span className="text-[10px] font-bold bg-red-500/20 border border-red-500/40 text-red-300 px-2 py-0.5 rounded-full flex items-center gap-1">
                <span className="w-1.5 h-1.5 rounded-full bg-red-400 animate-ping" />
                Live Shows
              </span>
            </div>
          </div>

          <Link href="/dashboard/audience/events">
            <Button variant="ghost" size="sm" className="text-red-400 hover:text-red-300 hover:bg-red-500/10 text-xs font-semibold gap-1 h-7 px-2.5 rounded-xl border border-red-500/20 cursor-pointer">
              <span>View All</span>
              <ArrowRight size={13} />
            </Button>
          </Link>
        </div>

        {tonightEvents.length > 0 ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5 w-full">
            {tonightEvents.slice(0, 6).map((event: any) => {
              const eventDate = new Date(event.date);
              const isToday = new Date().toDateString() === eventDate.toDateString();
              const venueName = event.restaurant?.restaurantName || event.restaurant?.name || event.venueName || 'Featured Venue';
              const venueCity = event.restaurant?.city || event.city || 'Local Area';
              const artistName = event.performer?.name || event.artistName || 'Live Performer';
              const priceDisplay = event.ticketPrice ? `₹${event.ticketPrice}` : 'Free Entry';

              return (
                <div 
                  key={event._id || event.id}
                  onClick={() => router.push(`/events/${event._id || event.id}`)}
                  className="group relative rounded-2xl bg-zinc-950/70 border border-zinc-800/80 hover:border-red-500/50 hover:bg-zinc-900/90 transition-all duration-300 overflow-hidden cursor-pointer flex flex-col justify-between shadow-lg hover:shadow-red-950/30"
                >
                  {/* Top Banner / Event Poster */}
                  <div className="relative h-36 w-full bg-gradient-to-br from-red-950/40 via-zinc-900 to-zinc-950 overflow-hidden">
                    {event.coverImage || event.posterImage ? (
                      <img 
                        src={event.coverImage || event.posterImage} 
                        alt={event.title} 
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" 
                      />
                    ) : (
                      <div className="w-full h-full flex flex-col items-center justify-center p-3 text-center">
                        <div className="w-10 h-10 rounded-full bg-red-500/15 border border-red-500/30 flex items-center justify-center text-red-400 mb-1.5">
                          <Music size={18} />
                        </div>
                        <span className="text-[11px] text-zinc-400 font-bold uppercase tracking-wider">{event.genre || 'Live Music'}</span>
                      </div>
                    )}

                    {/* Gradient Overlay */}
                    <div className="absolute inset-0 bg-gradient-to-t from-zinc-950 via-zinc-950/40 to-transparent" />

                    {/* Time & Live pill */}
                    <div className="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                      <span className={`text-[10px] font-black px-2 py-0.8 rounded-full uppercase tracking-wider shadow-md ${
                        isToday 
                          ? 'bg-red-600 text-white shadow-red-950/80' 
                          : 'bg-zinc-900/90 text-zinc-200 border border-zinc-700'
                      }`}>
                        {isToday ? `Tonight • ${event.time || '8 PM'}` : `${eventDate.toLocaleDateString([], { month: 'short', day: 'numeric' })} • ${event.time || '8 PM'}`}
                      </span>
                    </div>

                    {/* Price pill */}
                    <div className="absolute top-2.5 right-2.5">
                      <span className="text-[10px] font-extrabold px-2 py-0.8 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-300">
                        {priceDisplay}
                      </span>
                    </div>
                  </div>

                  {/* Body Content */}
                  <div className="p-3.5 flex-1 flex flex-col justify-between">
                    <div>
                      <h3 className="text-sm font-black text-white group-hover:text-red-400 transition-colors line-clamp-1">
                        {event.title}
                      </h3>

                      <div className="mt-1.5 space-y-0.5">
                        <p className="text-[11px] text-zinc-300 flex items-center gap-1.5 truncate">
                          <MapPin size={12} className="text-red-400 shrink-0" />
                          <span className="font-semibold text-zinc-200 truncate">{venueName}</span>
                          <span className="text-zinc-500 truncate">• {venueCity}</span>
                        </p>

                        <p className="text-[11px] text-zinc-400 flex items-center gap-1.5 truncate">
                          <Mic2 size={12} className="text-amber-400 shrink-0" />
                          <span className="truncate">{artistName}</span>
                          {event.genre && (
                            <span className="text-[9px] px-1.5 py-0.2 rounded bg-zinc-800 text-zinc-300 font-medium">
                              {event.genre}
                            </span>
                          )}
                        </p>
                      </div>
                    </div>

                    {/* Bottom CTA */}
                    <div className="mt-3 pt-2.5 border-t border-zinc-800/80 flex items-center justify-between">
                      <span className="text-[10px] text-zinc-400 font-medium flex items-center gap-1">
                        <Ticket size={12} className="text-emerald-400" />
                        Reserve Table
                      </span>

                      <Button 
                        size="sm" 
                        className="bg-red-600 hover:bg-red-500 text-white rounded-xl text-[11px] font-bold px-2.5 h-7 shadow-md shadow-red-950/60 cursor-pointer"
                      >
                        View Show
                      </Button>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div className="text-center py-8 flex flex-col items-center bg-zinc-950/50 border border-dashed border-red-500/30 rounded-2xl w-full p-4">
            <div className="w-10 h-10 bg-zinc-900 rounded-xl flex items-center justify-center mb-2 text-red-400 border border-red-500/30">
              <Flame size={20} />
            </div>
            <h3 className="text-xs font-bold text-white mb-0.5">No Shows Scheduled Yet Tonight</h3>
            <p className="text-[11px] text-zinc-400 max-w-xs mb-3">
              Explore upcoming gigs this weekend or check out participating venues.
            </p>
            <Link href="/dashboard/audience/events">
              <Button size="sm" className="bg-red-600 hover:bg-red-500 text-white rounded-xl text-xs font-bold px-3.5 h-8 cursor-pointer">
                Browse Upcoming Events
              </Button>
            </Link>
          </div>
        )}
      </section>
    </div>
  );
}

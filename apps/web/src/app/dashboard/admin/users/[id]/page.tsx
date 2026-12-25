'use client';

import { useEffect, useState, use } from 'react';
import { useRouter } from 'next/navigation';
import Link from 'next/link';
import { 
  ArrowLeft, Heart, Loader2, Sparkles, RefreshCw, Zap, 
  Calendar, CheckCircle2, ShieldAlert, Award, Clock, 
  User, Mail, Phone, MapPin, BadgeCheck, Check, RotateCcw
} from 'lucide-react';
import api from '@/lib/api';
import { Button } from '@/components/ui/button';
import confetti from 'canvas-confetti';

interface PageProps {
  params: Promise<{ id: string }>;
}

export default function AdminUserDetailsPage({ params }: PageProps) {
  const resolvedParams = use(params);
  const userId = resolvedParams.id;
  const router = useRouter();

  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<any>(null);
  const [actionLoading, setActionLoading] = useState(false);
  const [feedback, setFeedback] = useState<{ text: string; type: 'success' | 'error' } | null>(null);

  // Form states for controls
  const [targetRemaining, setTargetRemaining] = useState<number>(15);
  const [boostLikes, setBoostLikes] = useState<number>(25);
  const [boostDays, setBoostDays] = useState<number>(14);
  const [boostNote, setBoostNote] = useState<string>('Granted by Admin');

  const fetchUserDetails = async () => {
    try {
      const res = await api.get(`/admin/users/${userId}/details`);
      setData(res.data);
      if (res.data?.stats) {
        setTargetRemaining(res.data.stats.likesRemaining);
      }
    } catch (err: any) {
      console.error('Failed to load user details', err);
      if (err.response?.status === 401 || err.response?.status === 403) {
        router.push('/login');
      }
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchUserDetails();
  }, [userId]);

  const handleAdjustLikes = async (action: 'grant_boost' | 'reset_today' | 'set_likes_remaining') => {
    setActionLoading(true);
    setFeedback(null);

    try {
      let payload: any = { action };
      if (action === 'grant_boost') {
        payload.likesAwarded = boostLikes;
        payload.durationDays = boostDays;
        payload.note = boostNote;
      } else if (action === 'set_likes_remaining') {
        payload.targetRemaining = targetRemaining;
      }

      const res = await api.post(`/admin/users/${userId}/adjust-likes`, payload);
      setData(res.data);
      if (res.data?.stats) {
        setTargetRemaining(res.data.stats.likesRemaining);
      }

      const successMsg = 
        action === 'grant_boost'
          ? `Successfully granted +${boostLikes} extra daily likes for ${boostDays} days!`
          : action === 'reset_today'
          ? "Successfully reset today's consumed likes & swipes!"
          : `Successfully set user's current likes remaining to ${targetRemaining}!`;

      setFeedback({ text: successMsg, type: 'success' });

      confetti({
        particleCount: 80,
        spread: 60,
        origin: { y: 0.6 }
      });
    } catch (err: any) {
      console.error('Failed to adjust likes', err);
      setFeedback({
        text: err.response?.data?.message || 'Failed to adjust likes. Please try again.',
        type: 'error'
      });
    } finally {
      setActionLoading(false);
    }
  };

  const handleRevokePurchase = async (purchaseId: number) => {
    if (!confirm('Are you sure you want to revoke this likes pack?')) return;
    try {
      await api.post(`/admin/like-purchases/${purchaseId}/revoke`);
      fetchUserDetails();
    } catch (err) {
      console.error('Failed to revoke purchase', err);
      alert('Failed to revoke purchase');
    }
  };

  if (loading) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-3">
        <Loader2 className="w-9 h-9 animate-spin text-pink-500" />
        <span className="text-sm text-zinc-400">Loading user profile & real-time likes...</span>
      </div>
    );
  }

  if (!data?.user) {
    return (
      <div className="p-8 text-center space-y-4">
        <p className="text-zinc-400">User not found or deleted.</p>
        <Link href="/dashboard/admin/users">
          <Button variant="outline">Back to Users</Button>
        </Link>
      </div>
    );
  }

  const { user, stats, engagement, purchases, vouchers } = data;

  return (
    <div className="max-w-6xl mx-auto space-y-8 pb-16">
      {/* Top Navigation */}
      <div className="flex items-center justify-between gap-4">
        <Link href="/dashboard/admin/users">
          <Button 
            variant="ghost" 
            size="sm" 
            className="text-zinc-400 hover:text-white hover:bg-zinc-800/80 gap-2 rounded-xl text-xs font-semibold cursor-pointer"
          >
            <ArrowLeft size={15} />
            <span>Back to Manage Users</span>
          </Button>
        </Link>

        <Button
          variant="outline"
          size="sm"
          onClick={fetchUserDetails}
          className="border-zinc-800 bg-zinc-900/60 hover:bg-zinc-800 text-zinc-300 gap-1.5 text-xs rounded-xl cursor-pointer"
        >
          <RefreshCw size={13} className={loading ? 'animate-spin' : ''} />
          <span>Refresh Live Stats</span>
        </Button>
      </div>

      {/* User Hero Banner */}
      <div className="bg-gradient-to-r from-zinc-900 via-zinc-900 to-zinc-950 border border-zinc-800 rounded-3xl p-6 sm:p-8 relative overflow-hidden shadow-2xl">
        <div className="absolute top-0 right-0 w-80 h-80 bg-pink-500/10 rounded-full blur-3xl pointer-events-none" />
        <div className="absolute bottom-0 left-0 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none" />

        <div className="relative flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div className="flex items-start sm:items-center gap-4">
            <div className="w-20 h-20 rounded-2xl bg-gradient-to-tr from-pink-600 to-indigo-600 p-0.5 shrink-0 shadow-xl">
              <div className="w-full h-full bg-zinc-950 rounded-2xl flex items-center justify-center text-white text-3xl font-black">
                {user.name?.charAt(0).toUpperCase()}
              </div>
            </div>

            <div className="space-y-1.5">
              <div className="flex items-center gap-2.5 flex-wrap">
                <h1 className="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                  {user.name}
                </h1>
                <span className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider ${
                  user.role === 'admin' ? 'bg-red-500/20 text-red-300 border border-red-500/30' :
                  user.role === 'restaurant' ? 'bg-green-500/20 text-green-300 border border-green-500/30' :
                  user.role === 'performer' ? 'bg-purple-500/20 text-purple-300 border border-purple-500/30' :
                  'bg-blue-500/20 text-blue-300 border border-blue-500/30'
                }`}>
                  {user.role}
                </span>
                {user.is_email_verified && (
                  <span className="flex items-center gap-1 text-[11px] text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2 py-0.5 rounded-full font-medium">
                    <BadgeCheck size={12} /> Verified
                  </span>
                )}
              </div>

              <div className="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-zinc-400">
                <span className="flex items-center gap-1.5">
                  <Mail size={13} className="text-zinc-500" /> {user.email}
                </span>
                {user.phone && (
                  <span className="flex items-center gap-1.5">
                    <Phone size={13} className="text-zinc-500" /> {user.phone}
                  </span>
                )}
                <span className="flex items-center gap-1.5">
                  <MapPin size={13} className="text-zinc-500" /> {user.city || 'Guwahati'}
                </span>
                <span className="flex items-center gap-1.5">
                  <Clock size={13} className="text-zinc-500" /> Joined {new Date(user.created_at).toLocaleDateString()}
                </span>
              </div>
            </div>
          </div>

          {/* Quick Engagement Badges */}
          <div className="flex items-center gap-3">
            <div className="bg-zinc-950/70 border border-zinc-800 rounded-2xl px-4 py-2.5 text-center">
              <div className="text-lg font-black text-white">{engagement?.connectionsCount || 0}</div>
              <div className="text-[10px] uppercase font-bold text-zinc-400">Connections</div>
            </div>
            <div className="bg-zinc-950/70 border border-zinc-800 rounded-2xl px-4 py-2.5 text-center">
              <div className="text-lg font-black text-pink-400">{engagement?.sentRequestsCount || 0}</div>
              <div className="text-[10px] uppercase font-bold text-zinc-400">Likes Sent</div>
            </div>
            <div className="bg-zinc-950/70 border border-zinc-800 rounded-2xl px-4 py-2.5 text-center">
              <div className="text-lg font-black text-indigo-400">{engagement?.receivedRequestsCount || 0}</div>
              <div className="text-[10px] uppercase font-bold text-zinc-400">Received</div>
            </div>
          </div>
        </div>
      </div>

      {feedback && (
        <div className={`p-4 rounded-2xl border flex items-center gap-3 animate-in fade-in ${
          feedback.type === 'success' 
            ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300' 
            : 'bg-red-500/10 border-red-500/30 text-red-300'
        }`}>
          {feedback.type === 'success' ? <CheckCircle2 size={18} className="text-emerald-400 shrink-0" /> : <ShieldAlert size={18} className="text-red-400 shrink-0" />}
          <span className="text-xs font-semibold">{feedback.text}</span>
        </div>
      )}

      {/* Real-time Likes & Swipes Metric Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {/* Card 1: Likes Remaining (PRIMARY) */}
        <div className="bg-gradient-to-br from-pink-950/40 via-zinc-900 to-zinc-950 border border-pink-500/30 rounded-3xl p-5 shadow-xl relative overflow-hidden">
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-bold uppercase tracking-wider text-pink-300">Likes Remaining Today</span>
            <div className="w-8 h-8 rounded-xl bg-pink-500/20 border border-pink-500/40 flex items-center justify-center text-pink-400">
              <Heart size={16} className="fill-pink-400" />
            </div>
          </div>
          <div className="flex items-baseline gap-2 mb-2">
            <span className="text-4xl font-black text-white">{stats.likesRemaining}</span>
            <span className="text-sm font-semibold text-zinc-400">/ {stats.maxDailyLikes} limit</span>
          </div>
          <div className="w-full bg-zinc-800 rounded-full h-2 overflow-hidden mb-2">
            <div 
              className="h-full bg-gradient-to-r from-pink-500 to-rose-400 rounded-full transition-all duration-500"
              style={{ width: `${Math.min(100, (stats.likesRemaining / stats.maxDailyLikes) * 100)}%` }}
            />
          </div>
          <p className="text-[11px] text-zinc-400">
            {stats.likesRemaining <= 0 ? 'Quota exhausted for today' : `${stats.likesToday} likes already used today`}
          </p>
        </div>

        {/* Card 2: Max Daily Likes Quota */}
        <div className="bg-zinc-900/60 border border-zinc-800 rounded-3xl p-5 shadow-lg">
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-bold uppercase tracking-wider text-zinc-400">Max Daily Quota</span>
            <div className="w-8 h-8 rounded-xl bg-indigo-500/15 border border-indigo-500/30 flex items-center justify-center text-indigo-400">
              <Zap size={16} className="text-amber-300" />
            </div>
          </div>
          <div className="text-3xl font-black text-white mb-2">{stats.maxDailyLikes} <span className="text-xs font-medium text-zinc-400">daily likes</span></div>
          <div className="space-y-1 text-[11px] text-zinc-400 pt-1 border-t border-zinc-800/80">
            <div className="flex justify-between">
              <span>Base Plan:</span>
              <span className="text-white font-bold">{stats.baseDailyLikes}</span>
            </div>
            <div className="flex justify-between">
              <span>Active Purchased Boosts:</span>
              <span className="text-emerald-400 font-bold">+{stats.purchasedLikesActive || 0}</span>
            </div>
            <div className="flex justify-between">
              <span>Restaurant Vouchers:</span>
              <span className="text-pink-400 font-bold">+{stats.extraLikesActive || 0}</span>
            </div>
          </div>
        </div>

        {/* Card 3: Today's Swipes */}
        <div className="bg-zinc-900/60 border border-zinc-800 rounded-3xl p-5 shadow-lg">
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-bold uppercase tracking-wider text-zinc-400">Swipes Remaining</span>
            <div className="w-8 h-8 rounded-xl bg-purple-500/15 border border-purple-500/30 flex items-center justify-center text-purple-400">
              <RotateCcw size={16} />
            </div>
          </div>
          <div className="flex items-baseline gap-2 mb-2">
            <span className="text-3xl font-black text-white">{stats.swipesRemaining}</span>
            <span className="text-xs font-medium text-zinc-400">/ {stats.maxDailySwipes}</span>
          </div>
          <div className="w-full bg-zinc-800 rounded-full h-2 overflow-hidden mb-2">
            <div 
              className="h-full bg-gradient-to-r from-purple-500 to-indigo-400 rounded-full"
              style={{ width: `${Math.min(100, (stats.swipesRemaining / stats.maxDailySwipes) * 100)}%` }}
            />
          </div>
          <p className="text-[11px] text-zinc-400">{stats.swipesToday} total profiles swiped today</p>
        </div>

        {/* Card 4: Quick Reset Control */}
        <div className="bg-zinc-900/60 border border-zinc-800 rounded-3xl p-5 shadow-lg flex flex-col justify-between">
          <div>
            <div className="flex items-center justify-between mb-2">
              <span className="text-xs font-bold uppercase tracking-wider text-zinc-400">Emergency Actions</span>
              <Sparkles size={16} className="text-amber-400" />
            </div>
            <p className="text-[11px] text-zinc-400 leading-relaxed mb-3">
              Clear today's used swipes & likes records to immediately give this user their full daily quota back.
            </p>
          </div>

          <Button
            type="button"
            variant="outline"
            disabled={actionLoading}
            onClick={() => handleAdjustLikes('reset_today')}
            className="w-full py-4 rounded-xl border-amber-500/30 bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 font-bold text-xs flex items-center justify-center gap-2 cursor-pointer"
          >
            {actionLoading ? <Loader2 size={14} className="animate-spin" /> : <RotateCcw size={14} />}
            <span>Reset Today's Quota (Fresh Start)</span>
          </Button>
        </div>
      </div>

      {/* Admin Real-Time Control Center */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Control Box 1: Set Exact Current Likes */}
        <div className="bg-zinc-900/50 border border-zinc-800 rounded-3xl p-6 space-y-4 shadow-xl">
          <div className="flex items-center gap-3 pb-3 border-b border-zinc-800/80">
            <div className="w-10 h-10 rounded-2xl bg-pink-500/15 border border-pink-500/30 flex items-center justify-center text-pink-400">
              <Heart size={20} />
            </div>
            <div>
              <h3 className="text-base font-bold text-white">Directly Set Likes Remaining</h3>
              <p className="text-xs text-zinc-400">Adjust the exact number of likes this user has available right now.</p>
            </div>
          </div>

          <div className="space-y-4 pt-1">
            <div>
              <label className="text-xs font-bold text-zinc-400 uppercase tracking-wider block mb-2">
                Target Available Likes (Right Now)
              </label>
              <div className="flex items-center gap-3">
                <input
                  type="number"
                  min="0"
                  max="500"
                  value={targetRemaining}
                  onChange={(e) => setTargetRemaining(parseInt(e.target.value) || 0)}
                  className="bg-zinc-950 border border-zinc-700 rounded-2xl px-4 py-3 text-white text-lg font-black w-36 text-center focus:border-pink-500 focus:outline-none"
                />
                <div className="flex flex-wrap gap-2">
                  {[10, 25, 50, 100].map(val => (
                    <button
                      key={val}
                      type="button"
                      onClick={() => setTargetRemaining(val)}
                      className="px-2.5 py-1.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold cursor-pointer"
                    >
                      {val}
                    </button>
                  ))}
                </div>
              </div>
            </div>

            <Button
              type="button"
              disabled={actionLoading}
              onClick={() => handleAdjustLikes('set_likes_remaining')}
              className="w-full py-5 rounded-2xl bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-500 hover:to-rose-500 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-lg shadow-pink-900/30 cursor-pointer"
            >
              {actionLoading ? <Loader2 size={15} className="animate-spin" /> : <SaveIcon />}
              <span>Save & Apply Likes Balance</span>
            </Button>
          </div>
        </div>

        {/* Control Box 2: Grant Like Boost Pack */}
        <div className="bg-zinc-900/50 border border-zinc-800 rounded-3xl p-6 space-y-4 shadow-xl">
          <div className="flex items-center gap-3 pb-3 border-b border-zinc-800/80">
            <div className="w-10 h-10 rounded-2xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-400">
              <Zap size={20} className="fill-amber-400" />
            </div>
            <div>
              <h3 className="text-base font-bold text-white">Grant Custom Likes Boost</h3>
              <p className="text-xs text-zinc-400">Award recurring bonus likes added to their daily quota for multiple days.</p>
            </div>
          </div>

          <div className="space-y-4 pt-1">
            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="text-[11px] font-bold text-zinc-400 uppercase tracking-wider block mb-1.5">
                  Extra Daily Likes
                </label>
                <input
                  type="number"
                  min="1"
                  max="200"
                  value={boostLikes}
                  onChange={(e) => setBoostLikes(parseInt(e.target.value) || 1)}
                  className="w-full bg-zinc-950 border border-zinc-700 rounded-xl px-3 py-2.5 text-white font-bold text-sm focus:border-amber-500 focus:outline-none"
                />
              </div>

              <div>
                <label className="text-[11px] font-bold text-zinc-400 uppercase tracking-wider block mb-1.5">
                  Duration (Days)
                </label>
                <input
                  type="number"
                  min="1"
                  max="365"
                  value={boostDays}
                  onChange={(e) => setBoostDays(parseInt(e.target.value) || 1)}
                  className="w-full bg-zinc-950 border border-zinc-700 rounded-xl px-3 py-2.5 text-white font-bold text-sm focus:border-amber-500 focus:outline-none"
                />
              </div>
            </div>

            <div>
              <label className="text-[11px] font-bold text-zinc-400 uppercase tracking-wider block mb-1.5">
                Admin Note / Reason
              </label>
              <input
                type="text"
                value={boostNote}
                onChange={(e) => setBoostNote(e.target.value)}
                placeholder="e.g. Compensation, VIP grant, Promo bonus"
                className="w-full bg-zinc-950 border border-zinc-700 rounded-xl px-3 py-2 text-white text-xs focus:border-amber-500 focus:outline-none"
              />
            </div>

            <Button
              type="button"
              disabled={actionLoading}
              onClick={() => handleAdjustLikes('grant_boost')}
              className="w-full py-5 rounded-2xl bg-gradient-to-r from-amber-600 via-orange-600 to-indigo-600 hover:from-amber-500 hover:to-indigo-500 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-lg shadow-amber-900/30 cursor-pointer"
            >
              {actionLoading ? <Loader2 size={15} className="animate-spin" /> : <Zap size={15} className="fill-white" />}
              <span>Grant +{boostLikes} Daily Likes for {boostDays} Days</span>
            </Button>
          </div>
        </div>
      </div>

      {/* History 1: Purchased / Granted Packs */}
      <div className="bg-zinc-900/50 border border-zinc-800 rounded-3xl p-6 space-y-4">
        <div className="flex items-center justify-between">
          <h3 className="text-lg font-bold text-white flex items-center gap-2">
            <Zap size={18} className="text-amber-400" />
            <span>Active & Past Likes Packs ({purchases?.length || 0})</span>
          </h3>
          <span className="text-xs text-zinc-400">Includes Direct UPI purchases and Admin grants</span>
        </div>

        {purchases?.length === 0 ? (
          <p className="text-xs text-zinc-500 py-6 text-center">No likes packs purchased or granted yet.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-zinc-800 text-zinc-400">
                  <th className="py-2.5 px-3">Pack Name</th>
                  <th className="py-2.5 px-3">Daily Likes</th>
                  <th className="py-2.5 px-3">Duration</th>
                  <th className="py-2.5 px-3">Amount</th>
                  <th className="py-2.5 px-3">Method / Ref</th>
                  <th className="py-2.5 px-3">Status</th>
                  <th className="py-2.5 px-3">Expires At</th>
                  <th className="py-2.5 px-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-800/60">
                {purchases.map((p: any) => {
                  const isExpired = new Date(p.expires_at) < new Date();
                  const isActive = p.status === 'active' && !isExpired;

                  return (
                    <tr key={p.id} className="hover:bg-zinc-800/30">
                      <td className="py-3 px-3 font-bold text-white">{p.package_name}</td>
                      <td className="py-3 px-3 text-pink-400 font-extrabold">+{p.likes_awarded} / day</td>
                      <td className="py-3 px-3 text-zinc-300">{p.duration_days} days</td>
                      <td className="py-3 px-3 text-emerald-400 font-bold">₹{p.amount_inr ?? p.amount_paid ?? 0}</td>
                      <td className="py-3 px-3 font-mono text-[11px] text-zinc-400">{p.utr_number || p.payment_method}</td>
                      <td className="py-3 px-3">
                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold ${
                          isActive ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' :
                          p.status === 'revoked' ? 'bg-red-500/20 text-red-300 border border-red-500/30' :
                          'bg-zinc-800 text-zinc-400'
                        }`}>
                          {isActive ? 'Active' : isExpired ? 'Expired' : p.status}
                        </span>
                      </td>
                      <td className="py-3 px-3 text-zinc-400">{new Date(p.expires_at).toLocaleDateString()}</td>
                      <td className="py-3 px-3 text-right">
                        {p.status === 'active' && (
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => handleRevokePurchase(p.id)}
                            className="h-7 px-2.5 text-[11px] text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 rounded-lg cursor-pointer"
                          >
                            Revoke
                          </Button>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* History 2: Restaurant Bill Vouchers */}
      <div className="bg-zinc-900/50 border border-zinc-800 rounded-3xl p-6 space-y-4">
        <div className="flex items-center justify-between">
          <h3 className="text-lg font-bold text-white flex items-center gap-2">
            <Award size={18} className="text-pink-400" />
            <span>Redeemed Restaurant Bill Vouchers ({vouchers?.length || 0})</span>
          </h3>
          <span className="text-xs text-zinc-400">Earned by dining at partner venues</span>
        </div>

        {vouchers?.length === 0 ? (
          <p className="text-xs text-zinc-500 py-6 text-center">No restaurant vouchers redeemed by this user.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-zinc-800 text-zinc-400">
                  <th className="py-2.5 px-3">Restaurant</th>
                  <th className="py-2.5 px-3">Voucher Code</th>
                  <th className="py-2.5 px-3">Daily Likes</th>
                  <th className="py-2.5 px-3">Bill Amount</th>
                  <th className="py-2.5 px-3">Duration</th>
                  <th className="py-2.5 px-3">Status</th>
                  <th className="py-2.5 px-3">Expires At</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-800/60">
                {vouchers.map((v: any) => {
                  const isExpired = new Date(v.expires_at) < new Date();
                  const isActive = v.status === 'redeemed' && !isExpired;

                  return (
                    <tr key={v.id} className="hover:bg-zinc-800/30">
                      <td className="py-3 px-3 font-bold text-white">{v.restaurant?.restaurant_name || 'Partner Venue'}</td>
                      <td className="py-3 px-3 font-mono text-[11px] text-zinc-300">{v.code}</td>
                      <td className="py-3 px-3 text-pink-400 font-extrabold">+{v.likes_awarded} / day</td>
                      <td className="py-3 px-3 text-emerald-400 font-bold">₹{v.bill_amount}</td>
                      <td className="py-3 px-3 text-zinc-300">{v.duration_days} days</td>
                      <td className="py-3 px-3">
                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold ${
                          isActive ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-zinc-800 text-zinc-400'
                        }`}>
                          {isActive ? 'Active' : 'Expired'}
                        </span>
                      </td>
                      <td className="py-3 px-3 text-zinc-400">{new Date(v.expires_at).toLocaleDateString()}</td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}

function SaveIcon() {
  return (
    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
    </svg>
  );
}

'use client';

import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Settings, Save, Heart, Flame, ShieldAlert, CheckCircle2, Loader2, Plus, Trash2, UtensilsCrossed, Bell, Send, AlertCircle, RefreshCw, Zap, Sparkles, QrCode } from 'lucide-react';
import api from '@/lib/api';
import { useAuthStore } from '@/store/useAuthStore';
import { useRouter } from 'next/navigation';
import { requestNotificationPermission, getNotificationPermissionState } from '@/lib/firebase';

interface RewardTier {
  minBill: number;
  maxBill: number;
  extraLikes: number;
  durationDays: number;
}

export interface LikePackage {
  id: string;
  name: string;
  likes: number;
  durationDays: number;
  price: number;
  badge?: string;
  popular?: boolean;
  description?: string;
}

export default function AdminSettingsPage() {
  const [maxDailyLikes, setMaxDailyLikes] = useState<number>(15);
  const [maxDailySwipes, setMaxDailySwipes] = useState<number>(50);
  const [likeRewardTiers, setLikeRewardTiers] = useState<RewardTier[]>([
    { minBill: 100, maxBill: 500, extraLikes: 5, durationDays: 3 },
    { minBill: 501, maxBill: 1500, extraLikes: 15, durationDays: 7 },
    { minBill: 1501, maxBill: 3000, extraLikes: 30, durationDays: 14 },
    { minBill: 3001, maxBill: 100000, extraLikes: 50, durationDays: 30 }
  ]);
  const [likePackages, setLikePackages] = useState<LikePackage[]>([
    {
      id: 'pack_15',
      name: 'Quick Sparks',
      likes: 15,
      durationDays: 7,
      price: 49,
      badge: 'Starter Pack',
      popular: false,
      description: '+15 Extra Likes every day for 7 days'
    },
    {
      id: 'pack_35',
      name: 'Popular Boost',
      likes: 35,
      durationDays: 14,
      price: 99,
      badge: 'Most Popular 🔥',
      popular: true,
      description: '+35 Extra Likes every day for 14 days'
    },
    {
      id: 'pack_60',
      name: 'VIP Explorer',
      likes: 60,
      durationDays: 30,
      price: 199,
      badge: 'Best Value 👑',
      popular: false,
      description: '+60 Extra Likes every day for 30 days'
    }
  ]);
  const [upiId, setUpiId] = useState<string>('stagelink@upi');
  const [upiName, setUpiName] = useState<string>('StageLink Live');
  const [razorpayKeyId, setRazorpayKeyId] = useState<string>('');
  const [razorpayKeySecret, setRazorpayKeySecret] = useState<string>('');
  const [razorpayEnabled, setRazorpayEnabled] = useState<boolean>(true);
  const [showSecret, setShowSecret] = useState<boolean>(false);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState<{ text: string; type: 'success' | 'error' }>({ text: '', type: 'success' });

  // Push notification testing state
  const [permissionState, setPermissionState] = useState<string>('unknown');
  const [hasToken, setHasToken] = useState<boolean>(false);
  const [testingPush, setTestingPush] = useState<boolean>(false);
  const [registeringPush, setRegisteringPush] = useState<boolean>(false);
  const [pushResult, setPushResult] = useState<{ text: string; type: 'success' | 'error' | 'info' } | null>(null);

  const user = useAuthStore(state => state.user);
  const router = useRouter();

  useEffect(() => {
    if (typeof window !== 'undefined') {
      setPermissionState(getNotificationPermissionState());
      setHasToken(Boolean(localStorage.getItem('fcm_token')));
    }
  }, []);

  const handleRegisterDeviceToken = async () => {
    setRegisteringPush(true);
    setPushResult(null);
    try {
      const token = await requestNotificationPermission();
      if (typeof window !== 'undefined') {
        setPermissionState(getNotificationPermissionState());
        setHasToken(Boolean(localStorage.getItem('fcm_token')));
      }
      if (token) {
        setPushResult({ text: 'Device token registered and synced with server successfully!', type: 'success' });
      } else {
        setPushResult({
          text: `Permission status: ${getNotificationPermissionState()}. Please ensure browser notifications are allowed.`,
          type: 'error'
        });
      }
    } catch (e: any) {
      setPushResult({ text: e.message || 'Error registering device token', type: 'error' });
    } finally {
      setRegisteringPush(false);
    }
  };

  const handleTestPush = async () => {
    setTestingPush(true);
    setPushResult(null);
    try {
      const res = await api.post('/auth/test-push');
      setPushResult({ text: res.data.message || 'Test push notification sent successfully!', type: 'success' });
    } catch (e: any) {
      setPushResult({ text: e.response?.data?.message || e.message || 'Failed to send test push notification', type: 'error' });
    } finally {
      setTestingPush(false);
    }
  };

  useEffect(() => {
    let isMounted = true;

    const checkAuthAndFetch = async () => {
      const token = typeof window !== 'undefined' ? localStorage.getItem('token') : null;
      const currentUser = useAuthStore.getState().user;

      if (!token && !currentUser) {
        router.push('/login');
        return;
      }

      if (currentUser && currentUser.role !== 'admin') {
        router.push('/login');
        return;
      }

      try {
        const res = await api.get('/admin/settings');
        if (isMounted && res.data) {
          setMaxDailyLikes(res.data.maxDailyLikes ?? res.data.max_daily_likes ?? 15);
          setMaxDailySwipes(res.data.maxDailySwipes ?? res.data.max_daily_swipes ?? 50);
          const rawTiers = res.data.likeRewardTiers || res.data.like_reward_tiers;
          if (Array.isArray(rawTiers) && rawTiers.length > 0) {
            setLikeRewardTiers(rawTiers.map((t: any) => ({
              minBill: t.minBill,
              maxBill: t.maxBill,
              extraLikes: t.extraLikes,
              durationDays: t.durationDays || 7
            })));
          }
          const rawPackages = res.data.likePackages || res.data.like_packages;
          if (Array.isArray(rawPackages) && rawPackages.length > 0) {
            setLikePackages(rawPackages);
          }
          const rawUpiId = res.data.upiId || res.data.upi_id;
          if (rawUpiId) setUpiId(rawUpiId);
          const rawUpiName = res.data.upiName || res.data.upi_name;
          if (rawUpiName) setUpiName(rawUpiName);
          if (res.data.razorpayKeyId || res.data.razorpay_key_id) {
            setRazorpayKeyId(res.data.razorpayKeyId || res.data.razorpay_key_id);
          }
          if (res.data.razorpayKeySecret || res.data.razorpay_key_secret) {
            setRazorpayKeySecret(res.data.razorpayKeySecret || res.data.razorpay_key_secret);
          }
          if (typeof res.data.razorpayEnabled === 'boolean') {
            setRazorpayEnabled(res.data.razorpayEnabled);
          } else if (typeof res.data.razorpay_enabled === 'boolean') {
            setRazorpayEnabled(res.data.razorpay_enabled);
          }
        }
      } catch (err: any) {
        console.error('Failed to fetch admin settings', err);
        if (err.response?.status === 401 || err.response?.status === 403) {
          router.push('/login');
        }
      } finally {
        if (isMounted) {
          setLoading(false);
        }
      }
    };

    checkAuthAndFetch();

    return () => {
      isMounted = false;
    };
  }, [user, router]);

  const handleAddTier = () => {
    const lastTier = likeRewardTiers[likeRewardTiers.length - 1];
    const nextMin = lastTier ? lastTier.maxBill + 1 : 100;
    const nextMax = nextMin + 1000;
    const nextLikes = lastTier ? lastTier.extraLikes + 10 : 10;
    const nextDays = lastTier ? (lastTier.durationDays || 7) + 7 : 7;
    setLikeRewardTiers([...likeRewardTiers, { minBill: nextMin, maxBill: nextMax, extraLikes: nextLikes, durationDays: nextDays }]);
  };

  const handleRemoveTier = (index: number) => {
    if (likeRewardTiers.length <= 1) {
      setMessage({ text: 'Must keep at least one bill reward tier', type: 'error' });
      return;
    }
    setLikeRewardTiers(likeRewardTiers.filter((_, i) => i !== index));
  };

  const handleTierChange = (index: number, field: keyof RewardTier, val: number) => {
    const updated = [...likeRewardTiers];
    updated[index] = { ...updated[index], [field]: val };
    setLikeRewardTiers(updated);
  };

  const handleAddPackage = () => {
    const newId = `pack_${Date.now()}`;
    setLikePackages([
      ...likePackages,
      {
        id: newId,
        name: 'Custom Boost',
        likes: 25,
        durationDays: 7,
        price: 79,
        badge: '',
        popular: false,
        description: '+25 Extra Likes every day for 7 days'
      }
    ]);
  };

  const handleRemovePackage = (index: number) => {
    if (likePackages.length <= 1) {
      setMessage({ text: 'Must keep at least one boost package', type: 'error' });
      return;
    }
    setLikePackages(likePackages.filter((_, i) => i !== index));
  };

  const handlePackageChange = (index: number, field: keyof LikePackage, val: any) => {
    const updated = [...likePackages];
    updated[index] = { ...updated[index], [field]: val };
    if (field === 'likes' || field === 'durationDays') {
      const likesVal = field === 'likes' ? val : updated[index].likes;
      const daysVal = field === 'durationDays' ? val : updated[index].durationDays;
      updated[index].description = `+${likesVal} Extra Likes every day for ${daysVal} days`;
    }
    setLikePackages(updated);
  };

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    setMessage({ text: '', type: 'success' });

    if (maxDailyLikes < 1 || maxDailySwipes < 1) {
      setMessage({ text: 'Limits must be positive numbers greater than 0', type: 'error' });
      setSaving(false);
      return;
    }

    if (maxDailyLikes > maxDailySwipes) {
      setMessage({ text: 'Max Daily Likes cannot exceed Max Daily Swipes', type: 'error' });
      setSaving(false);
      return;
    }

    for (const tier of likeRewardTiers) {
      if (tier.minBill < 0 || tier.maxBill <= tier.minBill || tier.extraLikes < 1 || tier.durationDays < 1) {
        setMessage({ text: 'Each bill tier must have Min Bill >= 0, Max Bill > Min Bill, Extra Likes >= 1, and Validity Days >= 1', type: 'error' });
        setSaving(false);
        return;
      }
    }

    for (const pkg of likePackages) {
      if (!pkg.name?.trim()) {
        setMessage({ text: 'Each like package must have a name', type: 'error' });
        setSaving(false);
        return;
      }
      if (pkg.price < 0 || pkg.likes < 1 || pkg.durationDays < 1) {
        setMessage({ text: 'Each like package must have valid price (>= 0), extra likes (>= 1), and validity days (>= 1)', type: 'error' });
        setSaving(false);
        return;
      }
    }

    try {
      const res = await api.put('/admin/settings', {
        maxDailyLikes,
        maxDailySwipes,
        likeRewardTiers,
        likePackages,
        upiId: upiId.trim(),
        upiName: upiName.trim(),
        razorpayKeyId: razorpayKeyId.trim(),
        razorpayKeySecret: razorpayKeySecret.trim(),
        razorpayEnabled,
      });
      if (res.data) {
        setMaxDailyLikes(res.data.maxDailyLikes ?? res.data.max_daily_likes ?? maxDailyLikes);
        setMaxDailySwipes(res.data.maxDailySwipes ?? res.data.max_daily_swipes ?? maxDailySwipes);
        const rawTiers = res.data.likeRewardTiers || res.data.like_reward_tiers;
        if (Array.isArray(rawTiers)) {
          setLikeRewardTiers(rawTiers);
        }
        const rawPackages = res.data.likePackages || res.data.like_packages;
        if (Array.isArray(rawPackages)) {
          setLikePackages(rawPackages);
        }
        const rawUpiId = res.data.upiId || res.data.upi_id;
        if (rawUpiId) setUpiId(rawUpiId);
        const rawUpiName = res.data.upiName || res.data.upi_name;
        if (rawUpiName) setUpiName(rawUpiName);

        setMessage({ text: 'System settings, like packages & pricing saved successfully!', type: 'success' });
        setTimeout(() => setMessage({ text: '', type: 'success' }), 3000);
      }
    } catch (err: any) {
      console.error('Failed to update system settings', err);
      setMessage({
        text: err.response?.data?.message || 'Failed to update system settings',
        type: 'error'
      });
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return (
      <div className="flex justify-center items-center min-h-[50vh]">
        <Loader2 className="w-8 h-8 animate-spin text-indigo-500" />
      </div>
    );
  }

  return (
    <div className="max-w-4xl space-y-8 pb-12">
      <div>
        <h1 className="text-3xl font-bold text-white tracking-tight flex items-center gap-3">
          <Settings className="w-8 h-8 text-indigo-500" />
          System & Audience Settings
        </h1>
        <p className="text-zinc-400 mt-1">
          Configure default platform limits and restaurant dining reward tiers for extra likes.
        </p>
      </div>

      {message.text && (
        <div className={`p-4 rounded-xl border flex items-center gap-3 ${
          message.type === 'success'
            ? 'bg-green-500/10 border-green-500/20 text-green-400'
            : 'bg-red-500/10 border-red-500/20 text-red-400'
        }`}>
          {message.type === 'success' ? <CheckCircle2 className="w-5 h-5 shrink-0" /> : <ShieldAlert className="w-5 h-5 shrink-0" />}
          <span className="text-sm font-medium">{message.text}</span>
        </div>
      )}

      <form onSubmit={handleSave} className="space-y-6">
        {/* Interaction Limits */}
        <div className="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 space-y-6">
          <div>
            <h2 className="text-xl font-bold text-white flex items-center gap-2 mb-1">
              <Flame className="w-5 h-5 text-indigo-400" />
              Audience Daily Interaction Limits
            </h2>
            <p className="text-zinc-400 text-sm">
              Control how many default likes and total profile swipes an audience member can perform per day.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
            <div className="bg-zinc-950/60 border border-zinc-800 rounded-xl p-5 space-y-3">
              <div className="flex items-center justify-between">
                <label className="text-sm font-semibold text-white flex items-center gap-2">
                  <Heart className="w-4 h-4 text-pink-500" />
                  Max Daily Likes / Accounts
                </label>
                <span className="text-xs font-mono text-zinc-500">Default: 15</span>
              </div>
              <input
                type="number"
                min={1}
                value={maxDailyLikes}
                onChange={(e) => setMaxDailyLikes(parseInt(e.target.value) || 0)}
                className="w-full rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-2.5 text-white font-bold text-lg focus:border-indigo-500 focus:outline-none"
              />
              <p className="text-xs text-zinc-500">
                Maximum number of connection invitations / likes an audience user can send in 24 hours.
              </p>
            </div>

            <div className="bg-zinc-950/60 border border-zinc-800 rounded-xl p-5 space-y-3">
              <div className="flex items-center justify-between">
                <label className="text-sm font-semibold text-white flex items-center gap-2">
                  <Flame className="w-4 h-4 text-amber-500" />
                  Max Total Daily Swipes
                </label>
                <span className="text-xs font-mono text-zinc-500">Default: 50</span>
              </div>
              <input
                type="number"
                min={1}
                value={maxDailySwipes}
                onChange={(e) => setMaxDailySwipes(parseInt(e.target.value) || 0)}
                className="w-full rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-2.5 text-white font-bold text-lg focus:border-indigo-500 focus:outline-none"
              />
              <p className="text-xs text-zinc-500">
                Maximum total profile interactions (Likes + Passes/Dislikes combined) per user per day.
              </p>
            </div>
          </div>
        </div>

        {/* Restaurant Bill Extra Likes Tiers */}
        <div className="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 space-y-6">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 className="text-xl font-bold text-white flex items-center gap-2 mb-1">
                <UtensilsCrossed className="w-5 h-5 text-pink-400" />
                Restaurant Bill Extra Likes Tiers
              </h2>
              <p className="text-zinc-400 text-sm">
                Set the bill amount ranges and the corresponding extra likes customer will receive upon code redemption.
              </p>
            </div>
            <Button
              type="button"
              onClick={handleAddTier}
              variant="outline"
              size="sm"
              className="border-zinc-700 text-zinc-200 hover:bg-zinc-800 rounded-xl flex items-center gap-1.5"
            >
              <Plus className="w-4 h-4" /> Add Range Tier
            </Button>
          </div>

          <div className="space-y-3">
            <div className="grid grid-cols-12 gap-3 text-xs font-semibold text-zinc-400 uppercase tracking-wider px-2">
              <div className="col-span-3">Min Bill Amount (₹)</div>
              <div className="col-span-3">Max Bill Amount (₹)</div>
              <div className="col-span-3">Extra Likes/Day</div>
              <div className="col-span-2">Validity (Days)</div>
              <div className="col-span-1 text-right">Action</div>
            </div>

            {likeRewardTiers.map((tier, idx) => (
              <div key={idx} className="grid grid-cols-12 gap-3 items-center bg-zinc-950/60 border border-zinc-800/80 rounded-xl p-3">
                <div className="col-span-3">
                  <div className="relative">
                    <span className="absolute left-3 top-2.5 text-zinc-500 text-sm">₹</span>
                    <input
                      type="number"
                      min={0}
                      value={tier.minBill}
                      onChange={(e) => handleTierChange(idx, 'minBill', parseInt(e.target.value) || 0)}
                      className="w-full pl-7 pr-3 py-2 rounded-lg border border-zinc-700 bg-zinc-900 text-white font-medium text-sm focus:border-indigo-500 focus:outline-none"
                    />
                  </div>
                </div>
                <div className="col-span-3">
                  <div className="relative">
                    <span className="absolute left-3 top-2.5 text-zinc-500 text-sm">₹</span>
                    <input
                      type="number"
                      min={1}
                      value={tier.maxBill}
                      onChange={(e) => handleTierChange(idx, 'maxBill', parseInt(e.target.value) || 0)}
                      className="w-full pl-7 pr-3 py-2 rounded-lg border border-zinc-700 bg-zinc-900 text-white font-medium text-sm focus:border-indigo-500 focus:outline-none"
                    />
                  </div>
                </div>
                <div className="col-span-3">
                  <div className="relative">
                    <input
                      type="number"
                      min={1}
                      value={tier.extraLikes}
                      onChange={(e) => handleTierChange(idx, 'extraLikes', parseInt(e.target.value) || 1)}
                      className="w-full px-3 py-2 rounded-lg border border-pink-500/40 bg-zinc-900 text-pink-300 font-bold text-sm focus:border-pink-500 focus:outline-none"
                    />
                  </div>
                </div>
                <div className="col-span-2">
                  <div className="relative">
                    <input
                      type="number"
                      min={1}
                      value={tier.durationDays || 7}
                      onChange={(e) => handleTierChange(idx, 'durationDays', parseInt(e.target.value) || 1)}
                      className="w-full px-3 py-2 rounded-lg border border-indigo-500/40 bg-zinc-900 text-indigo-300 font-bold text-sm focus:border-indigo-500 focus:outline-none"
                    />
                  </div>
                </div>
                <div className="col-span-1 flex justify-end">
                  <button
                    type="button"
                    onClick={() => handleRemoveTier(idx)}
                    disabled={likeRewardTiers.length <= 1}
                    className="p-2 rounded-lg text-zinc-500 hover:text-red-400 hover:bg-zinc-800/80 disabled:opacity-30 transition"
                    title="Remove tier"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                </div>
              </div>
            ))}
          </div>

          <p className="text-xs text-zinc-500 italic">
            When a restaurant owner inputs a customer's bill, the system automatically awards extra daily likes matching these ranges for the specified duration of days.
          </p>
        </div>

        {/* Direct UPI Boost Packages & Pricing */}
        <div className="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 space-y-6">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 className="text-xl font-bold text-white flex items-center gap-2 mb-1">
                <Zap className="w-5 h-5 text-amber-400" />
                Direct UPI Boost Packages & Pricing
              </h2>
              <p className="text-zinc-400 text-sm">
                Control the boost packages, pricing in ₹, extra daily likes, and validity shown to audience users in the modal.
              </p>
            </div>
            <Button
              type="button"
              onClick={handleAddPackage}
              variant="outline"
              size="sm"
              className="border-zinc-700 text-zinc-200 hover:bg-zinc-800 rounded-xl flex items-center gap-1.5"
            >
              <Plus className="w-4 h-4" /> Add Boost Package
            </Button>
          </div>

          {/* Admin UPI Details */}
          <div className="bg-zinc-950/70 border border-zinc-800/80 rounded-xl p-4 space-y-4">
            <div className="flex items-center gap-2 text-sm font-semibold text-zinc-200">
              <QrCode className="w-4 h-4 text-emerald-400" />
              Payee UPI Receiver Account (Where customer payments are sent)
            </div>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="text-xs text-zinc-400 block mb-1.5 font-medium">
                  Admin UPI ID / VPA <span className="text-red-400">*</span>
                </label>
                <input
                  type="text"
                  placeholder="e.g. yourname@okaxis, phonenumber@ybl"
                  value={upiId}
                  onChange={(e) => setUpiId(e.target.value)}
                  className="w-full px-3.5 py-2 rounded-lg border border-zinc-700 bg-zinc-900 text-white font-mono text-sm focus:border-indigo-500 focus:outline-none"
                />
              </div>
              <div>
                <label className="text-xs text-zinc-400 block mb-1.5 font-medium">
                  Payee / Business Display Name
                </label>
                <input
                  type="text"
                  placeholder="e.g. StageLink Live"
                  value={upiName}
                  onChange={(e) => setUpiName(e.target.value)}
                  className="w-full px-3.5 py-2 rounded-lg border border-zinc-700 bg-zinc-900 text-white text-sm focus:border-indigo-500 focus:outline-none"
                />
              </div>
            </div>
            <p className="text-xs text-zinc-500">
              When users tap PhonePe, Google Pay, Paytm, or scan the QR code in the boost modal, the payment intent will be directed to this UPI ID with the selected package price.
            </p>
          </div>

          {/* Razorpay Automated Gateway Details */}
          <div className="bg-gradient-to-r from-blue-950/30 to-indigo-950/30 border border-blue-500/30 rounded-xl p-4 space-y-4">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-blue-500/20 pb-3">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs">
                  RZP
                </div>
                <div>
                  <h4 className="text-sm font-bold text-white flex items-center gap-2">
                    Razorpay Automated Gateway
                    <span className="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-500/30 text-emerald-400">
                      Zero Fake UTRs
                    </span>
                  </h4>
                  <p className="text-xs text-zinc-400">
                    Real-time bank verification with dynamic QR, Google Pay, PhonePe, Cards & Netbanking.
                  </p>
                </div>
              </div>

              <label className="flex items-center gap-2 cursor-pointer text-xs font-semibold text-zinc-300">
                <span>Enable Razorpay:</span>
                <input
                  type="checkbox"
                  checked={razorpayEnabled}
                  onChange={(e) => setRazorpayEnabled(e.target.checked)}
                  className="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 focus:ring-offset-zinc-900 bg-zinc-800 border-zinc-700"
                />
              </label>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="text-xs text-zinc-400 block mb-1.5 font-medium">
                  Razorpay Key ID (Key ID from Razorpay Dashboard)
                </label>
                <input
                  type="text"
                  placeholder="rzp_test_... or rzp_live_..."
                  value={razorpayKeyId}
                  onChange={(e) => setRazorpayKeyId(e.target.value)}
                  className="w-full px-3.5 py-2 rounded-lg border border-zinc-700 bg-zinc-900 text-white font-mono text-sm focus:border-blue-500 focus:outline-none"
                />
              </div>

              <div>
                <div className="flex items-center justify-between mb-1.5">
                  <label className="text-xs text-zinc-400 font-medium">
                    Razorpay Key Secret
                  </label>
                  <button
                    type="button"
                    onClick={() => setShowSecret(!showSecret)}
                    className="text-[10px] text-blue-400 hover:text-blue-300"
                  >
                    {showSecret ? 'Hide' : 'Reveal'}
                  </button>
                </div>
                <input
                  type={showSecret ? 'text' : 'password'}
                  placeholder="Enter Razorpay Secret Key"
                  value={razorpayKeySecret}
                  onChange={(e) => setRazorpayKeySecret(e.target.value)}
                  className="w-full px-3.5 py-2 rounded-lg border border-zinc-700 bg-zinc-900 text-white font-mono text-sm focus:border-blue-500 focus:outline-none"
                />
              </div>
            </div>

            <div className="text-[11px] text-zinc-400 bg-zinc-900/60 rounded-lg p-2.5 border border-zinc-800 space-y-1">
              <p className="font-semibold text-zinc-300">💡 How this prevents fake UTRs:</p>
              <p>
                When Razorpay is active, payments are verified using HMAC-SHA256 signatures generated directly by Razorpay's banking servers. No one can bypass or cheat the unlock with random numbers.
              </p>
            </div>
          </div>

          {/* Package List Cards */}
          <div className="space-y-4 pt-1">
            {likePackages.map((pkg, idx) => (
              <div
                key={pkg.id || idx}
                className={`relative bg-zinc-950/70 border rounded-xl p-4 transition-all ${
                  pkg.popular ? 'border-pink-500/50 shadow-lg shadow-pink-500/5' : 'border-zinc-800'
                }`}
              >
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                  <div className="flex items-center gap-2">
                    <span className="w-6 h-6 rounded-full bg-zinc-800 text-zinc-300 text-xs flex items-center justify-center font-bold">
                      {idx + 1}
                    </span>
                    <input
                      type="text"
                      value={pkg.name}
                      onChange={(e) => handlePackageChange(idx, 'name', e.target.value)}
                      placeholder="Package Name (e.g. Quick Sparks)"
                      className="px-3 py-1.5 rounded-lg border border-zinc-700 bg-zinc-900 text-white font-bold text-sm focus:border-indigo-500 focus:outline-none"
                    />
                    {pkg.popular && (
                      <span className="text-[11px] font-bold px-2 py-0.5 rounded-full bg-pink-500/20 text-pink-400 border border-pink-500/30">
                        Featured
                      </span>
                    )}
                  </div>

                  <div className="flex items-center gap-2">
                    <label className="flex items-center gap-1.5 text-xs text-zinc-400 cursor-pointer select-none px-2.5 py-1 rounded-lg hover:bg-zinc-800/60 transition">
                      <input
                        type="checkbox"
                        checked={Boolean(pkg.popular)}
                        onChange={(e) => handlePackageChange(idx, 'popular', e.target.checked)}
                        className="rounded border-zinc-700 text-pink-500 focus:ring-0"
                      />
                      <Sparkles className="w-3.5 h-3.5 text-pink-400" />
                      Popular / Highlighted
                    </label>

                    <button
                      type="button"
                      onClick={() => handleRemovePackage(idx)}
                      disabled={likePackages.length <= 1}
                      className="p-1.5 rounded-lg text-zinc-500 hover:text-red-400 hover:bg-zinc-800/80 disabled:opacity-30 transition"
                      title="Remove package"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                  <div>
                    <label className="text-xs text-zinc-400 block mb-1 font-medium">Price (₹ INR)</label>
                    <div className="relative">
                      <span className="absolute left-3 top-2 text-zinc-500 text-sm">₹</span>
                      <input
                        type="number"
                        min={0}
                        value={pkg.price}
                        onChange={(e) => handlePackageChange(idx, 'price', parseInt(e.target.value) || 0)}
                        className="w-full pl-7 pr-3 py-1.5 rounded-lg border border-emerald-500/40 bg-zinc-900 text-emerald-300 font-bold text-sm focus:border-emerald-500 focus:outline-none"
                      />
                    </div>
                  </div>

                  <div>
                    <label className="text-xs text-zinc-400 block mb-1 font-medium">Extra Likes / Day</label>
                    <div className="relative">
                      <span className="absolute left-3 top-2 text-pink-500 text-xs">♥</span>
                      <input
                        type="number"
                        min={1}
                        value={pkg.likes}
                        onChange={(e) => handlePackageChange(idx, 'likes', parseInt(e.target.value) || 1)}
                        className="w-full pl-7 pr-3 py-1.5 rounded-lg border border-pink-500/40 bg-zinc-900 text-pink-300 font-bold text-sm focus:border-pink-500 focus:outline-none"
                      />
                    </div>
                  </div>

                  <div>
                    <label className="text-xs text-zinc-400 block mb-1 font-medium">Validity Duration</label>
                    <div className="relative">
                      <input
                        type="number"
                        min={1}
                        value={pkg.durationDays}
                        onChange={(e) => handlePackageChange(idx, 'durationDays', parseInt(e.target.value) || 1)}
                        className="w-full px-3 py-1.5 rounded-lg border border-indigo-500/40 bg-zinc-900 text-indigo-300 font-bold text-sm focus:border-indigo-500 focus:outline-none"
                      />
                      <span className="absolute right-3 top-2 text-zinc-500 text-xs">Days</span>
                    </div>
                  </div>

                  <div>
                    <label className="text-xs text-zinc-400 block mb-1 font-medium">Badge Tag (Optional)</label>
                    <input
                      type="text"
                      placeholder="e.g. Starter Pack, Most Popular 🔥"
                      value={pkg.badge || ''}
                      onChange={(e) => handlePackageChange(idx, 'badge', e.target.value)}
                      className="w-full px-3 py-1.5 rounded-lg border border-zinc-700 bg-zinc-900 text-zinc-200 text-sm focus:border-indigo-500 focus:outline-none"
                    />
                  </div>
                </div>

                <div className="mt-2.5 pt-2 border-t border-zinc-800/60 flex items-center justify-between text-xs text-zinc-400">
                  <span className="text-zinc-500">
                    Preview: <strong className="text-zinc-300">₹{pkg.price}</strong> for <strong className="text-pink-400">+{pkg.likes} likes/day</strong> over <strong className="text-indigo-400">{pkg.durationDays} days</strong>
                  </span>
                  <span className="font-mono text-[11px] text-zinc-600">ID: {pkg.id}</span>
                </div>
              </div>
            ))}
          </div>

          <div className="pt-2 flex justify-end">
            <Button
              type="submit"
              disabled={saving}
              className="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-xl flex items-center gap-2 font-semibold shadow-lg shadow-indigo-600/20"
            >
              <Save className="w-4 h-4" />
              {saving ? 'Saving...' : 'Save All Settings & Packages'}
            </Button>
          </div>
        </div>
      </form>

      {/* Push Notification Diagnostics & Test Panel */}
      <div className="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 shadow-xl space-y-6">
        <div className="flex items-center justify-between border-b border-zinc-800/80 pb-4">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-indigo-500/10 rounded-xl text-indigo-400">
              <Bell className="w-6 h-6" />
            </div>
            <div>
              <h2 className="text-xl font-bold text-white tracking-tight">
                Push Notification System & Diagnostics
              </h2>
              <p className="text-zinc-400 text-sm">
                Verify browser service worker, device registration tokens, and live push delivery to this device.
              </p>
            </div>
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="p-4 rounded-xl bg-zinc-950/60 border border-zinc-800">
            <span className="text-xs text-zinc-400 uppercase font-semibold">Browser Permission</span>
            <div className="mt-1 flex items-center gap-2">
              <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold ${
                permissionState === 'granted'
                  ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                  : permissionState === 'denied'
                  ? 'bg-red-500/20 text-red-400 border border-red-500/30'
                  : 'bg-amber-500/20 text-amber-400 border border-amber-500/30'
              }`}>
                {permissionState.toUpperCase()}
              </span>
              <span className="text-xs text-zinc-400">
                {permissionState === 'granted' ? 'Notifications are permitted' : 'Needs user permission prompt'}
              </span>
            </div>
          </div>

          <div className="p-4 rounded-xl bg-zinc-950/60 border border-zinc-800">
            <span className="text-xs text-zinc-400 uppercase font-semibold">Device FCM Token</span>
            <div className="mt-1 flex items-center gap-2">
              <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold ${
                hasToken
                  ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                  : 'bg-amber-500/20 text-amber-400 border border-amber-500/30'
              }`}>
                {hasToken ? 'REGISTERED' : 'NOT RECORDED'}
              </span>
              <span className="text-xs text-zinc-400">
                {hasToken ? 'FCM token synced in browser storage' : 'Click "Register Device" below'}
              </span>
            </div>
          </div>
        </div>

        {pushResult && (
          <div className={`p-4 rounded-xl text-sm flex items-start gap-3 border ${
            pushResult.type === 'success'
              ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-300'
              : 'bg-red-950/40 border-red-500/40 text-red-300'
          }`}>
            {pushResult.type === 'success' ? (
              <CheckCircle2 className="w-5 h-5 text-emerald-400 shrink-0 mt-0.5" />
            ) : (
              <AlertCircle className="w-5 h-5 text-red-400 shrink-0 mt-0.5" />
            )}
            <span>{pushResult.text}</span>
          </div>
        )}

        <div className="flex flex-wrap items-center gap-3 pt-2">
          <Button
            type="button"
            onClick={handleRegisterDeviceToken}
            disabled={registeringPush}
            variant="outline"
            className="border-indigo-600/40 text-indigo-300 hover:bg-indigo-600/20 rounded-xl flex items-center gap-2"
          >
            {registeringPush ? <Loader2 className="w-4 h-4 animate-spin" /> : <RefreshCw className="w-4 h-4" />}
            {registeringPush ? 'Registering...' : '1. Register / Re-sync Device Token'}
          </Button>

          <Button
            type="button"
            onClick={handleTestPush}
            disabled={testingPush}
            className="bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl flex items-center gap-2 font-medium shadow-lg shadow-indigo-600/20"
          >
            {testingPush ? <Loader2 className="w-4 h-4 animate-spin" /> : <Send className="w-4 h-4" />}
            {testingPush ? 'Sending Test Push...' : '2. Send Test Notification To Device'}
          </Button>
        </div>
      </div>
    </div>
  );
}

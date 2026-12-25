'use client';

import React, { useState, useEffect, useCallback, useRef } from 'react';
import api from '@/lib/api';
import { useLocationStore } from '@/store/useLocationStore';
import { useAuthStore } from '@/store/useAuthStore';
import {
  Coffee,
  Utensils,
  Music,
  Film,
  ShoppingBag,
  Dumbbell,
  Gamepad2,
  Camera,
  Plane,
  Bike,
  BookOpen,
  Compass,
  MapPin,
  Calendar,
  Clock,
  Users,
  User,
  BadgeCheck,
  Search,
  Plus,
  MessageSquare,
  ShieldAlert,
  Check,
  X,
  Send,
  AlertTriangle,
  Edit3,
  Flag,
  Ban,
  Loader2,
  UserPlus,
  RefreshCw,
} from 'lucide-react';

const CATEGORIES = [
  'Coffee',
  'Food outing',
  'Live music',
  'Movie',
  'Shopping',
  'Sports',
  'Gaming',
  'Photography',
  'Travel',
  'Bike ride',
  'Study meetup',
  'Other',
];

const REPORT_REASONS = [
  'Inappropriate content',
  'Suspected scam or spam',
  'Commercial advertisement / paid companionship',
  'Private residential address',
  'Personal contact information shared',
  'Harassment or unsafe behavior',
  'Other',
];

function CategoryIcon({ category, className = 'w-5 h-5' }: { category: string; className?: string }) {
  switch (category) {
    case 'Coffee': return <Coffee className={className} />;
    case 'Food outing': return <Utensils className={className} />;
    case 'Live music': return <Music className={className} />;
    case 'Movie': return <Film className={className} />;
    case 'Shopping': return <ShoppingBag className={className} />;
    case 'Sports': return <Dumbbell className={className} />;
    case 'Gaming': return <Gamepad2 className={className} />;
    case 'Photography': return <Camera className={className} />;
    case 'Travel': return <Plane className={className} />;
    case 'Bike ride': return <Bike className={className} />;
    case 'Study meetup': return <BookOpen className={className} />;
    default: return <Compass className={className} />;
  }
}

function formatDateTime(iso?: string | null) {
  if (!iso) return 'TBD';
  const d = new Date(iso);
  if (isNaN(d.getTime())) return 'TBD';
  return d.toLocaleString('en-IN', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    hour: 'numeric',
    minute: '2-digit',
  });
}

function formatBudget(min?: number | null, max?: number | null) {
  if (min == null && max == null) return null;
  if (min != null && max != null) return `₹${min}–${max} / person`;
  if (min != null) return `From ₹${min} / person`;
  return `Up to ₹${max} / person`;
}

function statusPillClass(status: string) {
  switch (status) {
    case 'open':
    case 'accepted':
    case 'met':
      return 'bg-[#101010] text-[#E6D5BD]';
    case 'full':
    case 'waitlisted':
    case 'pending':
      return 'bg-[#D5360C]/15 text-[#8c2308] border border-[#D5360C]/30';
    case 'completed':
      return 'bg-[#E6D5BD] text-[#101010] border border-[#101010]/25';
    case 'cancelled':
    case 'declined':
    case 'withdrawn':
    case 'expired':
    case 'moderated':
      return 'bg-[#101010]/10 text-[#101010]/70 border border-[#101010]/15';
    default:
      return 'bg-[#101010]/10 text-[#101010]';
  }
}

type MainTab = 'discover' | 'create' | 'my_plans' | 'my_requests' | 'joined';
type MyPlansTab = 'upcoming' | 'full' | 'completed' | 'cancelled' | 'expired';

export default function CustomerPlansPage() {
  const { user } = useAuthStore();
  const selectedCity = useLocationStore((s) => s.selectedCity);

  const [activeTab, setActiveTab] = useState<MainTab>('discover');
  const [banner, setBanner] = useState<{ text: string; type: 'success' | 'error' } | null>(null);

  // Discover state
  const [plans, setPlans] = useState<any[]>([]);
  const [meta, setMeta] = useState({ currentPage: 1, lastPage: 1, total: 0 });
  const [loadingDiscover, setLoadingDiscover] = useState(true);
  const [dateFilter, setDateFilter] = useState('upcoming');
  const [categoryFilter, setCategoryFilter] = useState('all');
  const [meetupTypeFilter, setMeetupTypeFilter] = useState('all');
  const [cityFilter, setCityFilter] = useState(selectedCity || '');
  const [budgetMaxFilter, setBudgetMaxFilter] = useState('');
  const [availableOnly, setAvailableOnly] = useState(false);
  const [searchInput, setSearchInput] = useState('');
  const [searchQuery, setSearchQuery] = useState('');
  const [page, setPage] = useState(1);

  // My plans / requests / joined state
  const [myPlansTab, setMyPlansTab] = useState<MyPlansTab>('upcoming');
  const [myPlans, setMyPlans] = useState<any[]>([]);
  const [loadingMyPlans, setLoadingMyPlans] = useState(false);

  const [myRequests, setMyRequests] = useState<any[]>([]);
  const [loadingMyRequests, setLoadingMyRequests] = useState(false);

  const [joinedPlans, setJoinedPlans] = useState<any[]>([]);
  const [loadingJoined, setLoadingJoined] = useState(false);

  // Linkable events for Create Plan
  const [eventOptions, setEventOptions] = useState<any[]>([]);

  // Create form state
  const [formTitle, setFormTitle] = useState('');
  const [formCategory, setFormCategory] = useState('Coffee');
  const [formDescription, setFormDescription] = useState('');
  const [formCity, setFormCity] = useState(selectedCity || 'Guwahati');
  const [formVenueName, setFormVenueName] = useState('');
  const [formVenueAddress, setFormVenueAddress] = useState('');
  const [formDate, setFormDate] = useState('');
  const [formTime, setFormTime] = useState('17:00');
  const [formMeetupType, setFormMeetupType] = useState<'one_to_one' | 'group'>('group');
  const [formMaxGuests, setFormMaxGuests] = useState(3);
  const [formGenderPref, setFormGenderPref] = useState<'anyone' | 'men' | 'women'>('anyone');
  const [formBudgetMin, setFormBudgetMin] = useState('');
  const [formBudgetMax, setFormBudgetMax] = useState('');
  const [formInstructions, setFormInstructions] = useState('');
  const [formLinkedEventId, setFormLinkedEventId] = useState('');
  const [submittingCreate, setSubmittingCreate] = useState(false);

  // Modals state
  const [joinModalPlan, setJoinModalPlan] = useState<any | null>(null);
  const [introMessage, setIntroMessage] = useState('');
  const [submittingJoin, setSubmittingJoin] = useState(false);

  const [managePlan, setManagePlan] = useState<any | null>(null);
  const [manageRequests, setManageRequests] = useState<any[]>([]);
  const [loadingManage, setLoadingManage] = useState(false);

  const [editPlan, setEditPlan] = useState<any | null>(null);
  const [editTitle, setEditTitle] = useState('');
  const [editDescription, setEditDescription] = useState('');
  const [editVenueName, setEditVenueName] = useState('');
  const [editVenueAddress, setEditVenueAddress] = useState('');
  const [editDate, setEditDate] = useState('');
  const [editTime, setEditTime] = useState('');
  const [editMaxGuests, setEditMaxGuests] = useState(1);
  const [editInstructions, setEditInstructions] = useState('');
  const [submittingEdit, setSubmittingEdit] = useState(false);

  const [attendancePlan, setAttendancePlan] = useState<any | null>(null);
  const [attendanceStatus, setAttendanceStatus] = useState('met');
  const [attendanceNotes, setAttendanceNotes] = useState('');
  const [submittingAttendance, setSubmittingAttendance] = useState(false);

  const [reportPlan, setReportPlan] = useState<any | null>(null);
  const [reportReason, setReportReason] = useState(REPORT_REASONS[0]);
  const [reportDescription, setReportDescription] = useState('');
  const [submittingReport, setSubmittingReport] = useState(false);

  // Plan Chat Modal
  const [chatPlanId, setChatPlanId] = useState<number | null>(null);
  const [chatBanner, setChatBanner] = useState<any | null>(null);
  const [chatMessages, setChatMessages] = useState<any[]>([]);
  const [chatInput, setChatInput] = useState('');
  const [loadingChat, setLoadingChat] = useState(false);
  const [sendingChat, setSendingChat] = useState(false);
  const chatEndRef = useRef<HTMLDivElement>(null);

  const showToast = (text: string, type: 'success' | 'error' = 'success') => {
    setBanner({ text, type });
    setTimeout(() => setBanner(null), 4500);
  };

  // Debounce search
  useEffect(() => {
    const t = setTimeout(() => {
      setSearchQuery(searchInput.trim());
      setPage(1);
    }, 350);
    return () => clearTimeout(t);
  }, [searchInput]);

  // Fetch Discover Plans
  const fetchDiscover = useCallback(async () => {
    setLoadingDiscover(true);
    try {
      const params: any = {
        date_filter: dateFilter,
        page,
        per_page: 12,
      };
      if (categoryFilter !== 'all') params.category = categoryFilter;
      if (meetupTypeFilter !== 'all') params.meetup_type = meetupTypeFilter;
      if (cityFilter.trim()) params.city = cityFilter.trim();
      if (budgetMaxFilter.trim()) params.budget_max = Number(budgetMaxFilter);
      if (availableOnly) params.available_only = 1;
      if (searchQuery) params.search = searchQuery;

      const res = await api.get('/plans', { params });
      setPlans(res.data?.data || []);
      setMeta(res.data?.meta || { currentPage: 1, lastPage: 1, total: 0 });
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Failed to load plans.', 'error');
    } finally {
      setLoadingDiscover(false);
    }
  }, [dateFilter, categoryFilter, meetupTypeFilter, cityFilter, budgetMaxFilter, availableOnly, searchQuery, page]);

  const fetchMyPlans = useCallback(async () => {
    setLoadingMyPlans(true);
    try {
      const res = await api.get('/plans/my-plans', { params: { tab: myPlansTab } });
      setMyPlans(res.data?.data || []);
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Failed to load your plans.', 'error');
    } finally {
      setLoadingMyPlans(false);
    }
  }, [myPlansTab]);

  const fetchMyRequests = useCallback(async () => {
    setLoadingMyRequests(true);
    try {
      const res = await api.get('/plans/my-requests');
      setMyRequests(res.data?.data || []);
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Failed to load your requests.', 'error');
    } finally {
      setLoadingMyRequests(false);
    }
  }, []);

  const fetchJoined = useCallback(async () => {
    setLoadingJoined(true);
    try {
      const res = await api.get('/plans/joined');
      setJoinedPlans(res.data?.data || []);
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Failed to load joined plans.', 'error');
    } finally {
      setLoadingJoined(false);
    }
  }, []);

  useEffect(() => {
    if (activeTab === 'discover') fetchDiscover();
    if (activeTab === 'my_plans') fetchMyPlans();
    if (activeTab === 'my_requests') fetchMyRequests();
    if (activeTab === 'joined') fetchJoined();
    if (activeTab === 'create' && eventOptions.length === 0) {
      api.get('/plans/events/options').then((r) => setEventOptions(r.data?.data || [])).catch(() => {});
    }
  }, [activeTab, fetchDiscover, fetchMyPlans, fetchMyRequests, fetchJoined, eventOptions.length]);

  // Poll Plan Chat only while drawer is open and tab visible
  const fetchChatMessages = useCallback(async (planId: number, silent = false) => {
    if (!silent) setLoadingChat(true);
    try {
      const res = await api.get(`/plans/${planId}/messages`);
      setChatBanner(res.data?.planBanner || null);
      setChatMessages(res.data?.messages || []);
    } catch (err: any) {
      if (!silent) showToast(err.response?.data?.message || 'Unable to open plan chat.', 'error');
    } finally {
      if (!silent) setLoadingChat(false);
    }
  }, []);

  useEffect(() => {
    if (!chatPlanId) return;
    fetchChatMessages(chatPlanId);
    const interval = setInterval(() => {
      if (typeof document !== 'undefined' && !document.hidden) {
        fetchChatMessages(chatPlanId, true);
      }
    }, 4000);
    return () => clearInterval(interval);
  }, [chatPlanId, fetchChatMessages]);

  useEffect(() => {
    chatEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [chatMessages.length]);

  // Actions
  const handleCreatePlan = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formDate || !formTime) {
      showToast('Please select a date and time.', 'error');
      return;
    }
    const scheduledIso = new Date(`${formDate}T${formTime}:00`).toISOString();
    setSubmittingCreate(true);
    try {
      await api.post('/plans', {
        title: formTitle.trim(),
        category: formCategory,
        description: formDescription.trim(),
        city: formCity.trim(),
        venueName: formVenueName.trim(),
        publicVenueAddress: formVenueAddress.trim(),
        scheduledAt: scheduledIso,
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'Asia/Kolkata',
        meetupType: formMeetupType,
        maxGuests: formMeetupType === 'one_to_one' ? 1 : Number(formMaxGuests),
        genderPreference: formGenderPref,
        estimatedBudgetMin: formBudgetMin ? Number(formBudgetMin) : null,
        estimatedBudgetMax: formBudgetMax ? Number(formBudgetMax) : null,
        additionalInstructions: formInstructions.trim() || null,
        linkedEventId: formLinkedEventId ? Number(formLinkedEventId) : null,
      });
      showToast('Your outing plan is now live!');
      setFormTitle('');
      setFormDescription('');
      setFormVenueName('');
      setFormVenueAddress('');
      setFormInstructions('');
      setFormBudgetMin('');
      setFormBudgetMax('');
      setFormLinkedEventId('');
      setActiveTab('my_plans');
      setMyPlansTab('upcoming');
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not create plan.', 'error');
    } finally {
      setSubmittingCreate(false);
    }
  };

  const handleRequestJoin = async () => {
    if (!joinModalPlan) return;
    setSubmittingJoin(true);
    try {
      await api.post(`/plans/${joinModalPlan.id}/requests`, {
        introductoryMessage: introMessage.trim() || undefined,
      });
      showToast('Request sent to the host!');
      setJoinModalPlan(null);
      setIntroMessage('');
      fetchDiscover();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not send join request.', 'error');
    } finally {
      setSubmittingJoin(false);
    }
  };

  const handleWithdrawRequest = async (planId: number, requestId: number) => {
    if (!confirm('Withdraw this join request?')) return;
    try {
      await api.post(`/plans/${planId}/requests/${requestId}/withdraw`);
      showToast('Request withdrawn.');
      if (activeTab === 'my_requests') fetchMyRequests();
      if (activeTab === 'discover') fetchDiscover();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not withdraw request.', 'error');
    }
  };

  const openManageRequests = async (plan: any) => {
    setManagePlan(plan);
    setLoadingManage(true);
    try {
      const res = await api.get(`/plans/${plan.id}/requests`);
      setManageRequests(res.data?.data || []);
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Failed to load requests.', 'error');
    } finally {
      setLoadingManage(false);
    }
  };

  const handleRequestDecision = async (planId: number, requestId: number, action: 'accept' | 'decline' | 'waitlist') => {
    try {
      const res = await api.post(`/plans/${planId}/requests/${requestId}/${action}`);
      showToast(res.data?.message || `Request ${action}ed.`);
      if (managePlan) await openManageRequests(managePlan);
      fetchMyPlans();
    } catch (err: any) {
      showToast(err.response?.data?.message || `Could not ${action} request.`, 'error');
    }
  };

  const openEditModal = (plan: any) => {
    setEditPlan(plan);
    setEditTitle(plan.title);
    setEditDescription(plan.description);
    setEditVenueName(plan.venueName);
    setEditVenueAddress(plan.publicVenueAddress);
    if (plan.scheduledAt) {
      const d = new Date(plan.scheduledAt);
      setEditDate(d.toISOString().slice(0, 10));
      setEditTime(d.toTimeString().slice(0, 5));
    }
    setEditMaxGuests(plan.maxGuests);
    setEditInstructions(plan.additionalInstructions || '');
  };

  const handleSaveEdit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editPlan) return;
    setSubmittingEdit(true);
    try {
      await api.patch(`/plans/${editPlan.id}`, {
        title: editTitle.trim(),
        description: editDescription.trim(),
        venueName: editVenueName.trim(),
        publicVenueAddress: editVenueAddress.trim(),
        scheduledAt: new Date(`${editDate}T${editTime}:00`).toISOString(),
        maxGuests: Number(editMaxGuests),
        additionalInstructions: editInstructions.trim() || null,
      });
      showToast('Plan updated. Accepted participants will be notified if time or venue changed.');
      setEditPlan(null);
      fetchMyPlans();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not update plan.', 'error');
    } finally {
      setSubmittingEdit(false);
    }
  };

  const handleCancelPlan = async (planId: number) => {
    if (!confirm('Cancel this plan? All pending and accepted participants will be notified.')) return;
    try {
      await api.post(`/plans/${planId}/cancel`);
      showToast('Plan cancelled.');
      fetchMyPlans();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not cancel plan.', 'error');
    }
  };

  const handleCompletePlan = async (planId: number) => {
    if (!confirm('Mark this meetup as completed and ask participants to confirm attendance?')) return;
    try {
      await api.post(`/plans/${planId}/complete`);
      showToast('Plan marked completed.');
      fetchMyPlans();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not mark plan completed.', 'error');
    }
  };

  const handleLeavePlan = async (planId: number) => {
    if (!confirm('Cancel your participation? Your slot will be released and chat access removed.')) return;
    try {
      await api.post(`/plans/${planId}/leave`);
      showToast('You have left the plan.');
      fetchJoined();
      fetchMyRequests();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not leave plan.', 'error');
    }
  };

  const handleReconfirm = async (planId: number) => {
    try {
      await api.post(`/plans/${planId}/reconfirm`);
      showToast('Attendance reconfirmed.');
      fetchJoined();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not reconfirm.', 'error');
    }
  };

  const handleConfirmAttendance = async () => {
    if (!attendancePlan) return;
    setSubmittingAttendance(true);
    try {
      await api.post(`/plans/${attendancePlan.id}/attendance`, {
        attendanceStatus,
        notes: attendanceNotes.trim() || undefined,
      });
      showToast('Attendance recorded.');
      setAttendancePlan(null);
      setAttendanceNotes('');
      if (activeTab === 'joined') fetchJoined();
      if (activeTab === 'my_plans') fetchMyPlans();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not record attendance.', 'error');
    } finally {
      setSubmittingAttendance(false);
    }
  };

  const handleConnect = async (planId: number, targetUserId: number) => {
    try {
      const res = await api.post(`/plans/${planId}/connect`, { targetUserId });
      showToast(res.data?.message || 'Connection request sent.');
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not send connection request.', 'error');
    }
  };

  const handleSubmitReport = async () => {
    if (!reportPlan) return;
    setSubmittingReport(true);
    try {
      await api.post(`/plans/${reportPlan.id}/report`, {
        reason: reportReason,
        description: reportDescription.trim() || undefined,
      });
      showToast('Report submitted for moderation review.');
      setReportPlan(null);
      setReportDescription('');
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not submit report.', 'error');
    } finally {
      setSubmittingReport(false);
    }
  };

  const handleBlockCreator = async (userId: number) => {
    if (!confirm('Block this user? You will no longer see their plans or requests.')) return;
    try {
      await api.post(`/plans/block/${userId}`);
      showToast('User blocked.');
      fetchDiscover();
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not block user.', 'error');
    }
  };

  const handleSendChat = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!chatPlanId || !chatInput.trim()) return;
    setSendingChat(true);
    try {
      const res = await api.post(`/plans/${chatPlanId}/messages`, { content: chatInput.trim() });
      setChatMessages((prev) => [...prev, res.data]);
      setChatInput('');
    } catch (err: any) {
      showToast(err.response?.data?.message || 'Could not send message.', 'error');
    } finally {
      setSendingChat(false);
    }
  };

  const minDateStr = new Date().toISOString().slice(0, 10);

  return (
    <div className="max-w-6xl mx-auto space-y-6 pb-16">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-[#101010]/15 pb-5">
        <div>
          <h1 className="text-3xl font-extrabold text-[#101010] tracking-tight">Who&apos;s Going Out?</h1>
          <p className="text-sm text-[#101010]/70 mt-1">
            Discover plans, find company and experience your city together.
          </p>
        </div>
        <button
          onClick={() => setActiveTab('create')}
          className="inline-flex items-center justify-center gap-2 rounded-xl bg-[#D5360C] hover:bg-[#b92d09] text-[#F4EAD9] px-5 py-2.5 text-sm font-bold shadow-sm transition cursor-pointer shrink-0"
        >
          <Plus className="w-4 h-4" />
          Create a Plan
        </button>
      </div>

      {/* Inline Toast Banner */}
      {banner && (
        <div
          className={`rounded-xl px-4 py-3 text-sm font-semibold border flex items-center justify-between ${
            banner.type === 'success'
              ? 'bg-[#101010] text-[#E6D5BD] border-[#101010]'
              : 'bg-[#D5360C] text-[#F4EAD9] border-[#8c2308]'
          }`}
        >
          <span>{banner.text}</span>
          <button onClick={() => setBanner(null)} className="ml-3 opacity-80 hover:opacity-100">
            <X className="w-4 h-4" />
          </button>
        </div>
      )}

      {/* Navigation Tabs */}
      <div className="flex flex-wrap gap-2">
        {[
          { id: 'discover', label: 'Discover Plans' },
          { id: 'create', label: 'Create Plan' },
          { id: 'my_plans', label: 'My Plans' },
          { id: 'my_requests', label: 'My Requests' },
          { id: 'joined', label: 'Joined Plans' },
        ].map((tab) => (
          <button
            key={tab.id}
            onClick={() => setActiveTab(tab.id as MainTab)}
            className={`px-4 py-2 rounded-xl text-sm font-bold transition cursor-pointer ${
              activeTab === tab.id
                ? 'bg-[#101010] text-[#E6D5BD] shadow-sm'
                : 'bg-[#F4EAD9] text-[#101010] border border-[#101010]/15 hover:border-[#101010]/40'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {/* ================= DISCOVER PLANS ================= */}
      {activeTab === 'discover' && (
        <div className="space-y-5">
          {/* Safety Notice */}
          <div className="rounded-xl bg-[#F4EAD9] border border-[#101010]/15 px-4 py-3 flex items-start gap-3 text-xs text-[#101010]/80">
            <ShieldAlert className="w-4 h-4 text-[#D5360C] shrink-0 mt-0.5" />
            <span>
              <strong>Activity-first &amp; public venues only:</strong> No profile photos, no phone numbers, and no private addresses. Always meet in public places and let a friend know your plan.
            </span>
          </div>

          {/* Filter Bar */}
          <div className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-4 space-y-3">
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
              <div className="relative lg:col-span-2">
                <Search className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[#101010]/50" />
                <input
                  type="text"
                  value={searchInput}
                  onChange={(e) => setSearchInput(e.target.value)}
                  placeholder="Search title or venue..."
                  className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/15 pl-9 pr-3 py-2 text-sm text-[#101010] focus:outline-none focus:border-[#D5360C]"
                />
              </div>

              <input
                type="text"
                value={cityFilter}
                onChange={(e) => { setCityFilter(e.target.value); setPage(1); }}
                placeholder="City (e.g. Guwahati)"
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/15 px-3 py-2 text-sm text-[#101010] focus:outline-none focus:border-[#D5360C]"
              />

              <select
                value={categoryFilter}
                onChange={(e) => { setCategoryFilter(e.target.value); setPage(1); }}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/15 px-3 py-2 text-sm text-[#101010] focus:outline-none focus:border-[#D5360C]"
              >
                <option value="all">All Categories</option>
                {CATEGORIES.map((c) => (
                  <option key={c} value={c}>{c}</option>
                ))}
              </select>

              <select
                value={meetupTypeFilter}
                onChange={(e) => { setMeetupTypeFilter(e.target.value); setPage(1); }}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/15 px-3 py-2 text-sm text-[#101010] focus:outline-none focus:border-[#D5360C]"
              >
                <option value="all">Any Meetup Type</option>
                <option value="one_to_one">One-to-one</option>
                <option value="group">Group</option>
              </select>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
              <div className="flex flex-wrap items-center gap-2">
                {[
                  { id: 'upcoming', label: 'Upcoming' },
                  { id: 'today', label: 'Today' },
                  { id: 'tomorrow', label: 'Tomorrow' },
                  { id: 'weekend', label: 'This Weekend' },
                ].map((df) => (
                  <button
                    key={df.id}
                    onClick={() => { setDateFilter(df.id); setPage(1); }}
                    className={`px-3 py-1 rounded-full text-xs font-bold transition cursor-pointer ${
                      dateFilter === df.id
                        ? 'bg-[#D5360C] text-[#F4EAD9]'
                        : 'bg-[#E6D5BD] text-[#101010]/80 hover:bg-[#101010]/10'
                    }`}
                  >
                    {df.label}
                  </button>
                ))}
              </div>

              <div className="flex flex-wrap items-center gap-3">
                <input
                  type="number"
                  min={0}
                  value={budgetMaxFilter}
                  onChange={(e) => { setBudgetMaxFilter(e.target.value); setPage(1); }}
                  placeholder="Max ₹ budget"
                  className="w-28 rounded-lg bg-[#E6D5BD] border border-[#101010]/15 px-2.5 py-1 text-xs text-[#101010]"
                />
                <label className="flex items-center gap-1.5 text-xs font-semibold text-[#101010] cursor-pointer">
                  <input
                    type="checkbox"
                    checked={availableOnly}
                    onChange={(e) => { setAvailableOnly(e.target.checked); setPage(1); }}
                    className="accent-[#D5360C]"
                  />
                  Available slots only
                </label>
              </div>
            </div>
          </div>

          {/* Plans Grid */}
          {loadingDiscover ? (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              {[1, 2, 3, 4, 5, 6].map((i) => (
                <div key={i} className="h-64 rounded-2xl bg-[#F4EAD9] border border-[#101010]/10 animate-pulse p-5" />
              ))}
            </div>
          ) : plans.length === 0 ? (
            <div className="rounded-2xl bg-[#F4EAD9] border border-dashed border-[#101010]/25 p-12 text-center space-y-3">
              <Compass className="w-10 h-10 mx-auto text-[#D5360C]" />
              <p className="text-base font-bold text-[#101010]">
                No upcoming plans in your city yet. Create a plan and invite others to join.
              </p>
              <button
                onClick={() => setActiveTab('create')}
                className="inline-flex items-center gap-2 rounded-xl bg-[#101010] text-[#E6D5BD] px-4 py-2 text-xs font-bold hover:bg-[#D5360C] transition cursor-pointer"
              >
                <Plus className="w-4 h-4" /> Create a Plan
              </button>
            </div>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              {plans.map((plan) => {
                const budget = formatBudget(plan.estimatedBudgetMin, plan.estimatedBudgetMax);
                const myReq = plan.myRequest;
                return (
                  <div
                    key={plan.id}
                    className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-5 flex flex-col justify-between gap-4 hover:border-[#D5360C]/60 transition shadow-sm"
                  >
                    <div className="space-y-3">
                      <div className="flex items-start justify-between gap-2">
                        <div className="flex items-center gap-2.5 min-w-0">
                          <div className="w-10 h-10 rounded-xl bg-[#101010] text-[#E6D5BD] flex items-center justify-center shrink-0">
                            <CategoryIcon category={plan.category} className="w-5 h-5" />
                          </div>
                          <div className="min-w-0">
                            <span className="text-[11px] font-bold uppercase tracking-wider text-[#D5360C] block">
                              {plan.category}
                            </span>
                            <h3 className="text-base font-extrabold text-[#101010] leading-snug line-clamp-2">
                              {plan.title}
                            </h3>
                          </div>
                        </div>
                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 ${statusPillClass(plan.status)}`}>
                          {plan.status}
                        </span>
                      </div>

                      <p className="text-xs text-[#101010]/75 line-clamp-2 leading-relaxed">
                        {plan.description}
                      </p>

                      <div className="space-y-1.5 text-xs text-[#101010]/85 pt-1">
                        <div className="flex items-center gap-2">
                          <MapPin className="w-3.5 h-3.5 text-[#D5360C] shrink-0" />
                          <span className="truncate font-medium">{plan.venueName}, {plan.city}</span>
                        </div>
                        <div className="flex items-center gap-2">
                          <Calendar className="w-3.5 h-3.5 text-[#D5360C] shrink-0" />
                          <span>{formatDateTime(plan.scheduledAt)}</span>
                        </div>
                        <div className="flex items-center gap-2">
                          {plan.meetupType === 'one_to_one' ? (
                            <User className="w-3.5 h-3.5 text-[#D5360C] shrink-0" />
                          ) : (
                            <Users className="w-3.5 h-3.5 text-[#D5360C] shrink-0" />
                          )}
                          <span>
                            {plan.meetupType === 'one_to_one' ? 'One-to-one' : 'Group'} ·{' '}
                            <strong>{plan.acceptedCount}/{plan.maxGuests}</strong> joined ({plan.remainingSlots} left)
                          </span>
                        </div>
                        {budget && (
                          <div className="text-[11px] font-semibold text-[#8c2308]">
                            Est. {budget}
                          </div>
                        )}
                      </div>

                      {/* Anonymous Host */}
                      <div className="flex items-center justify-between pt-2 border-t border-[#101010]/10 text-[11px]">
                        <div className="flex items-center gap-1.5 text-[#101010]/75">
                          <span className="font-bold text-[#101010]">@{plan.creator?.username}</span>
                          {plan.creator?.isVerified && (
                            <BadgeCheck className="w-3.5 h-3.5 text-[#D5360C]" />
                          )}
                        </div>
                        {!plan.isCreator && (
                          <div className="flex items-center gap-1">
                            <button
                              onClick={() => setReportPlan(plan)}
                              title="Report plan"
                              className="p-1 text-[#101010]/50 hover:text-[#D5360C] cursor-pointer"
                            >
                              <Flag className="w-3.5 h-3.5" />
                            </button>
                            <button
                              onClick={() => plan.creator?.id && handleBlockCreator(plan.creator.id)}
                              title="Block host"
                              className="p-1 text-[#101010]/50 hover:text-[#D5360C] cursor-pointer"
                            >
                              <Ban className="w-3.5 h-3.5" />
                            </button>
                          </div>
                        )}
                      </div>
                    </div>

                    {/* Card CTA */}
                    <div className="flex gap-2">
                      {plan.isCreator ? (
                        <button
                          onClick={() => { setActiveTab('my_plans'); openManageRequests(plan); }}
                          className="flex-1 rounded-xl bg-[#101010] text-[#E6D5BD] py-2 text-xs font-bold hover:bg-[#D5360C] transition cursor-pointer"
                        >
                          Manage Requests
                        </button>
                      ) : myReq?.status === 'accepted' ? (
                        <button
                          onClick={() => setChatPlanId(plan.id)}
                          className="flex-1 rounded-xl bg-[#D5360C] text-[#F4EAD9] py-2 text-xs font-bold flex items-center justify-center gap-1.5 hover:bg-[#b92d09] transition cursor-pointer"
                        >
                          <MessageSquare className="w-3.5 h-3.5" /> Open Chat
                        </button>
                      ) : myReq?.status === 'pending' ? (
                        <button
                          onClick={() => handleWithdrawRequest(plan.id, myReq.id)}
                          className="flex-1 rounded-xl bg-[#101010]/10 text-[#101010] py-2 text-xs font-bold border border-[#101010]/20 hover:bg-[#101010]/20 transition cursor-pointer"
                        >
                          Request Sent (Withdraw)
                        </button>
                      ) : myReq?.status === 'waitlisted' ? (
                        <span className="flex-1 rounded-xl bg-[#D5360C]/15 text-[#8c2308] py-2 text-xs font-bold text-center">
                          Waitlisted
                        </span>
                      ) : myReq?.status === 'declined' ? (
                        <span className="flex-1 rounded-xl bg-[#101010]/10 text-[#101010]/60 py-2 text-xs font-bold text-center">
                          Declined
                        </span>
                      ) : plan.status === 'full' ? (
                        <span className="flex-1 rounded-xl bg-[#101010]/10 text-[#101010]/60 py-2 text-xs font-bold text-center">
                          Plan Full
                        </span>
                      ) : (
                        <button
                          onClick={() => { setJoinModalPlan(plan); setIntroMessage(''); }}
                          className="flex-1 rounded-xl bg-[#D5360C] text-[#F4EAD9] py-2 text-xs font-bold hover:bg-[#b92d09] transition cursor-pointer"
                        >
                          Request to Join
                        </button>
                      )}
                    </div>
                  </div>
                );
              })}
            </div>
          )}

          {/* Pagination */}
          {meta.lastPage > 1 && (
            <div className="flex items-center justify-center gap-3 pt-2">
              <button
                disabled={meta.currentPage <= 1}
                onClick={() => setPage((p) => Math.max(1, p - 1))}
                className="px-4 py-1.5 rounded-lg bg-[#F4EAD9] border border-[#101010]/20 text-xs font-bold text-[#101010] disabled:opacity-40 cursor-pointer"
              >
                Previous
              </button>
              <span className="text-xs font-semibold text-[#101010]">
                Page {meta.currentPage} of {meta.lastPage} ({meta.total} plans)
              </span>
              <button
                disabled={meta.currentPage >= meta.lastPage}
                onClick={() => setPage((p) => Math.min(meta.lastPage, p + 1))}
                className="px-4 py-1.5 rounded-lg bg-[#F4EAD9] border border-[#101010]/20 text-xs font-bold text-[#101010] disabled:opacity-40 cursor-pointer"
              >
                Next
              </button>
            </div>
          )}
        </div>
      )}

      {/* ================= CREATE PLAN ================= */}
      {activeTab === 'create' && (
        <form onSubmit={handleCreatePlan} className="max-w-3xl rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-6 space-y-5 shadow-sm">
          <div>
            <h2 className="text-xl font-extrabold text-[#101010]">Create an Outing Plan</h2>
            <p className="text-xs text-[#101010]/70 mt-1">
              Text-based public meetups only. No photos, videos, phone numbers, or residential addresses.
            </p>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="sm:col-span-2">
              <label className="text-xs font-bold text-[#101010] block mb-1">Activity Title *</label>
              <input
                required
                minLength={4}
                maxLength={140}
                value={formTitle}
                onChange={(e) => setFormTitle(e.target.value)}
                placeholder="e.g. Going out for coffee this evening"
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Activity Category *</label>
              <select
                value={formCategory}
                onChange={(e) => setFormCategory(e.target.value)}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              >
                {CATEGORIES.map((c) => <option key={c} value={c}>{c}</option>)}
              </select>
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">City *</label>
              <input
                required
                value={formCity}
                onChange={(e) => setFormCity(e.target.value)}
                placeholder="Guwahati"
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Public Venue Name *</label>
              <input
                required
                value={formVenueName}
                onChange={(e) => setFormVenueName(e.target.value)}
                placeholder="e.g. ABC Café"
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Public Venue Area / Address *</label>
              <input
                required
                value={formVenueAddress}
                onChange={(e) => setFormVenueAddress(e.target.value)}
                placeholder="e.g. GS Road, near Bhangagarh"
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Meeting Date *</label>
              <input
                required
                type="date"
                min={minDateStr}
                value={formDate}
                onChange={(e) => setFormDate(e.target.value)}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Meeting Time *</label>
              <input
                required
                type="time"
                value={formTime}
                onChange={(e) => setFormTime(e.target.value)}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Meetup Type *</label>
              <select
                value={formMeetupType}
                onChange={(e) => {
                  const t = e.target.value as 'one_to_one' | 'group';
                  setFormMeetupType(t);
                  if (t === 'one_to_one') setFormMaxGuests(1);
                }}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              >
                <option value="one_to_one">One-to-one (1 guest)</option>
                <option value="group">Group (up to 10 guests)</option>
              </select>
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Maximum Guests (1–10) *</label>
              <input
                type="number"
                min={1}
                max={10}
                disabled={formMeetupType === 'one_to_one'}
                value={formMeetupType === 'one_to_one' ? 1 : formMaxGuests}
                onChange={(e) => setFormMaxGuests(Math.min(10, Math.max(1, Number(e.target.value) || 1)))}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010] disabled:opacity-60"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Est. Expense Min (₹)</label>
              <input
                type="number"
                min={0}
                value={formBudgetMin}
                onChange={(e) => setFormBudgetMin(e.target.value)}
                placeholder="150"
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Est. Expense Max (₹)</label>
              <input
                type="number"
                min={0}
                value={formBudgetMax}
                onChange={(e) => setFormBudgetMax(e.target.value)}
                placeholder="250"
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Gender Preference (Optional)</label>
              <select
                value={formGenderPref}
                onChange={(e) => setFormGenderPref(e.target.value as any)}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              >
                <option value="anyone">Anyone</option>
                <option value="men">Men</option>
                <option value="women">Women</option>
              </select>
            </div>

            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Link StageLink Event (Optional)</label>
              <select
                value={formLinkedEventId}
                onChange={(e) => setFormLinkedEventId(e.target.value)}
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              >
                <option value="">None</option>
                {eventOptions.map((ev) => (
                  <option key={ev.id} value={ev.id}>{ev.title} ({ev.date})</option>
                ))}
              </select>
            </div>

            <div className="sm:col-span-2">
              <label className="text-xs font-bold text-[#101010] block mb-1">Description *</label>
              <textarea
                required
                minLength={10}
                maxLength={1500}
                rows={3}
                value={formDescription}
                onChange={(e) => setFormDescription(e.target.value)}
                placeholder="Looking for some company for an evening coffee and casual conversation."
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>

            <div className="sm:col-span-2">
              <label className="text-xs font-bold text-[#101010] block mb-1">Additional Instructions (Optional)</label>
              <textarea
                maxLength={800}
                rows={2}
                value={formInstructions}
                onChange={(e) => setFormInstructions(e.target.value)}
                placeholder="Where to meet inside the venue, dress code, etc."
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>
          </div>

          <div className="flex justify-end gap-3 pt-2">
            <button
              type="button"
              onClick={() => setActiveTab('discover')}
              className="px-4 py-2 rounded-xl border border-[#101010]/20 text-sm font-semibold text-[#101010] cursor-pointer"
            >
              Cancel
            </button>
            <button
              type="submit"
              disabled={submittingCreate}
              className="px-6 py-2 rounded-xl bg-[#D5360C] hover:bg-[#b92d09] text-[#F4EAD9] text-sm font-bold disabled:opacity-60 flex items-center gap-2 cursor-pointer"
            >
              {submittingCreate && <Loader2 className="w-4 h-4 animate-spin" />}
              Publish Plan
            </button>
          </div>
        </form>
      )}

      {/* ================= MY PLANS ================= */}
      {activeTab === 'my_plans' && (
        <div className="space-y-4">
          <div className="flex flex-wrap gap-2">
            {(['upcoming', 'full', 'completed', 'cancelled', 'expired'] as MyPlansTab[]).map((t) => (
              <button
                key={t}
                onClick={() => setMyPlansTab(t)}
                className={`px-3.5 py-1.5 rounded-full text-xs font-bold capitalize cursor-pointer ${
                  myPlansTab === t
                    ? 'bg-[#D5360C] text-[#F4EAD9]'
                    : 'bg-[#F4EAD9] text-[#101010] border border-[#101010]/15'
                }`}
              >
                {t}
              </button>
            ))}
          </div>

          {loadingMyPlans ? (
            <div className="flex justify-center p-12"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
          ) : myPlans.length === 0 ? (
            <div className="rounded-2xl bg-[#F4EAD9] border border-dashed border-[#101010]/20 p-10 text-center text-sm text-[#101010]/70">
              No {myPlansTab} plans found.
            </div>
          ) : (
            <div className="space-y-4">
              {myPlans.map((plan) => (
                <div key={plan.id} className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-5 space-y-4">
                  <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div className="flex items-start gap-3">
                      <div className="w-10 h-10 rounded-xl bg-[#101010] text-[#E6D5BD] flex items-center justify-center shrink-0">
                        <CategoryIcon category={plan.category} className="w-5 h-5" />
                      </div>
                      <div>
                        <div className="flex items-center gap-2 flex-wrap">
                          <h3 className="text-base font-extrabold text-[#101010]">{plan.title}</h3>
                          <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${statusPillClass(plan.status)}`}>
                            {plan.status}
                          </span>
                        </div>
                        <p className="text-xs text-[#101010]/75 mt-1">
                          {plan.venueName}, {plan.city} · {formatDateTime(plan.scheduledAt)} ·{' '}
                          <strong>{plan.acceptedCount}/{plan.maxGuests}</strong> accepted ·{' '}
                          <span className="text-[#8c2308] font-semibold">{plan.pendingRequestsCount || 0} pending</span>
                        </p>
                      </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                      <button
                        onClick={() => openManageRequests(plan)}
                        className="px-3 py-1.5 rounded-lg bg-[#101010] text-[#E6D5BD] text-xs font-bold cursor-pointer hover:bg-[#D5360C]"
                      >
                        Manage Requests
                      </button>
                      {plan.canOpenChat && (
                        <button
                          onClick={() => setChatPlanId(plan.id)}
                          className="px-3 py-1.5 rounded-lg bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer flex items-center gap-1"
                        >
                          <MessageSquare className="w-3.5 h-3.5" /> Open Chat
                        </button>
                      )}
                      {['open', 'full'].includes(plan.status) && (
                        <>
                          <button
                            onClick={() => openEditModal(plan)}
                            className="px-3 py-1.5 rounded-lg border border-[#101010]/20 text-[#101010] text-xs font-bold cursor-pointer flex items-center gap-1"
                          >
                            <Edit3 className="w-3.5 h-3.5" /> Edit
                          </button>
                          <button
                            onClick={() => handleCompletePlan(plan.id)}
                            className="px-3 py-1.5 rounded-lg border border-[#101010]/20 text-[#101010] text-xs font-bold cursor-pointer"
                          >
                            Mark Completed
                          </button>
                          <button
                            onClick={() => handleCancelPlan(plan.id)}
                            className="px-3 py-1.5 rounded-lg border border-[#D5360C]/40 text-[#8c2308] text-xs font-bold cursor-pointer"
                          >
                            Cancel
                          </button>
                        </>
                      )}
                      {plan.status === 'completed' && (
                        <button
                          onClick={() => { setAttendancePlan(plan); setAttendanceStatus('met'); }}
                          className="px-3 py-1.5 rounded-lg bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer"
                        >
                          Confirm Attendance
                        </button>
                      )}
                    </div>
                  </div>

                  {/* Accepted Participants */}
                  {plan.acceptedParticipants?.length > 0 && (
                    <div className="pt-3 border-t border-[#101010]/10">
                      <p className="text-[11px] font-bold uppercase text-[#101010]/60 mb-2">Accepted Participants</p>
                      <div className="flex flex-wrap gap-2">
                        {plan.acceptedParticipants.map((ap: any) => (
                          <div key={ap.requestId} className="inline-flex items-center gap-2 rounded-full bg-[#E6D5BD] border border-[#101010]/15 px-3 py-1 text-xs">
                            <span className="font-bold text-[#101010]">@{ap.user?.username}</span>
                            {ap.user?.isVerified && <BadgeCheck className="w-3.5 h-3.5 text-[#D5360C]" />}
                            {plan.status === 'completed' && ap.user?.id && (
                              <button
                                onClick={() => handleConnect(plan.id, ap.user.id)}
                                className="text-[10px] font-bold text-[#D5360C] hover:underline flex items-center gap-0.5 cursor-pointer"
                              >
                                <UserPlus className="w-3 h-3" /> Connect
                              </button>
                            )}
                          </div>
                        ))}
                      </div>
                    </div>
                  )}
                </div>
              ))}
            </div>
          )}
        </div>
      )}

      {/* ================= MY REQUESTS ================= */}
      {activeTab === 'my_requests' && (
        <div className="space-y-3">
          {loadingMyRequests ? (
            <div className="flex justify-center p-12"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
          ) : myRequests.length === 0 ? (
            <div className="rounded-2xl bg-[#F4EAD9] border border-dashed border-[#101010]/20 p-10 text-center text-sm text-[#101010]/70">
              You haven&apos;t sent any join requests yet.
            </div>
          ) : (
            myRequests.map((req) => (
              <div key={req.id} className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div className="space-y-1">
                  <div className="flex items-center gap-2 flex-wrap">
                    <h3 className="text-sm font-extrabold text-[#101010]">{req.plan?.title}</h3>
                    <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${statusPillClass(req.status)}`}>
                      {req.status}
                    </span>
                  </div>
                  <p className="text-xs text-[#101010]/70">
                    {req.plan?.venueName}, {req.plan?.city} · {formatDateTime(req.plan?.scheduledAt)} · Host @{req.plan?.creator?.username}
                  </p>
                  {req.introductoryMessage && (
                    <p className="text-xs italic text-[#101010]/70">&ldquo;{req.introductoryMessage}&rdquo;</p>
                  )}
                </div>
                <div className="flex gap-2">
                  {req.status === 'accepted' && req.plan?.canOpenChat && (
                    <button
                      onClick={() => setChatPlanId(req.plan.id)}
                      className="px-3 py-1.5 rounded-lg bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer flex items-center gap-1"
                    >
                      <MessageSquare className="w-3.5 h-3.5" /> Open Chat
                    </button>
                  )}
                  {req.status === 'accepted' && (
                    <button
                      onClick={() => handleLeavePlan(req.plan.id)}
                      className="px-3 py-1.5 rounded-lg border border-[#D5360C]/40 text-[#8c2308] text-xs font-bold cursor-pointer"
                    >
                      Cancel Participation
                    </button>
                  )}
                  {['pending', 'waitlisted'].includes(req.status) && (
                    <button
                      onClick={() => handleWithdrawRequest(req.plan.id, req.id)}
                      className="px-3 py-1.5 rounded-lg border border-[#101010]/20 text-[#101010] text-xs font-bold cursor-pointer"
                    >
                      Withdraw
                    </button>
                  )}
                </div>
              </div>
            ))
          )}
        </div>
      )}

      {/* ================= JOINED PLANS ================= */}
      {activeTab === 'joined' && (
        <div className="space-y-4">
          {loadingJoined ? (
            <div className="flex justify-center p-12"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
          ) : joinedPlans.length === 0 ? (
            <div className="rounded-2xl bg-[#F4EAD9] border border-dashed border-[#101010]/20 p-10 text-center text-sm text-[#101010]/70">
              No accepted plans yet. Request to join a plan in Discover Plans.
            </div>
          ) : (
            joinedPlans.map((plan) => (
              <div key={plan.id} className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-5 space-y-3">
                <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                  <div className="space-y-1">
                    <div className="flex items-center gap-2 flex-wrap">
                      <h3 className="text-base font-extrabold text-[#101010]">{plan.title}</h3>
                      <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${statusPillClass(plan.status)}`}>
                        {plan.status}
                      </span>
                    </div>
                    <p className="text-xs text-[#101010]/75">
                      {plan.venueName} — {plan.publicVenueAddress}, {plan.city}
                    </p>
                    <p className="text-xs text-[#101010]/75">
                      <Clock className="w-3.5 h-3.5 inline mr-1 text-[#D5360C]" />
                      {formatDateTime(plan.scheduledAt)} · Host @{plan.creator?.username}
                    </p>
                    {plan.requiresReconfirmation && !plan.myRequest?.reconfirmedAt && (
                      <div className="inline-flex items-center gap-2 mt-1 px-3 py-1 rounded-lg bg-[#D5360C]/15 text-[#8c2308] text-xs font-bold">
                        <AlertTriangle className="w-3.5 h-3.5" />
                        Meeting details changed — please reconfirm.
                        <button
                          onClick={() => handleReconfirm(plan.id)}
                          className="underline cursor-pointer"
                        >
                          Reconfirm Now
                        </button>
                      </div>
                    )}
                  </div>

                  <div className="flex flex-wrap gap-2">
                    {plan.canOpenChat && (
                      <button
                        onClick={() => setChatPlanId(plan.id)}
                        className="px-3 py-1.5 rounded-lg bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer flex items-center gap-1"
                      >
                        <MessageSquare className="w-3.5 h-3.5" /> Open Chat
                      </button>
                    )}
                    {plan.status === 'completed' && !plan.myAttendance && (
                      <button
                        onClick={() => { setAttendancePlan(plan); setAttendanceStatus('met'); }}
                        className="px-3 py-1.5 rounded-lg bg-[#101010] text-[#E6D5BD] text-xs font-bold cursor-pointer"
                      >
                        Confirm Attendance
                      </button>
                    )}
                    {plan.myAttendance && (
                      <span className={`px-2.5 py-1.5 rounded-lg text-xs font-bold capitalize ${statusPillClass(plan.myAttendance.status)}`}>
                        Attendance: {plan.myAttendance.status.replace(/_/g, ' ')}
                      </span>
                    )}
                    {['open', 'full'].includes(plan.status) && (
                      <button
                        onClick={() => handleLeavePlan(plan.id)}
                        className="px-3 py-1.5 rounded-lg border border-[#D5360C]/40 text-[#8c2308] text-xs font-bold cursor-pointer"
                      >
                        Cancel Participation
                      </button>
                    )}
                  </div>
                </div>

                {plan.status === 'completed' && plan.creator?.id && (
                  <div className="pt-2 border-t border-[#101010]/10 flex flex-wrap items-center gap-2 text-xs">
                    <span className="text-[#101010]/65 font-semibold">Optional connection:</span>
                    <button
                      onClick={() => handleConnect(plan.id, plan.creator.id)}
                      className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#E6D5BD] border border-[#101010]/20 text-[#101010] font-bold hover:border-[#D5360C] cursor-pointer"
                    >
                      <UserPlus className="w-3 h-3 text-[#D5360C]" /> Connect with @{plan.creator.username}
                    </button>
                  </div>
                )}
              </div>
            ))
          )}
        </div>
      )}

      {/* ================= MODALS ================= */}

      {/* Request to Join Modal */}
      {joinModalPlan && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#101010]/70 p-4">
          <div className="w-full max-w-md rounded-2xl bg-[#F4EAD9] border border-[#101010]/20 p-6 space-y-4 shadow-2xl">
            <div className="flex items-start justify-between">
              <div>
                <h3 className="text-lg font-extrabold text-[#101010]">Request to Join</h3>
                <p className="text-xs text-[#101010]/70 mt-0.5">{joinModalPlan.title}</p>
              </div>
              <button onClick={() => setJoinModalPlan(null)} className="text-[#101010]/60 hover:text-[#101010]"><X className="w-5 h-5" /></button>
            </div>
            <div className="rounded-xl bg-[#E6D5BD] border border-[#101010]/10 p-3 text-xs text-[#101010]/80">
              <strong className="text-[#D5360C]">Safety reminder:</strong> This plan takes place at a public venue ({joinModalPlan.venueName}, {joinModalPlan.city}). Host approval is required before chat unlocks. Never share phone numbers or private addresses.
            </div>
            <div>
              <label className="text-xs font-bold text-[#101010] block mb-1">Short Introduction (Optional)</label>
              <textarea
                maxLength={300}
                rows={3}
                value={introMessage}
                onChange={(e) => setIntroMessage(e.target.value)}
                placeholder="Hi! I enjoy coffee and casual conversations. Would love to join."
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]"
              />
            </div>
            <div className="flex justify-end gap-2">
              <button onClick={() => setJoinModalPlan(null)} className="px-4 py-2 rounded-xl border border-[#101010]/20 text-xs font-bold text-[#101010]">Cancel</button>
              <button
                onClick={handleRequestJoin}
                disabled={submittingJoin}
                className="px-5 py-2 rounded-xl bg-[#D5360C] text-[#F4EAD9] text-xs font-bold disabled:opacity-60 cursor-pointer"
              >
                {submittingJoin ? 'Sending...' : 'Send Request'}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Manage Requests Modal */}
      {managePlan && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#101010]/70 p-4">
          <div className="w-full max-w-2xl max-h-[85vh] overflow-y-auto rounded-2xl bg-[#F4EAD9] border border-[#101010]/20 p-6 space-y-4 shadow-2xl">
            <div className="flex items-start justify-between">
              <div>
                <h3 className="text-lg font-extrabold text-[#101010]">Manage Requests</h3>
                <p className="text-xs text-[#101010]/70">{managePlan.title}</p>
              </div>
              <button onClick={() => setManagePlan(null)} className="text-[#101010]/60 hover:text-[#101010]"><X className="w-5 h-5" /></button>
            </div>

            {loadingManage ? (
              <div className="flex justify-center py-8"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
            ) : manageRequests.length === 0 ? (
              <p className="text-sm text-[#101010]/70 text-center py-8">No join requests yet.</p>
            ) : (
              <div className="space-y-3">
                {manageRequests.map((req) => (
                  <div key={req.id} className="rounded-xl bg-[#E6D5BD] border border-[#101010]/15 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div className="space-y-1">
                      <div className="flex items-center gap-2 flex-wrap">
                        <span className="font-extrabold text-sm text-[#101010]">@{req.requester?.username}</span>
                        {req.requester?.isVerified && <BadgeCheck className="w-4 h-4 text-[#D5360C]" />}
                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${statusPillClass(req.status)}`}>{req.status}</span>
                      </div>
                      <p className="text-[11px] text-[#101010]/70">
                        {req.requester?.ageRange ? `Age ${req.requester.ageRange} · ` : ''}
                        {req.requester?.gender ? `${req.requester.gender} · ` : ''}
                        {req.requester?.completedMeetupsCount || 0} corroborated meetups
                      </p>
                      {req.requester?.interests?.length > 0 && (
                        <p className="text-[11px] text-[#101010]/70">Interests: {req.requester.interests.join(', ')}</p>
                      )}
                      {req.introductoryMessage && (
                        <p className="text-xs italic text-[#101010]/85">&ldquo;{req.introductoryMessage}&rdquo;</p>
                      )}
                    </div>

                    {['pending', 'waitlisted'].includes(req.status) && (
                      <div className="flex flex-wrap gap-1.5 shrink-0">
                        <button
                          onClick={() => handleRequestDecision(managePlan.id, req.id, 'accept')}
                          className="px-3 py-1.5 rounded-lg bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer inline-flex items-center gap-1"
                        >
                          <Check className="w-3.5 h-3.5" /> Accept
                        </button>
                        {req.status === 'pending' && (
                          <button
                            onClick={() => handleRequestDecision(managePlan.id, req.id, 'waitlist')}
                            className="px-3 py-1.5 rounded-lg bg-[#101010] text-[#E6D5BD] text-xs font-bold cursor-pointer"
                          >
                            Waitlist
                          </button>
                        )}
                        <button
                          onClick={() => handleRequestDecision(managePlan.id, req.id, 'decline')}
                          className="px-3 py-1.5 rounded-lg border border-[#101010]/20 text-[#101010] text-xs font-bold cursor-pointer"
                        >
                          Decline
                        </button>
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      )}

      {/* Edit Plan Modal */}
      {editPlan && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#101010]/70 p-4">
          <form onSubmit={handleSaveEdit} className="w-full max-w-lg max-h-[85vh] overflow-y-auto rounded-2xl bg-[#F4EAD9] border border-[#101010]/20 p-6 space-y-4 shadow-2xl">
            <div className="flex items-start justify-between">
              <h3 className="text-lg font-extrabold text-[#101010]">Edit Plan</h3>
              <button type="button" onClick={() => setEditPlan(null)}><X className="w-5 h-5 text-[#101010]" /></button>
            </div>
            <div className="space-y-3">
              <input value={editTitle} onChange={(e) => setEditTitle(e.target.value)} required className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" placeholder="Title" />
              <textarea value={editDescription} onChange={(e) => setEditDescription(e.target.value)} required rows={3} className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" placeholder="Description" />
              <input value={editVenueName} onChange={(e) => setEditVenueName(e.target.value)} required className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" placeholder="Venue Name" />
              <input value={editVenueAddress} onChange={(e) => setEditVenueAddress(e.target.value)} required className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" placeholder="Public Venue Address" />
              <div className="grid grid-cols-2 gap-3">
                <input type="date" value={editDate} onChange={(e) => setEditDate(e.target.value)} required className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" />
                <input type="time" value={editTime} onChange={(e) => setEditTime(e.target.value)} required className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" />
              </div>
              {editPlan.meetupType === 'group' && (
                <div>
                  <label className="text-xs font-bold text-[#101010] block mb-1">Max Guests</label>
                  <input type="number" min={Math.max(1, editPlan.acceptedCount)} max={10} value={editMaxGuests} onChange={(e) => setEditMaxGuests(Number(e.target.value))} className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" />
                </div>
              )}
              <textarea value={editInstructions} onChange={(e) => setEditInstructions(e.target.value)} rows={2} className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" placeholder="Additional instructions" />
            </div>
            <div className="flex justify-end gap-2">
              <button type="button" onClick={() => setEditPlan(null)} className="px-4 py-2 rounded-xl border border-[#101010]/20 text-xs font-bold text-[#101010]">Cancel</button>
              <button type="submit" disabled={submittingEdit} className="px-5 py-2 rounded-xl bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer">
                {submittingEdit ? 'Saving...' : 'Save Changes'}
              </button>
            </div>
          </form>
        </div>
      )}

      {/* Attendance Modal */}
      {attendancePlan && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#101010]/70 p-4">
          <div className="w-full max-w-md rounded-2xl bg-[#F4EAD9] border border-[#101010]/20 p-6 space-y-4 shadow-2xl">
            <div className="flex items-start justify-between">
              <h3 className="text-lg font-extrabold text-[#101010]">Confirm Meetup Attendance</h3>
              <button onClick={() => setAttendancePlan(null)}><X className="w-5 h-5 text-[#101010]" /></button>
            </div>
            <p className="text-xs text-[#101010]/75">Did &ldquo;{attendancePlan.title}&rdquo; happen?</p>
            <div className="space-y-2">
              {[
                { id: 'met', label: 'Yes, we met' },
                { id: 'could_not_attend', label: 'I could not attend' },
                { id: 'did_not_happen', label: 'Meetup did not happen' },
                { id: 'reported_issue', label: 'Report a problem' },
              ].map((opt) => (
                <label key={opt.id} className="flex items-center gap-2.5 p-2.5 rounded-xl bg-[#E6D5BD] border border-[#101010]/15 text-sm font-semibold text-[#101010] cursor-pointer">
                  <input type="radio" name="att" value={opt.id} checked={attendanceStatus === opt.id} onChange={() => setAttendanceStatus(opt.id)} className="accent-[#D5360C]" />
                  {opt.label}
                </label>
              ))}
            </div>
            <textarea value={attendanceNotes} onChange={(e) => setAttendanceNotes(e.target.value)} rows={2} placeholder="Optional note (private)" className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" />
            <div className="flex justify-end gap-2">
              <button onClick={() => setAttendancePlan(null)} className="px-4 py-2 rounded-xl border border-[#101010]/20 text-xs font-bold text-[#101010]">Cancel</button>
              <button onClick={handleConfirmAttendance} disabled={submittingAttendance} className="px-5 py-2 rounded-xl bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer">
                {submittingAttendance ? 'Saving...' : 'Submit'}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Report Modal */}
      {reportPlan && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#101010]/70 p-4">
          <div className="w-full max-w-md rounded-2xl bg-[#F4EAD9] border border-[#101010]/20 p-6 space-y-4 shadow-2xl">
            <div className="flex items-start justify-between">
              <h3 className="text-lg font-extrabold text-[#101010]">Report Plan</h3>
              <button onClick={() => setReportPlan(null)}><X className="w-5 h-5 text-[#101010]" /></button>
            </div>
            <select value={reportReason} onChange={(e) => setReportReason(e.target.value)} className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]">
              {REPORT_REASONS.map((r) => <option key={r} value={r}>{r}</option>)}
            </select>
            <textarea value={reportDescription} onChange={(e) => setReportDescription(e.target.value)} rows={3} placeholder="Additional details for moderators..." className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/20 px-3 py-2 text-sm text-[#101010]" />
            <div className="flex justify-end gap-2">
              <button onClick={() => setReportPlan(null)} className="px-4 py-2 rounded-xl border border-[#101010]/20 text-xs font-bold text-[#101010]">Cancel</button>
              <button onClick={handleSubmitReport} disabled={submittingReport} className="px-5 py-2 rounded-xl bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer">
                {submittingReport ? 'Submitting...' : 'Submit Report'}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Integrated Plan Chat Modal */}
      {chatPlanId && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#101010]/70 p-4">
          <div className="w-full max-w-xl h-[78vh] flex flex-col rounded-2xl bg-[#F4EAD9] border border-[#101010]/20 overflow-hidden shadow-2xl">
            {/* Plan Header Banner */}
            <div className="bg-[#101010] text-[#E6D5BD] px-5 py-3.5 flex items-start justify-between gap-3 shrink-0">
              <div className="min-w-0">
                <h3 className="text-sm font-extrabold truncate text-[#E6D5BD]">
                  {chatBanner?.title || 'Plan Chat'}
                </h3>
                {chatBanner && (
                  <p className="text-[11px] text-[#E6D5BD]/75 truncate mt-0.5">
                    {chatBanner.venueName}, {chatBanner.city} · {formatDateTime(chatBanner.scheduledAt)} · Text-only
                  </p>
                )}
              </div>
              <div className="flex items-center gap-1 shrink-0">
                <button
                  onClick={() => fetchChatMessages(chatPlanId)}
                  className="p-1.5 rounded-lg hover:bg-[#E6D5BD]/15 text-[#E6D5BD]"
                  title="Refresh messages"
                >
                  <RefreshCw className="w-4 h-4" />
                </button>
                <button onClick={() => setChatPlanId(null)} className="p-1.5 rounded-lg hover:bg-[#E6D5BD]/15 text-[#E6D5BD]">
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>

            {/* Messages Area */}
            <div className="flex-1 overflow-y-auto p-4 space-y-2.5 bg-[#E6D5BD]">
              {loadingChat ? (
                <div className="flex justify-center py-10"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
              ) : chatMessages.length === 0 ? (
                <div className="text-center py-10 text-xs text-[#101010]/65">
                  No messages yet. Say hello and coordinate your meetup details!
                </div>
              ) : (
                chatMessages.map((msg) => (
                  <div key={msg.id} className={`flex ${msg.isOwn ? 'justify-end' : 'justify-start'}`}>
                    <div
                      className={`max-w-[80%] rounded-2xl px-3.5 py-2 text-sm shadow-sm ${
                        msg.isOwn
                          ? 'bg-[#101010] text-[#E6D5BD] rounded-br-sm'
                          : 'bg-[#F4EAD9] text-[#101010] border border-[#101010]/15 rounded-bl-sm'
                      }`}
                    >
                      {!msg.isOwn && (
                        <p className="text-[10px] font-bold text-[#D5360C] mb-0.5">@{msg.sender?.username}</p>
                      )}
                      <p className="whitespace-pre-wrap break-words leading-relaxed">{msg.content}</p>
                    </div>
                  </div>
                ))
              )}
              <div ref={chatEndRef} />
            </div>

            {/* Text-only input */}
            <form onSubmit={handleSendChat} className="p-3 bg-[#F4EAD9] border-t border-[#101010]/15 flex items-center gap-2 shrink-0">
              <input
                type="text"
                maxLength={2000}
                value={chatInput}
                onChange={(e) => setChatInput(e.target.value)}
                placeholder="Write a text message..."
                className="flex-1 rounded-full bg-[#E6D5BD] border border-[#101010]/20 px-4 py-2 text-sm text-[#101010] focus:outline-none focus:border-[#D5360C]"
              />
              <button
                type="submit"
                disabled={sendingChat || !chatInput.trim()}
                className="w-10 h-10 rounded-full bg-[#D5360C] text-[#F4EAD9] flex items-center justify-center disabled:opacity-50 cursor-pointer shrink-0"
              >
                <Send className="w-4 h-4" />
              </button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}

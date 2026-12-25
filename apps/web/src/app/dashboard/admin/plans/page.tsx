'use client';

import React, { useState, useEffect, useCallback } from 'react';
import api from '@/lib/api';
import { Loader2, Search, ShieldAlert, CheckCircle2, Ban, RotateCcw, ClipboardList } from 'lucide-react';

export default function AdminCustomerPlansPage() {
  const [tab, setTab] = useState<'plans' | 'reports' | 'logs'>('plans');
  const [plans, setPlans] = useState<any[]>([]);
  const [reports, setReports] = useState<any[]>([]);
  const [logs, setLogs] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [city, setCity] = useState('');
  const [statusFilter, setStatusFilter] = useState('all');
  const [message, setMessage] = useState('');

  const flash = (text: string) => {
    setMessage(text);
    setTimeout(() => setMessage(''), 4000);
  };

  const fetchPlans = useCallback(async () => {
    setLoading(true);
    try {
      const params: any = {};
      if (search.trim()) params.search = search.trim();
      if (city.trim()) params.city = city.trim();
      if (statusFilter !== 'all') params.status = statusFilter;
      const res = await api.get('/admin/plans', { params });
      setPlans(res.data?.data || []);
    } finally {
      setLoading(false);
    }
  }, [search, city, statusFilter]);

  const fetchReports = useCallback(async () => {
    setLoading(true);
    try {
      const res = await api.get('/admin/plans/reports');
      setReports(res.data?.data || []);
    } finally {
      setLoading(false);
    }
  }, []);

  const fetchLogs = useCallback(async () => {
    setLoading(true);
    try {
      const res = await api.get('/admin/plans/logs');
      setLogs(res.data?.data || []);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (tab === 'plans') fetchPlans();
    if (tab === 'reports') fetchReports();
    if (tab === 'logs') fetchLogs();
  }, [tab, fetchPlans, fetchReports, fetchLogs]);

  const handleModerate = async (planId: number, action: 'moderate' | 'restore') => {
    try {
      const res = await api.post(`/admin/plans/${planId}/moderate`, { action });
      flash(res.data?.message || 'Plan updated.');
      fetchPlans();
    } catch (err: any) {
      flash(err.response?.data?.message || 'Action failed.');
    }
  };

  const handleSuspend = async (userId: number, suspend: boolean) => {
    try {
      const res = await api.post(`/admin/plans/users/${userId}/suspend-posting`, { suspend });
      flash(res.data?.message || 'User updated.');
      fetchPlans();
      if (tab === 'reports') fetchReports();
    } catch (err: any) {
      flash(err.response?.data?.message || 'Action failed.');
    }
  };

  const handleResolveReport = async (reportId: number, status: 'reviewed' | 'action_taken' | 'dismissed') => {
    try {
      const res = await api.post(`/admin/plans/reports/${reportId}/resolve`, { status });
      flash(res.data?.message || 'Report updated.');
      fetchReports();
    } catch (err: any) {
      flash(err.response?.data?.message || 'Action failed.');
    }
  };

  return (
    <div className="max-w-6xl space-y-6 pb-12">
      <div className="border-b border-[#101010]/15 pb-4">
        <h1 className="text-3xl font-extrabold text-[#101010] tracking-tight">Customer Plans Moderation</h1>
        <p className="text-sm text-[#101010]/70 mt-1">
          Review activity plans, handle reported posts, suspend abusive posting privileges, and inspect audit logs.
        </p>
      </div>

      {message && (
        <div className="rounded-xl bg-[#101010] text-[#E6D5BD] px-4 py-2.5 text-sm font-semibold">
          {message}
        </div>
      )}

      <div className="flex flex-wrap gap-2">
        {[
          { id: 'plans', label: 'All Plans' },
          { id: 'reports', label: 'Reported Posts' },
          { id: 'logs', label: 'Audit Logs' },
        ].map((t) => (
          <button
            key={t.id}
            onClick={() => setTab(t.id as any)}
            className={`px-4 py-2 rounded-xl text-sm font-bold cursor-pointer ${
              tab === t.id
                ? 'bg-[#101010] text-[#E6D5BD]'
                : 'bg-[#F4EAD9] text-[#101010] border border-[#101010]/15'
            }`}
          >
            {t.label}
          </button>
        ))}
      </div>

      {tab === 'plans' && (
        <div className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-4">
            <div className="relative">
              <Search className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[#101010]/50" />
              <input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search title, venue, or creator..."
                className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/15 pl-9 pr-3 py-2 text-sm text-[#101010]"
              />
            </div>
            <input
              value={city}
              onChange={(e) => setCity(e.target.value)}
              placeholder="Filter by city"
              className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/15 px-3 py-2 text-sm text-[#101010]"
            />
            <select
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value)}
              className="w-full rounded-xl bg-[#E6D5BD] border border-[#101010]/15 px-3 py-2 text-sm text-[#101010]"
            >
              <option value="all">All Statuses</option>
              <option value="open">Open</option>
              <option value="full">Full</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
              <option value="expired">Expired</option>
              <option value="moderated">Moderated</option>
            </select>
          </div>

          {loading ? (
            <div className="flex justify-center py-12"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
          ) : plans.length === 0 ? (
            <div className="rounded-2xl bg-[#F4EAD9] p-10 text-center text-sm text-[#101010]/70">No customer plans found.</div>
          ) : (
            <div className="space-y-3">
              {plans.map((p) => (
                <div key={p.id} className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <div className="space-y-1">
                    <div className="flex items-center gap-2 flex-wrap">
                      <h3 className="text-sm font-extrabold text-[#101010]">{p.title}</h3>
                      <span className="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#101010] text-[#E6D5BD]">{p.status}</span>
                      {p.reports_count > 0 && (
                        <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#D5360C] text-[#F4EAD9]">
                          {p.reports_count} report(s)
                        </span>
                      )}
                    </div>
                    <p className="text-xs text-[#101010]/70">
                      {p.category} · {p.venue_name}, {p.city} · Host: {p.creator?.name} ({p.creator?.email}) ·{' '}
                      {p.accepted_count}/{p.max_guests} accepted
                    </p>
                  </div>
                  <div className="flex flex-wrap gap-2 shrink-0">
                    {p.status !== 'moderated' ? (
                      <button
                        onClick={() => handleModerate(p.id, 'moderate')}
                        className="px-3 py-1.5 rounded-lg bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer inline-flex items-center gap-1"
                      >
                        <ShieldAlert className="w-3.5 h-3.5" /> Remove
                      </button>
                    ) : (
                      <button
                        onClick={() => handleModerate(p.id, 'restore')}
                        className="px-3 py-1.5 rounded-lg bg-[#101010] text-[#E6D5BD] text-xs font-bold cursor-pointer inline-flex items-center gap-1"
                      >
                        <RotateCcw className="w-3.5 h-3.5" /> Restore
                      </button>
                    )}
                    {p.creator?.id && (
                      <button
                        onClick={() => handleSuspend(p.creator.id, !p.creator.posting_suspended)}
                        className="px-3 py-1.5 rounded-lg border border-[#101010]/20 text-[#101010] text-xs font-bold cursor-pointer inline-flex items-center gap-1"
                      >
                        <Ban className="w-3.5 h-3.5" />
                        {p.creator.posting_suspended ? 'Restore Posting' : 'Suspend Posting'}
                      </button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      )}

      {tab === 'reports' && (
        loading ? (
          <div className="flex justify-center py-12"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
        ) : reports.length === 0 ? (
          <div className="rounded-2xl bg-[#F4EAD9] p-10 text-center text-sm text-[#101010]/70">No reports submitted.</div>
        ) : (
          <div className="space-y-3">
            {reports.map((r) => (
              <div key={r.id} className="rounded-2xl bg-[#F4EAD9] border border-[#101010]/15 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div className="space-y-1">
                  <div className="flex items-center gap-2 flex-wrap">
                    <span className="text-sm font-extrabold text-[#101010]">{r.reason}</span>
                    <span className="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#D5360C]/15 text-[#8c2308]">{r.status}</span>
                  </div>
                  <p className="text-xs text-[#101010]/75">
                    Plan: <strong>{r.plan?.title}</strong> · Reported by {r.reporter?.email}
                  </p>
                  {r.description && <p className="text-xs text-[#101010]/80">{r.description}</p>}
                </div>
                <div className="flex flex-wrap gap-2">
                  <button onClick={() => handleResolveReport(r.id, 'action_taken')} className="px-3 py-1.5 rounded-lg bg-[#D5360C] text-[#F4EAD9] text-xs font-bold cursor-pointer">
                    Action Taken
                  </button>
                  <button onClick={() => handleResolveReport(r.id, 'dismissed')} className="px-3 py-1.5 rounded-lg border border-[#101010]/20 text-[#101010] text-xs font-bold cursor-pointer">
                    Dismiss
                  </button>
                </div>
              </div>
            ))}
          </div>
        )
      )}

      {tab === 'logs' && (
        loading ? (
          <div className="flex justify-center py-12"><Loader2 className="w-6 h-6 animate-spin text-[#D5360C]" /></div>
        ) : logs.length === 0 ? (
          <div className="rounded-2xl bg-[#F4EAD9] p-10 text-center text-sm text-[#101010]/70">No moderation logs yet.</div>
        ) : (
          <div className="space-y-2">
            {logs.map((log) => (
              <div key={log.id} className="rounded-xl bg-[#F4EAD9] border border-[#101010]/15 px-4 py-3 flex items-center justify-between text-xs">
                <div className="flex items-center gap-2">
                  <ClipboardList className="w-4 h-4 text-[#D5360C]" />
                  <span className="font-bold text-[#101010]">{log.action}</span>
                  <span className="text-[#101010]/70">on {log.target_type} #{log.target_id}</span>
                  <span className="text-[#101010]/60">by {log.admin?.email}</span>
                </div>
                <span className="text-[#101010]/55">{new Date(log.created_at).toLocaleString()}</span>
              </div>
            ))}
          </div>
        )
      )}
    </div>
  );
}

'use client';

import { useState, useEffect } from 'react';
import { Users, CheckCircle, XCircle, Play } from 'lucide-react';
import { Button } from '@/components/ui/button';
import api from '@/lib/api';

export default function ApplicationsPage() {
  const [applications, setApplications] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  const fetchApplications = async () => {
    try {
      const { data } = await api.get(`/applications/venue?_t=${Date.now()}`);
      setApplications(data);
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchApplications();
  }, []);

  const handleUpdateStatus = async (id: string, status: 'accepted' | 'rejected') => {
    try {
      await api.put(`/applications/${id}/status`, { status });
      fetchApplications();
    } catch (err) {
      alert('Failed to update status');
    }
  };

  if (loading) return <div className="text-zinc-400">Loading applications...</div>;

  return (
    <div className="space-y-6">
      <div className="flex justify-between items-center">
        <div>
          <h1 className="text-3xl font-bold text-white tracking-tight">Applications</h1>
          <p className="text-zinc-400 mt-1">Review performers who applied to your gigs or pitched directly.</p>
        </div>
      </div>

      <div className="grid grid-cols-1 gap-6">
        {applications.length === 0 && (
          <div className="text-zinc-500 italic p-8 bg-zinc-900/30 border border-zinc-800 rounded-2xl text-center">
            No applications found yet. Performers who apply to your gigs or pitch directly will show up here.
          </div>
        )}
        {applications.map((app) => {
          const appId = app._id || app.id;
          const performerName = app.performer?.displayName || app.performer?.display_name || app.performer?.user?.name || 'Artist';
          const performerCity = app.performer?.city || app.performer?.user?.city;
          const note = app.coverNote || app.cover_note || app.message || 'No cover note provided.';
          const proposedTitle = app.proposedTitle || app.proposed_title;
          const proposedDate = app.proposedDate || app.proposed_date;
          const proposedTime = app.proposedTime || app.proposed_time;
          const expectedPrice = app.expectedPrice || app.expected_price;

          return (
            <div key={appId} className="bg-zinc-900/50 border border-zinc-800 p-6 rounded-2xl flex flex-col md:flex-row gap-6 transition-all hover:border-zinc-700">
              <div className="h-20 w-20 rounded-full bg-indigo-500/10 flex-shrink-0 flex items-center justify-center border border-indigo-500/20 text-indigo-400">
                <Users size={32} />
              </div>
              
              <div className="flex-1 space-y-3">
                <div className="flex justify-between items-start gap-4">
                  <div>
                    <h3 className="text-xl font-bold text-white">{performerName}</h3>
                    <div className="flex flex-wrap items-center gap-2 text-sm text-zinc-400 mt-1">
                      {app.performer?.category && (
                        <span className="px-2 py-0.5 bg-zinc-800 text-zinc-300 text-xs rounded-md">
                          {app.performer.category}
                        </span>
                      )}
                      {performerCity && <span>• {performerCity}</span>}
                      {app.performer?.user?.email && <span>• {app.performer.user.email}</span>}
                    </div>
                  </div>
                  <div className={`px-3 py-1 rounded-full text-xs font-bold border ${
                    app.status === 'accepted' ? 'bg-green-500/10 text-green-400 border-green-500/20' :
                    app.status === 'rejected' ? 'bg-red-500/10 text-red-400 border-red-500/20' :
                    'bg-yellow-500/10 text-yellow-400 border-yellow-500/20'
                  }`}>
                    {app.status ? app.status.toUpperCase() : 'PENDING'}
                  </div>
                </div>

                <div className="bg-zinc-800/40 border border-zinc-800 p-3.5 rounded-xl space-y-2">
                  <div className="text-sm font-semibold text-indigo-300">
                    {app.gig ? (
                      <span>Applied for Gig: <span className="text-white">{app.gig.title}</span></span>
                    ) : (
                      <span>Direct Pitch: <span className="text-white">{proposedTitle || 'Performance Proposal'}</span></span>
                    )}
                  </div>

                  {(proposedDate || proposedTime || expectedPrice) && (
                    <div className="flex flex-wrap items-center gap-4 text-xs text-zinc-300">
                      {proposedDate && (
                        <span><strong className="text-zinc-500">Date:</strong> {new Date(proposedDate).toLocaleDateString()}</span>
                      )}
                      {proposedTime && (
                        <span><strong className="text-zinc-500">Time:</strong> {proposedTime}</span>
                      )}
                      {expectedPrice && (
                        <span className="text-green-400 font-semibold"><strong className="text-zinc-500 font-normal">Expected:</strong> ₹{expectedPrice}</span>
                      )}
                    </div>
                  )}

                  <p className="text-zinc-300 text-sm italic pt-1">
                    "{note}"
                  </p>
                </div>
              </div>

              <div className="flex flex-col gap-3 justify-center border-t md:border-t-0 md:border-l border-zinc-800 pt-4 md:pt-0 md:pl-6 w-full md:w-36">
                {app.status === 'pending' ? (
                  <>
                    <Button 
                      className="w-full bg-indigo-600 hover:bg-indigo-700 text-white"
                      onClick={() => handleUpdateStatus(appId, 'accepted')}
                    >
                      <CheckCircle size={16} className="mr-1.5" /> Accept
                    </Button>
                    <Button 
                      variant="outline" 
                      className="w-full border-red-900/50 text-red-400 hover:bg-red-500/10 hover:text-red-300"
                      onClick={() => handleUpdateStatus(appId, 'rejected')}
                    >
                      <XCircle size={16} className="mr-1.5" /> Reject
                    </Button>
                  </>
                ) : (
                  <div className="text-xs text-center text-zinc-500">
                    Decision: <span className="text-zinc-300 font-medium capitalize">{app.status}</span>
                  </div>
                )}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}

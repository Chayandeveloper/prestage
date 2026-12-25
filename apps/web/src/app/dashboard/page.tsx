'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useAuthStore } from '@/store/useAuthStore';
import { Loader2 } from 'lucide-react';

export default function DashboardRedirectPage() {
  const router = useRouter();
  const { user, token } = useAuthStore();
  const [hydrated, setHydrated] = useState(false);

  useEffect(() => {
    const persist = useAuthStore.persist;
    if (!persist) {
      setHydrated(true);
      return;
    }
    const unsub = persist.onFinishHydration(() => {
      setHydrated(true);
    });
    if (persist.hasHydrated()) {
      setHydrated(true);
    }
    return unsub;
  }, []);

  useEffect(() => {
    if (!hydrated) return;

    const storedToken = typeof window !== 'undefined' ? localStorage.getItem('token') : null;
    if (!token && !storedToken) {
      router.replace('/login');
      return;
    }

    switch (user?.role) {
      case 'admin':
        router.replace('/dashboard/admin');
        break;
      case 'performer':
        router.replace('/dashboard/performer');
        break;
      case 'restaurant':
        router.replace('/dashboard/restaurant');
        break;
      case 'customer':
        router.replace('/dashboard/audience');
        break;
      default:
        router.replace('/login');
        break;
    }
  }, [hydrated, user, token, router]);

  return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <Loader2 className="h-8 w-8 animate-spin text-indigo-500" />
    </div>
  );
}

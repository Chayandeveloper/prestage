'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { Button } from '@/components/ui/button';
import { useAuthStore } from '@/store/useAuthStore';
import { useLocationStore } from '@/store/useLocationStore';
import { useChatStore } from '@/store/useChatStore';
import { useEffect, useState } from 'react';
import { Calendar, Music, MapPin, UserCircle, LogOut, UserPlus } from 'lucide-react';

const COMMON_CITIES = [
  'New Delhi',
  'Mumbai',
  'Bangalore',
  'Hyderabad',
  'Chennai',
  'Kolkata',
  'Pune',
  'Ahmedabad'
];

export function Navbar() {
  const { isAuthenticated, user, logout } = useAuthStore();
  const selectedCity = useLocationStore((state) => state.selectedCity);
  const setSelectedCity = useLocationStore((state) => state.setSelectedCity);
  const detectLocation = useLocationStore((state) => state.detectLocation);
  const isDetecting = useLocationStore((state) => state.isDetecting);
  const [isMounted, setIsMounted] = useState(false);
  const pathname = usePathname();
  const activeConversation = useChatStore((state) => state.activeConversation);

  useEffect(() => {
    setIsMounted(true);
    if (!selectedCity) {
      detectLocation();
    }
  }, [selectedCity, detectLocation]);

  const navLinks = [
    {
      label: 'Events',
      href: isAuthenticated && user?.role === 'customer' ? '/dashboard/audience/events'
        : isAuthenticated && user?.role === 'performer' ? '/dashboard/performer/events'
          : isAuthenticated && user?.role === 'restaurant' ? '/dashboard/restaurant/events-browse'
            : '/events',
      icon: Calendar
    },
    {
      label: 'Performers',
      href: isAuthenticated && user?.role === 'restaurant' ? '/dashboard/restaurant/performers'
        : '/performers',
      icon: Music
    },
    {
      label: 'Venues',
      href: isAuthenticated && user?.role === 'performer' ? '/dashboard/performer/venues'
        : '/venues',
      icon: MapPin
    }
  ];

  const isWelcomePage = pathname === '/';
  const isAuthPage = pathname === '/login' || pathname === '/register' || pathname === '/forgot-password';
  const hideNavLinks = isWelcomePage || isAuthPage;
  const isChatActiveOnMobile = isMounted && pathname === '/dashboard/messages' && activeConversation;

  const getLogoHref = () => {
    if (!isMounted || !isAuthenticated || !user) return '/';
    if (user.role === 'customer') return '/dashboard/audience';
    if (user.role === 'restaurant') return '/dashboard/restaurant';
    if (user.role === 'performer') return '/dashboard/performer';
    if (user.role === 'admin') return '/dashboard/admin';
    return '/dashboard/audience';
  };

  return (
    <nav className={`sticky top-0 z-50 w-full border-b border-[#101010]/20 bg-[#E6D5BD]/95 backdrop-blur-xl shadow-sm shadow-[#101010]/10 ${isChatActiveOnMobile ? 'hidden md:block' : ''}`}>
      <div className="container mx-auto flex h-16 items-center justify-between px-4">
        <div className="flex items-center gap-6">
          <Link href={getLogoHref()} className="flex items-center space-x-2">
            <span className="text-xl font-extrabold tracking-tight text-[#101010]">
              Stage<span className="text-[#D5360C] font-black">Link</span>
            </span>
          </Link>
          {!hideNavLinks && (
            <div className="hidden md:flex items-center space-x-6 text-sm font-semibold text-[#101010]/80">
              {navLinks.map((link) => (
                <Link key={link.label} href={link.href} className="transition-colors hover:text-[#D5360C]">
                  {link.label}
                </Link>
              ))}
            </div>
          )}
        </div>

        <div className="flex items-center gap-2 sm:gap-4">
          {/* City Selector */}
          <div className="relative hidden sm:flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4 text-[#101010]/70 absolute left-2.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <select
              value={selectedCity || ''}
              onChange={(e) => setSelectedCity(e.target.value)}
              suppressHydrationWarning
              className="pl-8 pr-8 py-1.5 bg-[#E6D5BD] border border-[#101010]/25 rounded-full text-sm font-medium text-[#101010] focus:outline-none focus:ring-2 focus:ring-[#D5360C] appearance-none hover:border-[#D5360C] transition-colors"
            >
              <option value="">{isDetecting ? 'Detecting...' : 'All Cities'}</option>
              {selectedCity && !COMMON_CITIES.includes(selectedCity) && (
                <option value={selectedCity}>{selectedCity}</option>
              )}
              <optgroup label="Popular Cities">
                {COMMON_CITIES.map(city => (
                  <option key={city} value={city}>{city}</option>
                ))}
              </optgroup>
            </select>
            <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4 text-[#101010]/70 absolute right-2.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
            </svg>
          </div>

          <div className="hidden md:flex items-center space-x-3">
            {isAuthenticated ? (
              <>
                <Link href={user?.role === 'restaurant' ? '/dashboard/restaurant' : user?.role === 'performer' ? '/dashboard/performer' : user?.role === 'customer' ? '/dashboard/audience' : user?.role === 'admin' ? '/dashboard/admin' : '/register'}>
                  <Button variant="ghost" className="text-[#101010] font-semibold hover:text-[#E6D5BD] hover:bg-[#101010] border border-[#101010]/20">
                    Dashboard
                  </Button>
                </Link>
                <Button onClick={() => { logout(); window.location.href = '/login'; }} className="bg-[#D5360C] text-[#E6D5BD] hover:bg-[#b92d09] font-semibold border border-[#101010]/15">
                  Log out
                </Button>
              </>
            ) : (
              <>
                <Link href="/login">
                  <Button variant="ghost" className="text-[#101010] font-semibold hover:text-[#E6D5BD] hover:bg-[#101010]">
                    Log in
                  </Button>
                </Link>
                <Link href="/register">
                  <Button className="bg-[#D5360C] text-[#E6D5BD] hover:bg-[#b92d09] font-bold shadow-md shadow-[#101010]/15 border border-[#101010]/15 transition-all">
                    Sign up
                  </Button>
                </Link>
              </>
            )}
          </div>

          {/* Mobile Right Action Area */}
          <div className="flex md:hidden items-center gap-2">
            {isAuthenticated ? (
              <>
                <Link
                  href={
                    user?.role === 'customer' ? '/dashboard/audience/plans'
                    : user?.role === 'restaurant' ? '/dashboard/restaurant'
                    : user?.role === 'performer' ? '/dashboard/performer'
                    : user?.role === 'admin' ? '/dashboard/admin'
                    : '/register'
                  }
                  className="p-2 text-[#101010] hover:text-[#D5360C] rounded-lg hover:bg-[#101010]/10 transition-colors"
                  title={user?.role === 'customer' ? "Who's Going Out?" : 'Dashboard'}
                >
                  {user?.role === 'customer' ? <Calendar size={22} /> : <UserCircle size={22} />}
                </Link>
                <button
                  onClick={() => { logout(); window.location.href = '/login'; }}
                  className="p-2 text-[#101010] hover:text-[#D5360C] rounded-lg hover:bg-[#101010]/10 transition-colors"
                  title="Log out"
                >
                  <LogOut size={20} />
                </button>
              </>
            ) : (
              <>
                <Link
                  href="/login"
                  className="text-xs font-bold text-[#101010] hover:text-[#D5360C] px-2.5 py-1.5 transition-colors"
                >
                  Log in
                </Link>
                <Link href="/register">
                  <Button className="bg-[#D5360C] hover:bg-[#b92d09] text-[#E6D5BD] font-bold text-xs h-8 px-3 py-1 rounded-full shadow-md border border-[#101010]/15">
                    Sign up
                  </Button>
                </Link>
              </>
            )}
          </div>
        </div>
      </div>
    </nav>
  );
}

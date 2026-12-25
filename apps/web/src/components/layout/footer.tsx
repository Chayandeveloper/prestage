'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';

export function Footer() {
  const pathname = usePathname();
  const isDashboard = pathname?.startsWith('/dashboard');

  if (isDashboard) return null;

  return (
    <footer className="border-t border-[#E6D5BD]/20 bg-[#101010] py-12 text-[#E6D5BD]/80 text-sm">
      <div className="container mx-auto px-4 grid grid-cols-1 md:grid-cols-4 gap-8">
        <div>
          <span className="text-xl font-extrabold tracking-tight text-[#E6D5BD] mb-4 block">
            Stage<span className="text-[#D5360C] font-black">Link</span>
          </span>
          <p className="max-w-xs text-[#E6D5BD]/70">
            Connecting venues, performers, and audiences. Discover live entertainment happening near you.
          </p>
        </div>
        <div>
          <h3 className="font-bold text-[#E6D5BD] mb-4">Discover</h3>
          <ul className="space-y-2">
            <li><Link href="/events" className="hover:text-[#D5360C] transition-colors">Events Tonight</Link></li>
            <li><Link href="/performers" className="hover:text-[#D5360C] transition-colors">Find Performers</Link></li>
            <li><Link href="/venues" className="hover:text-[#D5360C] transition-colors">Explore Venues</Link></li>
          </ul>
        </div>
        <div>
          <h3 className="font-bold text-[#E6D5BD] mb-4">For Performers</h3>
          <ul className="space-y-2">
            <li><Link href="/register" className="hover:text-[#D5360C] transition-colors">Join as Performer</Link></li>
            <li><Link href="/gigs" className="hover:text-[#D5360C] transition-colors">Find Gigs</Link></li>
            <li><Link href="/resources" className="hover:text-[#D5360C] transition-colors">Artist Resources</Link></li>
          </ul>
        </div>
        <div>
          <h3 className="font-bold text-[#E6D5BD] mb-4">For Venues</h3>
          <ul className="space-y-2">
            <li><Link href="/register" className="hover:text-[#D5360C] transition-colors">Register Venue</Link></li>
            <li><Link href="/post-gig" className="hover:text-[#D5360C] transition-colors">Post a Gig</Link></li>
            <li><Link href="/pricing" className="hover:text-[#D5360C] transition-colors">Pricing</Link></li>
          </ul>
        </div>
      </div>
      <div className="container mx-auto px-4 mt-12 pt-8 border-t border-[#E6D5BD]/15 flex flex-col md:flex-row justify-between items-center text-[#E6D5BD]/65">
        <p>© 2026 StageLink. All rights reserved.</p>
        <div className="flex space-x-6 mt-4 md:mt-0">
          <Link href="/terms" className="hover:text-[#D5360C] transition-colors">Terms</Link>
          <Link href="/privacy" className="hover:text-[#D5360C] transition-colors">Privacy</Link>
          <Link href="/contact" className="hover:text-[#D5360C] transition-colors">Contact</Link>
        </div>
      </div>
    </footer>
  );
}

import type { Metadata } from "next";
import { Geist, Geist_Mono, Plus_Jakarta_Sans } from "next/font/google";
import "./globals.css";
import { Providers } from "@/components/providers";
import { Navbar } from "@/components/layout/navbar";
import { Footer } from "@/components/layout/footer";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin"],
});

const plusJakarta = Plus_Jakarta_Sans({
  variable: "--font-jakarta",
  subsets: ["latin"],
  weight: ["400", "500", "600", "700", "800"],
});

export const metadata: Metadata = {
  title: "StageLink | Live Performer Marketplace",
  description: "Connect with venues, discover live events, and book performers.",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en">
      <body
        className={`${plusJakarta.variable} ${geistSans.variable} ${geistMono.variable} font-sans antialiased bg-[#E6D5BD] text-[#101010] min-h-screen flex flex-col selection:bg-[#D5360C] selection:text-[#F4EAD9] relative`}
        suppressHydrationWarning
      >
        {/* Fixed Ambient Stage Mesh — 60% #E6D5BD, 30% #101010, 10% #D5360C */}
        <div className="fixed inset-0 pointer-events-none -z-10 overflow-hidden bg-[#E6D5BD]">
          {/* Subtle warm vermilion spotlight */}
          <div className="absolute -top-48 left-1/2 -translate-x-1/2 w-[900px] h-[420px] bg-[#D5360C]/8 blur-[160px] rounded-full" />
          {/* Subtle obsidian depth corner */}
          <div className="absolute bottom-0 -right-48 w-[620px] h-[520px] bg-[#101010]/6 blur-[170px] rounded-full" />
          {/* Subtle editorial dot grid */}
          <div
            className="absolute inset-0 opacity-[0.045]"
            style={{
              backgroundImage: 'radial-gradient(#101010 1px, transparent 1px)',
              backgroundSize: '32px 32px',
            }}
          />
        </div>

        <Providers>
          <Navbar />
          <main className="flex-grow">
            {children}
          </main>
          <Footer />
        </Providers>
      </body>
    </html>
  );
}

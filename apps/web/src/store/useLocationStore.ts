import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import { normalizeCity, findStateForCity, ALL_INDIAN_STATES } from '@/data/indiaLocations';

interface LocationState {
  selectedCity: string | null;
  selectedState: string | null;
  isDetecting: boolean;
  setSelectedCity: (city: string | null) => void;
  setSelectedState: (state: string | null) => void;
  setLocation: (city: string | null, state?: string | null) => void;
  detectLocation: () => Promise<{ city: string; state: string } | null>;
}

let inFlightDetection: Promise<{ city: string; state: string } | null> | null = null;

export const useLocationStore = create<LocationState>()(
  persist(
    (set, get) => ({
      selectedCity: null,
      selectedState: null,
      isDetecting: false,
      setSelectedCity: (city) => {
        const normalized = city ? normalizeCity(city) : null;
        const matchedState = normalized ? findStateForCity(normalized) : null;
        set({ 
          selectedCity: normalized, 
          selectedState: matchedState || get().selectedState 
        });
      },
      setSelectedState: (state) => set({ selectedState: state }),
      setLocation: (city, state) => {
        const normalized = city ? normalizeCity(city) : null;
        const matchedState = state || (normalized ? findStateForCity(normalized) : null);
        set({ selectedCity: normalized, selectedState: matchedState || null });
      },
      detectLocation: async () => {
        if (inFlightDetection) {
          return inFlightDetection;
        }

        const runDetection = async (): Promise<{ city: string; state: string } | null> => {
          set({ isDetecting: true });
          let resolvedCity = '';
          let resolvedState = '';

          try {
            // 1. Try Browser Geolocation
            if (typeof navigator !== 'undefined' && 'geolocation' in navigator) {
              try {
                const position = await new Promise<GeolocationPosition>((resolve, reject) => {
                  navigator.geolocation.getCurrentPosition(resolve, reject, {
                    timeout: 7000,
                    maximumAge: 300000,
                    enableHighAccuracy: false,
                  });
                });

                const { latitude, longitude } = position.coords;

                // BigDataCloud client reverse geocoding
                try {
                  const bdcRes = await fetch(
                    `https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${latitude}&longitude=${longitude}&localityLanguage=en`
                  );
                  if (bdcRes.ok) {
                    const bdcData = await bdcRes.json();
                    resolvedCity = bdcData.city || bdcData.locality || bdcData.principalSubdivisionDistrict || '';
                    resolvedState = bdcData.principalSubdivision || '';
                  }
                } catch (_) {
                  // Nominatim fallback
                  const osmRes = await fetch(
                    `https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}`
                  );
                  if (osmRes.ok) {
                    const osmData = await osmRes.json();
                    const addr = osmData.address || {};
                    resolvedCity = addr.city || addr.town || addr.village || addr.suburb || addr.county || '';
                    resolvedState = addr.state || '';
                  }
                }
              } catch (geoErr) {
                // Geolocation denied or unavailable
              }
            }

            // 2. IP Fallback if Geolocation couldn't retrieve city
            if (!resolvedCity) {
              try {
                const freeIp = await fetch('https://freeipapi.com/api/json');
                if (freeIp.ok) {
                  const freeData = await freeIp.json();
                  resolvedCity = freeData.cityName || '';
                  resolvedState = freeData.regionName || '';
                }
              } catch (_) {}
            }

            if (!resolvedCity) {
              try {
                const ipRes = await fetch('https://ipapi.co/json/');
                if (ipRes.ok) {
                  const ipData = await ipRes.json();
                  resolvedCity = ipData.city || '';
                  resolvedState = ipData.region || '';
                }
              } catch (_) {}
            }

            if (resolvedCity) {
              const normalizedCity = normalizeCity(resolvedCity);
              const matchedState = ALL_INDIAN_STATES.find(
                (s) => s.toLowerCase() === resolvedState.toLowerCase() ||
                       resolvedState.toLowerCase().includes(s.toLowerCase())
              ) || findStateForCity(normalizedCity) || resolvedState;

              set({
                selectedCity: normalizedCity,
                selectedState: matchedState || null,
              });

              return { city: normalizedCity, state: matchedState || '' };
            }
            return null;
          } catch (error: any) {
            console.warn('Location detection failed:', error?.message || error);
            return null;
          } finally {
            set({ isDetecting: false });
            inFlightDetection = null;
          }
        };

        inFlightDetection = runDetection();
        return inFlightDetection;
      },
    }),
    {
      name: 'location-storage',
    }
  )
);

'use client';

import React, { useState, useEffect, useRef, useMemo } from 'react';
import { 
  MapPin, 
  ChevronDown, 
  Search, 
  Check, 
  Sparkles, 
  Loader2, 
  Navigation, 
  X,
  Building2,
  Compass
} from 'lucide-react';
import { 
  INDIA_STATES_CITIES, 
  ALL_INDIAN_STATES, 
  getCitiesForState, 
  findStateForCity,
  normalizeCity
} from '@/data/indiaLocations';
import { useLocationStore } from '@/store/useLocationStore';

interface StateCitySelectorProps {
  stateValue: string;
  cityValue: string;
  onStateChange: (state: string) => void;
  onCityChange: (city: string) => void;
  autoDetectOnMount?: boolean;
  className?: string;
  labelClassName?: string;
  required?: boolean;
}

export function StateCitySelector({
  stateValue,
  cityValue,
  onStateChange,
  onCityChange,
  autoDetectOnMount = false,
  className = '',
  labelClassName = '',
  required = false,
}: StateCitySelectorProps) {
  const [stateOpen, setStateOpen] = useState(false);
  const [cityOpen, setCityOpen] = useState(false);
  const [stateSearch, setStateSearch] = useState('');
  const [citySearch, setCitySearch] = useState('');
  const [detecting, setDetecting] = useState(false);
  const [detectMsg, setDetectMsg] = useState<{ text: string; type: 'success' | 'error' | 'info' } | null>(null);

  const stateDropdownRef = useRef<HTMLDivElement>(null);
  const cityDropdownRef = useRef<HTMLDivElement>(null);

  // Close dropdowns when clicking outside
  useEffect(() => {
    function handleClickOutside(event: MouseEvent) {
      if (stateDropdownRef.current && !stateDropdownRef.current.contains(event.target as Node)) {
        setStateOpen(false);
      }
      if (cityDropdownRef.current && !cityDropdownRef.current.contains(event.target as Node)) {
        setCityOpen(false);
      }
    }
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  // Filter states
  const filteredStates = useMemo(() => {
    if (!stateSearch.trim()) return ALL_INDIAN_STATES;
    const q = stateSearch.toLowerCase();
    return ALL_INDIAN_STATES.filter((s) => s.toLowerCase().includes(q));
  }, [stateSearch]);

  // Filter cities based on selected state
  const availableCities = useMemo(() => {
    return getCitiesForState(stateValue);
  }, [stateValue]);

  const filteredCities = useMemo(() => {
    if (!citySearch.trim()) return availableCities;
    const q = citySearch.toLowerCase();
    return availableCities.filter((c) => c.toLowerCase().includes(q));
  }, [availableCities, citySearch]);

  // Unified Location Detection using useLocationStore
  const handleDetectLocation = async (isAuto = false) => {
    if (detecting) return;
    setDetecting(true);
    setDetectMsg(null);

    try {
      const result = await useLocationStore.getState().detectLocation();

      if (result && result.city) {
        const normalizedCity = normalizeCity(result.city);
        const resolvedState = result.state || findStateForCity(normalizedCity) || '';

        onCityChange(normalizedCity);
        if (resolvedState) {
          onStateChange(resolvedState);
        }

        setDetectMsg({
          text: `Detected: ${normalizedCity}${resolvedState ? ', ' + resolvedState : ''}`,
          type: 'success',
        });
      } else {
        if (!isAuto) {
          setDetectMsg({
            text: 'Could not automatically detect your location. Please select below.',
            type: 'info',
          });
        }
      }
    } catch (err: any) {
      if (!isAuto) {
        setDetectMsg({
          text: 'Location detection failed. Please choose from dropdown.',
          type: 'error',
        });
      }
    } finally {
      setDetecting(false);
      setTimeout(() => setDetectMsg(null), 5000);
    }
  };

  // Sync with useLocationStore on mount and listen to changes
  useEffect(() => {
    const store = useLocationStore.getState();
    if (!cityValue && store.selectedCity) {
      const normalizedCity = normalizeCity(store.selectedCity);
      onCityChange(normalizedCity);
      const matchedState = store.selectedState || findStateForCity(normalizedCity);
      if (matchedState && !stateValue) {
        onStateChange(matchedState);
      }
    } else if (autoDetectOnMount && !cityValue && !stateValue) {
      handleDetectLocation(true);
    }
  }, [autoDetectOnMount]);

  // Keep in sync if navbar location is switched by user
  useEffect(() => {
    const unsub = useLocationStore.subscribe((state) => {
      if (state.selectedCity && state.selectedCity !== cityValue) {
        onCityChange(state.selectedCity);
        if (state.selectedState && state.selectedState !== stateValue) {
          onStateChange(state.selectedState);
        }
      }
    });
    return () => unsub();
  }, [cityValue, stateValue, onCityChange, onStateChange]);

  const handleSelectState = (stateName: string) => {
    onStateChange(stateName);
    setStateOpen(false);
    setStateSearch('');

    // If city does not belong to new state, reset city
    if (cityValue) {
      const stateCities = getCitiesForState(stateName);
      if (!stateCities.some((c) => c.toLowerCase() === cityValue.toLowerCase())) {
        onCityChange('');
        useLocationStore.getState().setLocation(null, stateName);
      } else {
        useLocationStore.getState().setLocation(cityValue, stateName);
      }
    } else {
      useLocationStore.getState().setLocation(null, stateName);
    }
  };

  const handleSelectCity = (cityName: string) => {
    const normalized = normalizeCity(cityName);
    onCityChange(normalized);
    setCityOpen(false);
    setCitySearch('');

    // Auto-fill state if not yet selected
    const resolvedState = stateValue || findStateForCity(normalized) || '';
    if (resolvedState && !stateValue) {
      onStateChange(resolvedState);
    }

    useLocationStore.getState().setLocation(normalized, resolvedState || undefined);
  };

  return (
    <div className={`space-y-4 ${className}`}>
      {/* Auto-detect button bar */}
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-1.5 text-xs text-zinc-400 font-medium">
          <Compass size={14} className="text-red-500" />
          <span>Location Settings</span>
        </div>
        <button
          type="button"
          onClick={() => handleDetectLocation(false)}
          disabled={detecting}
          className="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-lg bg-indigo-500/10 hover:bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 transition-all hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50"
        >
          {detecting ? (
            <>
              <Loader2 size={12} className="animate-spin text-indigo-400" />
              <span>Detecting...</span>
            </>
          ) : (
            <>
              <Navigation size={12} className="text-indigo-400" />
              <span>Auto-detect Location</span>
            </>
          )}
        </button>
      </div>

      {/* Detection feedback banner */}
      {detectMsg && (
        <div
          className={`p-2.5 text-xs rounded-xl flex items-center gap-2 animate-in fade-in ${
            detectMsg.type === 'success'
              ? 'bg-emerald-500/10 border border-emerald-500/20 text-emerald-400'
              : detectMsg.type === 'error'
              ? 'bg-red-500/10 border border-red-500/20 text-red-400'
              : 'bg-zinc-800 text-zinc-300 border border-zinc-700'
          }`}
        >
          <Sparkles size={14} className="shrink-0" />
          <span>{detectMsg.text}</span>
        </div>
      )}

      {/* Two Column Grid: State & City */}
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        {/* STATE SELECTOR */}
        <div className="space-y-1.5" ref={stateDropdownRef}>
          <label className={`block text-xs font-semibold uppercase tracking-wider text-zinc-400 ${labelClassName}`}>
            State {required && <span className="text-red-400">*</span>}
          </label>
          <div className="relative">
            <button
              type="button"
              onClick={() => {
                setStateOpen(!stateOpen);
                setCityOpen(false);
              }}
              className="w-full flex items-center justify-between bg-zinc-950 border border-zinc-800 hover:border-zinc-700 focus:border-indigo-500 rounded-xl px-3.5 py-2.5 text-sm text-left transition-all shadow-sm group"
            >
              <div className="flex items-center gap-2.5 min-w-0">
                <Building2 size={16} className="text-zinc-500 group-hover:text-indigo-400 shrink-0 transition-colors" />
                <span className={`truncate ${stateValue ? 'text-white font-medium' : 'text-zinc-500'}`}>
                  {stateValue || 'Select State'}
                </span>
              </div>
              <ChevronDown
                size={16}
                className={`text-zinc-500 transition-transform duration-200 shrink-0 ml-2 ${
                  stateOpen ? 'rotate-180 text-indigo-400' : ''
                }`}
              />
            </button>

            {/* State Popover with Search Bar */}
            {stateOpen && (
              <div className="absolute z-50 left-0 right-0 mt-1.5 bg-zinc-950 border border-zinc-800 rounded-xl shadow-2xl overflow-hidden backdrop-blur-xl animate-in fade-in slide-in-from-top-2 duration-150">
                {/* Search Bar */}
                <div className="p-2 border-b border-zinc-800/80 bg-zinc-900/50">
                  <div className="relative">
                    <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500" />
                    <input
                      type="text"
                      autoFocus
                      placeholder="Search state..."
                      value={stateSearch}
                      onChange={(e) => setStateSearch(e.target.value)}
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg pl-8 pr-7 py-1.5 text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-indigo-500/60"
                    />
                    {stateSearch && (
                      <button
                        type="button"
                        onClick={() => setStateSearch('')}
                        className="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-500 hover:text-white"
                      >
                        <X size={12} />
                      </button>
                    )}
                  </div>
                </div>

                {/* State List */}
                <div className="max-h-52 overflow-y-auto overscroll-contain p-1 space-y-0.5">
                  {filteredStates.map((s) => {
                    const isSelected = stateValue?.toLowerCase() === s.toLowerCase();
                    return (
                      <button
                        key={s}
                        type="button"
                        onClick={() => handleSelectState(s)}
                        className={`w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs text-left transition-colors ${
                          isSelected
                            ? 'bg-indigo-600/20 text-indigo-300 font-semibold'
                            : 'text-zinc-300 hover:bg-zinc-900 hover:text-white'
                        }`}
                      >
                        <span>{s}</span>
                        {isSelected && <Check size={14} className="text-indigo-400 shrink-0" />}
                      </button>
                    );
                  })}
                  {filteredStates.length === 0 && (
                    <div className="p-3 text-center text-xs text-zinc-500">
                      No states match &quot;{stateSearch}&quot;
                    </div>
                  )}
                </div>
              </div>
            )}
          </div>
        </div>

        {/* CITY SELECTOR */}
        <div className="space-y-1.5" ref={cityDropdownRef}>
          <label className={`block text-xs font-semibold uppercase tracking-wider text-zinc-400 ${labelClassName}`}>
            City {required && <span className="text-red-400">*</span>}
          </label>
          <div className="relative">
            <button
              type="button"
              onClick={() => {
                setCityOpen(!cityOpen);
                setStateOpen(false);
              }}
              className="w-full flex items-center justify-between bg-zinc-950 border border-zinc-800 hover:border-zinc-700 focus:border-indigo-500 rounded-xl px-3.5 py-2.5 text-sm text-left transition-all shadow-sm group"
            >
              <div className="flex items-center gap-2.5 min-w-0">
                <MapPin size={16} className="text-zinc-500 group-hover:text-red-400 shrink-0 transition-colors" />
                <span className={`truncate ${cityValue ? 'text-white font-medium' : 'text-zinc-500'}`}>
                  {cityValue || (stateValue ? `Select city in ${stateValue}` : 'Select City')}
                </span>
              </div>
              <ChevronDown
                size={16}
                className={`text-zinc-500 transition-transform duration-200 shrink-0 ml-2 ${
                  cityOpen ? 'rotate-180 text-red-400' : ''
                }`}
              />
            </button>

            {/* City Popover with Search Bar */}
            {cityOpen && (
              <div className="absolute z-50 left-0 right-0 mt-1.5 bg-zinc-950 border border-zinc-800 rounded-xl shadow-2xl overflow-hidden backdrop-blur-xl animate-in fade-in slide-in-from-top-2 duration-150">
                {/* Search Bar */}
                <div className="p-2 border-b border-zinc-800/80 bg-zinc-900/50">
                  <div className="relative">
                    <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500" />
                    <input
                      type="text"
                      autoFocus
                      placeholder={stateValue ? `Search city in ${stateValue}...` : 'Search city...'}
                      value={citySearch}
                      onChange={(e) => setCitySearch(e.target.value)}
                      className="w-full bg-zinc-900 border border-zinc-800 rounded-lg pl-8 pr-7 py-1.5 text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-red-500/60"
                    />
                    {citySearch && (
                      <button
                        type="button"
                        onClick={() => setCitySearch('')}
                        className="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-500 hover:text-white"
                      >
                        <X size={12} />
                      </button>
                    )}
                  </div>
                </div>

                {/* City List */}
                <div className="max-h-52 overflow-y-auto overscroll-contain p-1 space-y-0.5">
                  {/* Custom city entry if user types something not in list */}
                  {citySearch.trim() && !filteredCities.some(c => c.toLowerCase() === citySearch.trim().toLowerCase()) && (
                    <button
                      type="button"
                      onClick={() => handleSelectCity(citySearch.trim())}
                      className="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-xs text-left bg-red-500/10 hover:bg-red-500/20 text-red-300 font-medium border border-red-500/20"
                    >
                      <Sparkles size={12} className="text-red-400" />
                      <span>Use &quot;{citySearch.trim()}&quot;</span>
                    </button>
                  )}

                  {filteredCities.map((c) => {
                    const isSelected = cityValue?.toLowerCase() === c.toLowerCase();
                    return (
                      <button
                        key={c}
                        type="button"
                        onClick={() => handleSelectCity(c)}
                        className={`w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs text-left transition-colors ${
                          isSelected
                            ? 'bg-red-600/20 text-red-300 font-semibold'
                            : 'text-zinc-300 hover:bg-zinc-900 hover:text-white'
                        }`}
                      >
                        <span>{c}</span>
                        {isSelected && <Check size={14} className="text-red-400 shrink-0" />}
                      </button>
                    );
                  })}

                  {filteredCities.length === 0 && !citySearch.trim() && (
                    <div className="p-3 text-center text-xs text-zinc-500">
                      No cities listed. Type your city above.
                    </div>
                  )}
                </div>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}

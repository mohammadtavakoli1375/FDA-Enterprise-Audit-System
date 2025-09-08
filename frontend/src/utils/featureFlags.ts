/**
 * Feature Flags Utility v2
 * Manages feature flags and canary rollout for citizen form v2
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

// Feature flag configuration
interface FeatureFlags {
  FEATURE_CITIZEN_FORM_V2: boolean;
  FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT: number;
  API_VERSION_CITIZEN: string;
}

// Default feature flags (fallback)
const DEFAULT_FLAGS: FeatureFlags = {
  FEATURE_CITIZEN_FORM_V2: false,
  FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT: 0,
  API_VERSION_CITIZEN: 'v1'
};

/**
 * Get feature flags from environment or API
 */
export const getFeatureFlags = async (): Promise<FeatureFlags> => {
  try {
    // Try to get from environment first
    const envFlags = {
      FEATURE_CITIZEN_FORM_V2: import.meta.env.VITE_FEATURE_CITIZEN_FORM_V2 === 'true',
      FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT: parseInt(import.meta.env.VITE_FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT || '0'),
      API_VERSION_CITIZEN: import.meta.env.VITE_API_VERSION_CITIZEN || 'v1'
    };
    
    // If environment flags are available, use them
    if (envFlags.FEATURE_CITIZEN_FORM_V2 !== undefined) {
      return envFlags;
    }
    
    // Otherwise, fetch from API
    const response = await fetch('/api/config/feature-flags', {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json'
      }
    });
    
    if (response.ok) {
      const data = await response.json();
      return data.flags || DEFAULT_FLAGS;
    }
    
    return DEFAULT_FLAGS;
    
  } catch (error) {
    console.warn('Failed to load feature flags, using defaults:', error);
    return DEFAULT_FLAGS;
  }
};

/**
 * Check if user is in canary group for citizen form v2
 */
export const isUserInCanaryGroup = (userId: string, canaryPercent: number): boolean => {
  if (canaryPercent === 0) return false;
  if (canaryPercent >= 100) return true;
  
  // Use consistent hash-based selection
  const hash = simpleHash(userId);
  const userPercent = hash % 100;
  
  return userPercent < canaryPercent;
};

/**
 * Simple hash function for consistent user selection
 */
const simpleHash = (str: string): number => {
  let hash = 0;
  for (let i = 0; i < str.length; i++) {
    const char = str.charCodeAt(i);
    hash = ((hash << 5) - hash) + char;
    hash = hash & hash; // Convert to 32-bit integer
  }
  return Math.abs(hash);
};

/**
 * Check if citizen form v2 should be enabled for user
 */
export const shouldUseCitizenFormV2 = async (userId: string): Promise<boolean> => {
  try {
    const flags = await getFeatureFlags();
    
    // If feature is disabled globally, return false
    if (!flags.FEATURE_CITIZEN_FORM_V2) {
      return false;
    }
    
    // Check if user is in canary group
    return isUserInCanaryGroup(userId, flags.FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT);
    
  } catch (error) {
    console.error('Error checking citizen form v2 eligibility:', error);
    return false;
  }
};

/**
 * Get API version for citizen endpoints
 */
export const getCitizenAPIVersion = async (): Promise<string> => {
  try {
    const flags = await getFeatureFlags();
    return flags.API_VERSION_CITIZEN;
  } catch (error) {
    console.error('Error getting citizen API version:', error);
    return 'v1';
  }
};

/**
 * Feature flag hook for React components
 */
export const useFeatureFlags = () => {
  const [flags, setFlags] = React.useState<FeatureFlags>(DEFAULT_FLAGS);
  const [loading, setLoading] = React.useState(true);
  
  React.useEffect(() => {
    getFeatureFlags()
      .then(setFlags)
      .finally(() => setLoading(false));
  }, []);
  
  return { flags, loading };
};

/**
 * Canary rollout hook for React components
 */
export const useCitizenFormV2 = (userId: string) => {
  const [enabled, setEnabled] = React.useState(false);
  const [loading, setLoading] = React.useState(true);
  
  React.useEffect(() => {
    if (userId) {
      shouldUseCitizenFormV2(userId)
        .then(setEnabled)
        .finally(() => setLoading(false));
    } else {
      setLoading(false);
    }
  }, [userId]);
  
  return { enabled, loading };
};

// React import for hooks
import React from 'react';
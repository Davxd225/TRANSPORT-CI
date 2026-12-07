import { apiRequest, resolveApiMobileUrl, tokenManager } from './apiClient';
import type { AuthUser, AuthSession } from '../types/auth';

export {
  resolvePublicApiUrl,
  resolveApiMobileUrl,
  tokenManager,
  apiRequest,
  api,
  getApiAssetUrl,
  ApiError,
} from './apiClient';

// Fonctions de compatibilité
export function getStoredSession(): AuthSession {
  const token = tokenManager.getToken();
  const user = tokenManager.getUser();
  return { token, user };
}

export function resolveLocalActivationUrl(value: unknown): string | null {
  if (typeof value !== 'string' || value.trim() === '') return null;
  if (typeof window === 'undefined') return value;

  try {
    const url = new URL(value, window.location.origin);
    const localHosts = ['localhost', '127.0.0.1', '::1'];
    if (localHosts.includes(url.hostname) && localHosts.includes(window.location.hostname)) {
      url.host = window.location.host;
    }
    return url.toString();
  } catch (error) {
    console.error('URL locale d’activation invalide:', error);
    return value;
  }
}

export async function saveSession(token: string, user: AuthUser): Promise<void> {
  await tokenManager.setToken(token);
  tokenManager.setUser(user);
}

// Fonctions spécifiques conservées pour compatibilité
export async function createCompanyBus(formData: FormData): Promise<unknown> {
  return apiRequest('api/company/buses', { method: 'POST', body: formData });
}

type LocalStationSessionResponse = {
  success: boolean;
  token?: string;
  user?: AuthUser;
  message?: string;
};

function isLocalStationSessionResponse(value: unknown): value is LocalStationSessionResponse {
  return typeof value === 'object' && value !== null && 'success' in value && typeof value.success === 'boolean';
}

export async function startLocalStationTestSession(): Promise<AuthUser> {
  const response = await fetch(resolveApiMobileUrl('local_test_station_login.php'), {
    method: 'POST',
    headers: { Accept: 'application/json' },
  });
  const payload: unknown = await response.json().catch(() => null);
  const data = isLocalStationSessionResponse(payload) ? payload : null;

  if (!response.ok || !data?.success || !data.token || !data.user) {
    throw new Error(data?.message || 'Impossible de démarrer la session de test.');
  }

  await tokenManager.setToken(data.token);
  tokenManager.setUser(data.user);
  return data.user;
}

export async function createLocalTestStation(body: unknown): Promise<unknown> {
  const token = tokenManager.getToken();
  const response = await fetch(resolveApiMobileUrl('local_test_create_station.php'), {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: JSON.stringify(body),
  });
  const data: unknown = await response.json().catch(() => null);

  if (
    !response.ok
    || typeof data !== 'object'
    || data === null
    || !('success' in data)
    || data.success !== true
    || !('station_id' in data)
    || !data.station_id
  ) {
    const message = typeof data === 'object' && data !== null && 'message' in data && typeof data.message === 'string'
      ? data.message
      : 'Impossible d’enregistrer cette gare.';
    throw new Error(message);
  }

  return data;
}

import axios, {
  AxiosError,
  AxiosInstance,
  AxiosRequestConfig,
  AxiosResponse,
} from 'axios';
import type { AuthUser } from '../types/auth';

const DEFAULT_PUBLIC_API_URL = 'http://localhost/TransportCI/public/index.php?url=';

export function resolvePublicApiUrl(): string {
  const configured = (process.env.NEXT_PUBLIC_API_URL || '').trim();
  if (configured) return configured;

  if (typeof window === 'undefined') return DEFAULT_PUBLIC_API_URL;
  if (['localhost', '127.0.0.1'].includes(window.location.hostname)) return DEFAULT_PUBLIC_API_URL;

  const pathname = window.location.pathname.replace(/\/+$/, '');
  const appRoot = pathname.endsWith('/DIRECTEUR-APP')
    ? pathname.slice(0, -'/DIRECTEUR-APP'.length)
    : pathname;

  return `${window.location.origin}${appRoot || ''}/public/index.php?url=`;
}

export function resolveApiMobileUrl(path = ''): string {
  const normalizedPath = path.replace(/^\/+/, '');
  const configured = (process.env.NEXT_PUBLIC_API_URL || '').trim();

  if (configured) {
    const base = configured.includes('/public/index.php?url=')
      ? configured.replace('/public/index.php?url=', '/api_mobile/')
      : configured.replace(/\/?$/, '/');
    return `${base}${normalizedPath}`;
  }

  if (typeof window === 'undefined' || ['localhost', '127.0.0.1'].includes(window.location.hostname)) {
    return `http://localhost/TransportCI/api_mobile/${normalizedPath}`;
  }

  const pathname = window.location.pathname.replace(/\/+$/, '');
  const appRoot = pathname.endsWith('/DIRECTEUR-APP')
    ? pathname.slice(0, -'/DIRECTEUR-APP'.length)
    : pathname;

  return `${window.location.origin}${appRoot || ''}/api_mobile/${normalizedPath}`;
}

const API_URL = resolvePublicApiUrl();
const API_ROOT = API_URL.replace(/\/public\/index\.php\?url=$/, '');
const TOKEN_KEY = 'transportci_auth_token';
const USER_KEY = 'transportci_auth_user';

function syncSsrSession(token: string): Promise<void> {
  return fetch('/api/ssr-session', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ token }),
  }).then((response) => {
    if (!response.ok) throw new Error(`Session SSR: HTTP ${response.status}`);
  });
}

function clearSsrSession(): Promise<void> {
  return fetch('/api/ssr-session', { method: 'DELETE' }).then((response) => {
    if (!response.ok) throw new Error(`Session SSR: HTTP ${response.status}`);
  });
}

function parseStoredUser(rawUser: string | null): AuthUser | null {
  if (!rawUser) return null;
  const parsed: unknown = JSON.parse(rawUser);
  return typeof parsed === 'object' && parsed !== null && 'role' in parsed && typeof parsed.role === 'string'
    ? parsed as AuthUser
    : null;
}

export const tokenManager = {
  getToken(): string | null {
    try {
      const previewSession = sessionStorage.getItem('transportci_preview_session');
      if (previewSession) {
        const parsed: unknown = JSON.parse(previewSession);
        if (
          typeof parsed === 'object'
          && parsed !== null
          && 'token' in parsed
          && typeof parsed.token === 'string'
        ) {
          return parsed.token;
        }
      }

      return localStorage.getItem(TOKEN_KEY) || localStorage.getItem('transportci_token');
    } catch (error) {
      console.error('Erreur lecture token:', error);
      return null;
    }
  },

  setToken(token: string): Promise<void> {
    try {
      localStorage.setItem(TOKEN_KEY, token);
      localStorage.setItem('transportci_token', token);
      return syncSsrSession(token);
    } catch (error) {
      console.error('Erreur sauvegarde token:', error);
      throw error;
    }
  },

  removeToken(): void {
    try {
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem('transportci_token');
      void clearSsrSession().catch((error: unknown) => {
        console.error('Impossible de supprimer la session SSR:', error);
      });
    } catch (error) {
      console.error('Erreur suppression token:', error);
    }
  },

  getUser(): AuthUser | null {
    try {
      const previewSession = sessionStorage.getItem('transportci_preview_session');
      if (previewSession) {
        const parsed: unknown = JSON.parse(previewSession);
        if (
          typeof parsed === 'object'
          && parsed !== null
          && 'user' in parsed
          && typeof parsed.user === 'object'
          && parsed.user !== null
          && 'role' in parsed.user
          && typeof parsed.user.role === 'string'
        ) {
          return parsed.user as AuthUser;
        }
      }

      return parseStoredUser(localStorage.getItem(USER_KEY) || localStorage.getItem('transportci_user'));
    } catch (error) {
      console.error('Erreur lecture user:', error);
      return null;
    }
  },

  setUser(user: AuthUser): void {
    try {
      const serialized = JSON.stringify(user);
      localStorage.setItem(USER_KEY, serialized);
      localStorage.setItem('transportci_user', serialized);
    } catch (error) {
      console.error('Erreur sauvegarde user:', error);
    }
  },

  syncSsrSession,
  clearSsrSession,

  removeUser(): void {
    try {
      localStorage.removeItem(USER_KEY);
      localStorage.removeItem('transportci_user');
    } catch (error) {
      console.error('Erreur suppression user:', error);
    }
  },

  clearSession(): void {
    this.removeToken();
    this.removeUser();
  },
};

type ApiErrorOptions = {
  status?: number;
  isNetworkError?: boolean;
  isInvalidResponse?: boolean;
  isAuthError?: boolean;
};

export class ApiError extends Error {
  status: number;
  isNetworkError: boolean;
  isInvalidResponse: boolean;
  isAuthError: boolean;

  constructor(message: string, options: ApiErrorOptions = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = options.status ?? 0;
    this.isNetworkError = options.isNetworkError ?? false;
    this.isInvalidResponse = options.isInvalidResponse ?? false;
    this.isAuthError = options.isAuthError ?? false;
  }
}

const axiosInstance: AxiosInstance = axios.create({
  baseURL: API_URL,
  timeout: 30000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

axiosInstance.interceptors.request.use(
  (config) => {
    const token = tokenManager.getToken();
    if (token) config.headers.Authorization = `Bearer ${token}`;
    return config;
  },
  (error: unknown) => Promise.reject(error),
);

axiosInstance.interceptors.response.use(
  (response: AxiosResponse) => response,
  (error: AxiosError<{ message?: unknown }>) => {
    if (!error.response) {
      throw new ApiError('Impossible de contacter le serveur. Vérifiez votre connexion.', {
        isNetworkError: true,
      });
    }

    const { status, data } = error.response;
    if (status === 401) {
      tokenManager.clearSession();
      throw new ApiError('Session expirée. Veuillez vous reconnecter.', { status, isAuthError: true });
    }
    if (status === 403) {
      throw new ApiError('Accès refusé. Permissions insuffisantes.', { status, isAuthError: true });
    }
    if (status === 404) throw new ApiError('Ressource non trouvée.', { status });
    if (status >= 500) throw new ApiError('Erreur serveur. Veuillez réessayer plus tard.', { status });

    const message = typeof data?.message === 'string' ? data.message : `Erreur (${status}).`;
    throw new ApiError(message, { status });
  },
);

type ApiRequestOptions = Omit<AxiosRequestConfig, 'url' | 'data' | 'auth'> & {
  body?: unknown;
  auth?: boolean;
  skipAuth?: boolean;
};

export async function apiRequest<T>(
  path: string,
  { method = 'GET', body, auth = true, skipAuth = false, ...config }: ApiRequestOptions = {},
): Promise<T> {
  if (!API_URL) throw new Error('L’adresse de l’API n’est pas configurée.');

  const headers: AxiosRequestConfig['headers'] = { Accept: 'application/json', ...config.headers };
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;
  if (body !== undefined && !isFormData) headers['Content-Type'] = 'application/json';

  if (!skipAuth && auth) {
    const token = tokenManager.getToken();
    if (token) headers.Authorization = `Bearer ${token}`;
  }

  const [endpoint, query = ''] = path.split('?', 2);
  const route = endpoint.replace(/^\/+/, '');
  const queryString = new URLSearchParams(query).toString();
  const requestUrl = API_URL.includes('?url=')
    ? `${API_URL}${route}${queryString ? `&${queryString}` : ''}`
    : `${API_URL}${endpoint}${queryString ? `${endpoint.includes('?') ? '&' : '?'}${queryString}` : ''}`;

  try {
    const response = await axiosInstance.request<T>({
      ...config,
      url: requestUrl,
      method,
      headers,
      data: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
    });
    return response.data;
  } catch (error) {
    if (error instanceof ApiError) throw error;
    throw new ApiError('Une erreur inattendue est survenue.', { isInvalidResponse: true });
  }
}

type ApiMethodOptions = Omit<ApiRequestOptions, 'method' | 'body'>;

export const api = {
  get: <T>(path: string, config?: ApiMethodOptions) => apiRequest<T>(path, { ...config, method: 'GET' }),
  post: <T>(path: string, data?: unknown, config?: ApiMethodOptions) =>
    apiRequest<T>(path, { ...config, method: 'POST', body: data }),
  put: <T>(path: string, data?: unknown, config?: ApiMethodOptions) =>
    apiRequest<T>(path, { ...config, method: 'PUT', body: data }),
  patch: <T>(path: string, data?: unknown, config?: ApiMethodOptions) =>
    apiRequest<T>(path, { ...config, method: 'PATCH', body: data }),
  delete: <T>(path: string, config?: ApiMethodOptions) => apiRequest<T>(path, { ...config, method: 'DELETE' }),
};

export function getApiAssetUrl(path: string | null | undefined): string {
  if (!path) return '';
  if (/^https?:\/\//i.test(path)) return path;
  return `${API_ROOT}${path.startsWith('/') ? path : `/${path}`}`;
}

export default axiosInstance;

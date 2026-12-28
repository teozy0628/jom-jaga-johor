import AsyncStorage from '@react-native-async-storage/async-storage';
import Constants from 'expo-constants';
import { Platform } from 'react-native';
import type {
  AdminDashboardData,
  AdminResourcesData,
  AiTriagePreview,
  Attraction,
  Authority,
  Category,
  Complaint,
  ComplaintStats,
  MetaBootstrap,
  NotificationItem,
  User,
} from '../types';

const TOKEN_KEY = 'jjj_sanctum_token';
const CUSTOM_URL_KEY = 'jjj_api_base_url';
const PRODUCTION_API_URL = 'https://jom-jaga-johor-production.up.railway.app/api/v1';

function normalizeApiUrl(raw: string): string {
  let clean = raw.trim().replace(/\/+$/, '');
  if (!clean) return detectDefaultBaseUrl();

  if (!/^https?:\/\//i.test(clean)) {
    const isLocalHost =
      /^(localhost|127\.0\.0\.1|10\.\d+\.\d+\.\d+|192\.168\.\d+\.\d+|172\.(1[6-9]|2\d|3[01])\.\d+\.\d+)(:\d+)?(\/|$)/i.test(
        clean
      );
    clean = `${isLocalHost ? 'http' : 'https'}://${clean}`;
  }

  if (!/\/api\/v1$/i.test(clean)) {
    clean = clean.replace(/\/api$/i, '');
    clean = `${clean}/api/v1`;
  }

  return clean;
}

function detectDefaultBaseUrl(): string {
  const envUrl = process.env.EXPO_PUBLIC_API_URL;
  if (envUrl && envUrl.trim().length > 0) {
    return normalizeApiUrl(envUrl);
  }

  const hostUri = Constants.expoConfig?.hostUri;
  if (hostUri) {
    const host = hostUri.split(':')[0];
    if (host && host !== '127.0.0.1' && host !== 'localhost') {
      return `http://${host}:8000/api/v1`;
    }
  }

  if (Platform.OS === 'android') {
    return __DEV__ ? 'http://10.0.2.2:8000/api/v1' : PRODUCTION_API_URL;
  }

  return __DEV__ ? 'http://127.0.0.1:8000/api/v1' : PRODUCTION_API_URL;
}

let cachedBaseUrl: string | null = null;
let cachedToken: string | null = null;

export async function getApiBaseUrl(): Promise<string> {
  if (cachedBaseUrl) return cachedBaseUrl;
  const saved = await AsyncStorage.getItem(CUSTOM_URL_KEY);
  const envUrl = process.env.EXPO_PUBLIC_API_URL?.trim();
  // Automatically clear stale quick-tunnel or emulator overrides in standalone APK builds
  if (
    saved &&
    envUrl &&
    /^https:\/\//i.test(envUrl) &&
    (/trycloudflare\.com/i.test(saved) || /^http:\/\/(10\.0\.2\.2|127\.0\.0\.1|localhost)(:\d+)?/i.test(saved))
  ) {
    await AsyncStorage.removeItem(CUSTOM_URL_KEY);
    cachedBaseUrl = normalizeApiUrl(envUrl);
    return cachedBaseUrl;
  }
  cachedBaseUrl = saved ? normalizeApiUrl(saved) : detectDefaultBaseUrl();
  return cachedBaseUrl;
}

export async function setApiBaseUrl(url: string): Promise<string> {
  const clean = normalizeApiUrl(url);
  cachedBaseUrl = clean;
  await AsyncStorage.setItem(CUSTOM_URL_KEY, clean);
  return clean;
}

export async function resetApiBaseUrl(): Promise<string> {
  await AsyncStorage.removeItem(CUSTOM_URL_KEY);
  cachedBaseUrl = detectDefaultBaseUrl();
  return cachedBaseUrl;
}

export async function getAuthToken(): Promise<string | null> {
  if (cachedToken) return cachedToken;
  cachedToken = await AsyncStorage.getItem(TOKEN_KEY);
  return cachedToken;
}

export async function setAuthToken(token: string | null): Promise<void> {
  cachedToken = token;
  if (token) {
    await AsyncStorage.setItem(TOKEN_KEY, token);
  } else {
    await AsyncStorage.removeItem(TOKEN_KEY);
  }
}

async function request<T>(
  path: string,
  options: RequestInit = {},
  requiresAuth = false
): Promise<T> {
  const baseUrl = await getApiBaseUrl();
  const token = await getAuthToken();

  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...((options.headers as Record<string, string>) || {}),
  };

  if (!(options.body instanceof FormData) && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  } else if (requiresAuth) {
    throw new Error('Please sign in first.');
  }

  const controller = new AbortController();
  const timeoutMs = options.body instanceof FormData ? 45000 : 12000;
  const timer = setTimeout(() => controller.abort(), timeoutMs);

  let response: Response;
  try {
    response = await fetch(`${baseUrl}${path}`, {
      ...options,
      headers,
      signal: controller.signal,
    });
  } catch (err: unknown) {
    if (err instanceof Error && err.name === 'AbortError') {
      throw new Error(`Connection timed out reaching ${baseUrl}. Check Wi-Fi or API Server Settings.`);
    }
    throw new Error(
      `Cannot reach server (${baseUrl}). Ensure Laravel is running or switch to a public HTTPS URL in API Server Settings.`
    );
  } finally {
    clearTimeout(timer);
  }

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    const firstError =
      data?.errors && typeof data.errors === 'object'
        ? (Object.values(data.errors).flat()[0] as string)
        : null;
    throw new Error(firstError || data?.message || `Request failed (${response.status})`);
  }

  return data as T;
}

type UploadFileItem = { uri: string; name: string; type: string; file?: Blob };

async function appendImagesToFormData(
  formData: FormData,
  fieldName: string,
  images: UploadFileItem[]
): Promise<void> {
  for (let i = 0; i < images.length; i++) {
    const img = images[i];
    const safeName =
      (img.name || `photo_${i}.jpg`)
        .replace(/[^a-zA-Z0-9._-]+/g, '_')
        .replace(/^_+|_+$/g, '') || `photo_${i}.jpg`;

    if (Platform.OS === 'web' && img.file) {
      formData.append(fieldName, img.file, safeName);
    } else if (Platform.OS === 'web') {
      const blobRes = await fetch(img.uri);
      const blob = await blobRes.blob();
      formData.append(fieldName, blob, safeName);
    } else {
      const normalizedUri =
        Platform.OS === 'android' &&
        !img.uri.startsWith('file://') &&
        !img.uri.startsWith('content://') &&
        !img.uri.startsWith('http')
          ? `file://${img.uri}`
          : img.uri;

      formData.append(fieldName, {
        uri: normalizedUri,
        name: safeName,
        type: img.type || 'image/jpeg',
      } as unknown as Blob);
    }
  }
}

/**
 * Use XMLHttpRequest for native multipart FormData uploads so Android OkHttp
 * reliably streams photo files without fetch/AbortController HTTP/2 drops.
 */
async function uploadMultipart<T>(
  path: string,
  formData: FormData,
  requiresAuth = true
): Promise<T> {
  if (Platform.OS === 'web') {
    return request<T>(path, { method: 'POST', body: formData }, requiresAuth);
  }

  const baseUrl = await getApiBaseUrl();
  const token = await getAuthToken();

  if (!token && requiresAuth) {
    throw new Error('Please sign in first.');
  }

  const runOnce = () =>
    new Promise<T>((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', `${baseUrl}${path}`);
      xhr.timeout = 45000;
      xhr.setRequestHeader('Accept', 'application/json');
      if (token) {
        xhr.setRequestHeader('Authorization', `Bearer ${token}`);
      }

      xhr.onload = () => {
        let data: Record<string, unknown> = {};
        try {
          data = xhr.responseText ? (JSON.parse(xhr.responseText) as Record<string, unknown>) : {};
        } catch {
          data = {};
        }

        if (xhr.status >= 200 && xhr.status < 300) {
          resolve(data as T);
          return;
        }

        const errors = data.errors as Record<string, unknown> | undefined;
        const firstError =
          errors && typeof errors === 'object'
            ? (Object.values(errors).flat()[0] as string | undefined)
            : undefined;
        const msg = typeof data.message === 'string' ? data.message : undefined;
        const err = new Error(firstError || msg || `Upload failed (${xhr.status})`);
        (err as Error & { isHttpError?: boolean }).isHttpError = true;
        reject(err);
      };

      xhr.ontimeout = () => {
        reject(new Error(`Upload timed out reaching ${baseUrl}. Please retry on stable internet.`));
      };

      xhr.onerror = () => {
        reject(
          new Error(
            `Photo upload failed reaching ${baseUrl}. Please check connection or try another photo.`
          )
        );
      };

      xhr.send(formData);
    });

  try {
    return await runOnce();
  } catch (err: unknown) {
    // Retry once on transient OkHttp keep-alive / edge socket reset, never on HTTP 4xx/5xx validation replies
    if (err instanceof Error && (err as Error & { isHttpError?: boolean }).isHttpError) {
      throw err;
    }
    return await runOnce();
  }
}

export const api = {
  probeHealth: async (
    overrideUrl?: string
  ): Promise<{ ok: boolean; endpoint: string; latencyMs: number; message?: string }> => {
    const endpoint = overrideUrl ? normalizeApiUrl(overrideUrl) : await getApiBaseUrl();
    const start = Date.now();
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 5000);
    try {
      const res = await fetch(`${endpoint}/health`, {
        headers: { Accept: 'application/json' },
        signal: controller.signal,
      });
      const latencyMs = Date.now() - start;
      if (!res.ok) {
        return { ok: false, endpoint, latencyMs, message: `HTTP ${res.status}` };
      }
      return { ok: true, endpoint, latencyMs };
    } catch (err: unknown) {
      const latencyMs = Date.now() - start;
      return {
        ok: false,
        endpoint,
        latencyMs,
        message: err instanceof Error ? err.message : 'Unreachable',
      };
    } finally {
      clearTimeout(timer);
    }
  },

  getMeta: () => request<MetaBootstrap>('/meta'),

  getAttractions: (params: { district_id?: number | null; search?: string; page?: number } = {}) => {
    const qs = new URLSearchParams();
    if (params.district_id) qs.set('district_id', String(params.district_id));
    if (params.search) qs.set('search', params.search);
    if (params.page) qs.set('page', String(params.page));
    const query = qs.toString();
    return request<{ status: string; data: Attraction[]; meta: { current_page: number; last_page: number; total: number } }>(
      `/attractions${query ? `?${query}` : ''}`
    );
  },

  getAttraction: (id: number) => request<{ status: string; data: Attraction }>(`/attractions/${id}`),

  trackComplaint: (complaintNo: string) =>
    request<{ status: string; data: Complaint }>(`/track/${encodeURIComponent(complaintNo.trim())}`),

  login: (payload: { email: string; password: string; device_name?: string }) =>
    request<{ status: string; token: string; user: User }>('/auth/login', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  register: (payload: {
    name: string;
    email: string;
    phone?: string;
    password: string;
    password_confirmation: string;
    device_name?: string;
  }) =>
    request<{ status: string; token: string; user: User }>('/auth/register', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  me: () =>
    request<{ status: string; user: User; unread_notifications: number }>('/auth/me', {}, true),

  updateProfile: (payload: {
    name: string;
    phone?: string;
    current_password?: string;
    new_password?: string;
    new_password_confirmation?: string;
  }) =>
    request<{ status: string; message: string; user: User }>(
      '/auth/profile',
      { method: 'PUT', body: JSON.stringify(payload) },
      true
    ),

  logout: () =>
    request<{ status: string; message: string }>('/auth/logout', { method: 'POST' }, true),

  forgotPassword: (email: string) =>
    request<{ status: string; message: string; demo_reset_code?: string }>('/auth/forgot-password', {
      method: 'POST',
      body: JSON.stringify({ email }),
    }),

  resetPassword: (payload: {
    email: string;
    code: string;
    password: string;
    password_confirmation: string;
  }) =>
    request<{ status: string; message: string }>('/auth/reset-password', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  getComplaints: (params: { status?: string; search?: string; page?: number } = {}) => {
    const qs = new URLSearchParams();
    if (params.status) qs.set('status', params.status);
    if (params.search) qs.set('search', params.search);
    if (params.page) qs.set('page', String(params.page));
    const query = qs.toString();
    return request<{
      status: string;
      stats: ComplaintStats;
      data: Complaint[];
      meta: { current_page: number; last_page: number; total: number };
    }>(`/complaints${query ? `?${query}` : ''}`, {}, true);
  },

  getComplaint: (id: number) =>
    request<{ status: string; data: Complaint }>(`/complaints/${id}`, {}, true),

  analyzeWithAi: (payload: {
    description: string;
    location?: string;
    attraction_id?: number | null;
    latitude?: number;
    longitude?: number;
  }) =>
    request<{ status: string; data: AiTriagePreview }>(
      '/complaints/ai-analyze',
      {
        method: 'POST',
        body: JSON.stringify(payload),
      },
      true
    ),

  checkDuplicates: (payload: {
    latitude: number;
    longitude: number;
    category_id?: number | null;
    description?: string;
  }) =>
    request<{
      status: string;
      found: boolean;
      master: {
        id: number;
        complaint_no: string;
        status: string;
        location: string;
        category_name?: string;
        authority_name?: string;
        distance_meters: number;
        created_at_human?: string;
      } | null;
    }>(
      '/complaints/check-duplicates',
      {
        method: 'POST',
        body: JSON.stringify(payload),
      },
      true
    ),

  chatbotMessage: (payload: {
    message: string;
    locale?: string;
    latitude?: number;
    longitude?: number;
  }) =>
    request<{
      status: string;
      intent: 'report_intake' | 'attraction_info' | 'general_help';
      language: string;
      reply: string;
      suggestions?: Array<{ label: string; prompt: string }>;
      draft?: {
        description: string;
        category_id: number;
        category_name: string;
        authority_name: string;
        priority: string;
        attraction_id?: number | null;
        location: string;
        latitude: number;
        longitude: number;
      } | null;
    }>('/chatbot/message', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  chatbotSubmitReport: async (payload: {
    description: string;
    location?: string;
    category_id?: number | null;
    attraction_id?: number | null;
    latitude: number;
    longitude: number;
    images: Array<{ uri: string; name: string; type: string; file?: Blob }>;
  }) => {
    const formData = new FormData();
    formData.append('description', payload.description);
    if (payload.location) formData.append('location', payload.location);
    if (payload.category_id) formData.append('category_id', String(payload.category_id));
    if (payload.attraction_id) formData.append('attraction_id', String(payload.attraction_id));
    formData.append('latitude', String(payload.latitude));
    formData.append('longitude', String(payload.longitude));

    await appendImagesToFormData(formData, 'images[]', payload.images);

    return uploadMultipart<{
      status: string;
      message: string;
      duplicate_master?: { id: number; complaint_no: string; distance_meters: number } | null;
      data: Complaint;
    }>('/chatbot/report', formData, true);
  },

  submitComplaint: async (payload: {
    category_id?: number | null;
    auto_classify: boolean;
    attraction_id?: number | null;
    location: string;
    latitude: number;
    longitude: number;
    description: string;
    images: Array<{ uri: string; name: string; type: string; file?: Blob }>;
  }) => {
    const formData = new FormData();
    formData.append('auto_classify', payload.auto_classify ? '1' : '0');
    if (payload.category_id) {
      formData.append('category_id', String(payload.category_id));
    }
    if (payload.attraction_id) {
      formData.append('attraction_id', String(payload.attraction_id));
    }
    formData.append('location', payload.location);
    formData.append('latitude', String(payload.latitude));
    formData.append('longitude', String(payload.longitude));
    formData.append('description', payload.description);

    await appendImagesToFormData(formData, 'images[]', payload.images);

    return uploadMultipart<{
      status: string;
      message: string;
      duplicate_master?: { id: number; complaint_no: string; distance_meters: number } | null;
      data: Complaint;
    }>('/complaints', formData, true);
  },

  getNotifications: () =>
    request<{
      status: string;
      unread_count: number;
      data: NotificationItem[];
    }>('/notifications', {}, true),

  markNotificationRead: (id: number) =>
    request<{ status: string }>(`/notifications/${id}/read`, { method: 'POST' }, true),

  markAllNotificationsRead: () =>
    request<{ status: string }>('/notifications/read-all', { method: 'POST' }, true),

  registerPushToken: (payload: {
    expo_push_token: string;
    platform?: string;
    device_name?: string;
  }) =>
    request<{ status: string; message: string }>('/push-tokens', {
      method: 'POST',
      body: JSON.stringify(payload),
    }, true),

  unregisterPushToken: (expo_push_token: string) =>
    request<{ status: string; message: string }>('/push-tokens', {
      method: 'DELETE',
      body: JSON.stringify({ expo_push_token }),
    }, true),

  admin: {
    getDashboard: () =>
      request<{ status: string } & AdminDashboardData>('/admin/dashboard', {}, true),

    getComplaints: (
      params: {
        search?: string;
        status?: string;
        priority?: string;
        sla_overdue?: boolean;
        district_id?: number | null;
        authority_id?: number | null;
        page?: number;
      } = {}
    ) => {
      const qs = new URLSearchParams();
      if (params.search) qs.set('search', params.search);
      if (params.status) qs.set('status', params.status);
      if (params.priority) qs.set('priority', params.priority);
      if (params.sla_overdue) qs.set('sla_overdue', '1');
      if (params.district_id) qs.set('district_id', String(params.district_id));
      if (params.authority_id) qs.set('authority_id', String(params.authority_id));
      if (params.page) qs.set('page', String(params.page));
      const q = qs.toString();
      return request<{
        status: string;
        sla_overdue_count?: number;
        data: Complaint[];
        meta: { current_page: number; last_page: number; total: number };
      }>(`/admin/complaints${q ? `?${q}` : ''}`, {}, true);
    },

    exportCsv: (params: {
      search?: string;
      status?: string;
      priority?: string;
      sla_overdue?: boolean;
    } = {}) => {
      const qs = new URLSearchParams();
      if (params.search) qs.set('search', params.search);
      if (params.status) qs.set('status', params.status);
      if (params.priority) qs.set('priority', params.priority);
      if (params.sla_overdue) qs.set('sla_overdue', '1');
      const q = qs.toString();
      return request<{ status: string; filename: string; count: number; csv: string }>(
        `/admin/complaints/export${q ? `?${q}` : ''}`,
        {},
        true
      );
    },

    getComplaint: (id: number) =>
      request<{ status: string; data: Complaint }>(`/admin/complaints/${id}`, {}, true),

    assignAuthority: (id: number, payload: { authority_id: number; remarks?: string }) =>
      request<{ status: string; message: string; data: Complaint }>(
        `/admin/complaints/${id}/assign`,
        { method: 'POST', body: JSON.stringify(payload) },
        true
      ),

    updateStatus: async (
      id: number,
      payload: {
        status: string;
        remarks: string;
        resolution_caption?: string;
        after_images?: Array<{ uri: string; name: string; type: string; file?: Blob }>;
      }
    ) => {
      if (payload.after_images && payload.after_images.length > 0) {
        const formData = new FormData();
        formData.append('status', payload.status);
        formData.append('remarks', payload.remarks);
        if (payload.resolution_caption) {
          formData.append('resolution_caption', payload.resolution_caption);
        }
        await appendImagesToFormData(formData, 'after_images[]', payload.after_images);
        return uploadMultipart<{ status: string; message: string; data: Complaint }>(
          `/admin/complaints/${id}/status`,
          formData,
          true
        );
      }

      return request<{ status: string; message: string; data: Complaint }>(
        `/admin/complaints/${id}/status`,
        {
          method: 'POST',
          body: JSON.stringify({
            status: payload.status,
            remarks: payload.remarks,
            resolution_caption: payload.resolution_caption,
          }),
        },
        true
      );
    },

    runAiTriage: (id: number, apply = false) =>
      request<{ status: string; message: string; data: Complaint }>(
        `/admin/complaints/${id}/ai-triage`,
        { method: 'POST', body: JSON.stringify({ apply }) },
        true
      ),

    batchAiTriage: () =>
      request<{ status: string; message: string; processed_count: number }>(
        '/admin/complaints/batch-triage',
        { method: 'POST' },
        true
      ),

    getResources: () =>
      request<{ status: string } & AdminResourcesData>('/admin/resources', {}, true),

    createAttraction: (payload: {
      district_id: number;
      attraction_name: string;
      location: string;
      latitude?: number;
      longitude?: number;
      description?: string;
      image_url?: string;
    }) =>
      request<{ status: string; message: string; data: Attraction }>(
        '/admin/attractions',
        { method: 'POST', body: JSON.stringify(payload) },
        true
      ),

    updateAttraction: (
      id: number,
      payload: {
        district_id: number;
        attraction_name: string;
        location: string;
        latitude?: number;
        longitude?: number;
        description?: string;
        image_url?: string;
      }
    ) =>
      request<{ status: string; message: string; data: Attraction }>(
        `/admin/attractions/${id}`,
        { method: 'PUT', body: JSON.stringify(payload) },
        true
      ),

    deleteAttraction: (id: number) =>
      request<{ status: string; message: string }>(`/admin/attractions/${id}`, { method: 'DELETE' }, true),

    createAuthority: (payload: {
      district_id: number;
      authority_name: string;
      contact_info?: string;
    }) =>
      request<{ status: string; message: string; data: Authority }>(
        '/admin/authorities',
        { method: 'POST', body: JSON.stringify(payload) },
        true
      ),

    updateAuthority: (
      id: number,
      payload: {
        district_id: number;
        authority_name: string;
        contact_info?: string;
      }
    ) =>
      request<{ status: string; message: string; data: Authority }>(
        `/admin/authorities/${id}`,
        { method: 'PUT', body: JSON.stringify(payload) },
        true
      ),

    deleteAuthority: (id: number) =>
      request<{ status: string; message: string }>(`/admin/authorities/${id}`, { method: 'DELETE' }, true),

    createCategory: (payload: { category_name: string; description?: string }) =>
      request<{ status: string; message: string; data: Category }>(
        '/admin/categories',
        { method: 'POST', body: JSON.stringify(payload) },
        true
      ),

    updateCategory: (id: number, payload: { category_name: string; description?: string }) =>
      request<{ status: string; message: string; data: Category }>(
        `/admin/categories/${id}`,
        { method: 'PUT', body: JSON.stringify(payload) },
        true
      ),

    deleteCategory: (id: number) =>
      request<{ status: string; message: string }>(`/admin/categories/${id}`, { method: 'DELETE' }, true),
  },
};

import { api } from './apiClient';

// ==========================================
// 🚌 Gestion des trajets (Admin)
// ==========================================

type QueryParams = Record<string, string | number | boolean | undefined>;

function serializeQuery(params: QueryParams): string {
  const query = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined) query.set(key, String(value));
  });
  return query.toString();
}

export async function getAllTrips(params: QueryParams = {}): Promise<unknown> {
  return api.get(`/api/admin/trips&${serializeQuery(params)}`);
}

export async function createTrip(tripData: unknown): Promise<unknown> {
  return api.post('/api/admin/trips', tripData);
}

export async function updateTrip(tripId: number | string, tripData: unknown): Promise<unknown> {
  return api.put(`/api/admin/trips/${tripId}`, tripData);
}

export async function deleteTrip(tripId: number | string): Promise<unknown> {
  return api.delete(`/api/admin/trips/${tripId}`);
}

// ==========================================
// 🎫 Gestion des réservations (Admin)
// ==========================================

export async function getAllBookings(params: QueryParams = {}): Promise<unknown> {
  return api.get(`/api/admin/bookings&${serializeQuery(params)}`);
}

export async function getBookingDetails(bookingId: number | string): Promise<unknown> {
  return api.get(`/api/admin/bookings/${bookingId}`);
}

export async function updateBookingStatus(bookingId: number | string, status: string): Promise<unknown> {
  return api.put(`/api/admin/bookings/${bookingId}/status`, { status });
}

export async function cancelBooking(bookingId: number | string): Promise<unknown> {
  return api.post(`/api/admin/bookings/${bookingId}/cancel`);
}

// ==========================================
// 📊 Statistiques (Admin)
// ==========================================

export async function getDashboardStats(): Promise<unknown> {
  return api.get('/api/admin/stats');
}

export async function getRevenueStats(params: QueryParams = {}): Promise<unknown> {
  return api.get(`/api/admin/stats/revenue&${serializeQuery(params)}`);
}

// ==========================================
// 🏢 Gestion des compagnies (Admin)
// ==========================================

export async function getAllCompanies(): Promise<unknown> {
  return api.get('/api/admin/companies');
}

export async function approveCompany(companyId: number | string): Promise<unknown> {
  return api.put(`/api/admin/companies/${companyId}/approve`);
}

export async function suspendCompany(companyId: number | string): Promise<unknown> {
  return api.put(`/api/admin/companies/${companyId}/suspend`);
}

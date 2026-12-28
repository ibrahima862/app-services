import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

export interface Order {
  id: string; number: string; status: 'SENT' | 'ACCEPTED' | 'REFUSED' | 'CANCELLED' | 'RECEIVED'
    | 'CHECKING' | 'CLEANING' | 'IRONING' | 'CLEANED' | 'READY' | 'COMPLETED' | 'EXPIRED';
  pickup_code: string | null;
  payment: { method: 'wave' | 'cash'; status: 'PENDING' | 'DECLARED' | 'CONFIRMED' | 'REJECTED' } | null;
  wave_link: string | null;
  total: number; address: string | null; refusal_reason: string | null;
  inbound_mode: string; outbound_mode: string;
  client_name: string; client_phone: string; pressing_name: string;
  mission: {
    id: string; leg: 'PICKUP' | 'RETURN'; status: MissionStatus; code?: string | null;
    courier: { name: string; phone: string } | null; item_count: number | null;
    applications?: { id: string; full_name: string; vehicle_type: string; completed: number; rating: number | null }[];
  } | null;
  items: { name: string; quantity: number; unit_price: number }[];
}

export type MissionStatus = 'PUBLISHED' | 'ASSIGNED' | 'COLLECTED' | 'DELIVERED';
export interface Job {
  id: string; leg: 'PICKUP' | 'RETURN'; number: string; status: MissionStatus; scheduled_at: string; net: number; applied?: boolean;
  pressing_name: string; pressing_address: string;
  client_name?: string; client_phone?: string; client_address?: string; cash_to_collect?: number | null; order_id: string;
}

@Injectable({ providedIn: 'root' })
export class OrderService {
  private http = inject(HttpClient);
  create(data: object) { return this.http.post('/api/orders', data); }
  list(pressing: boolean) { return this.http.get<Order[]>(pressing ? '/api/pressing/orders' : '/api/orders'); }
  cancel(id: string) { return this.http.post(`/api/orders/${id}/cancel`, {}); }
  decide(id: string, decision: string, reason: string) {
    return this.http.post(`/api/pressing/orders/${id}/decision`, { decision, reason });
  }
  publish(orderId: string, scheduled_at: string) { return this.http.post(`/api/pressing/orders/${orderId}/mission`, { scheduled_at }); }
  select(id: string, application_id: string) { return this.http.post(`/api/pressing/missions/${id}/select`, { application_id }); }
  receive(id: string, received_count: string, anomalies: string) {
    return this.http.post(`/api/pressing/missions/${id}/receive`, { received_count, anomalies });
  }
  courier() { return this.http.get<{ available: boolean; validation_status: string }>('/api/livreur/me'); }
  setAvailable(available: boolean) { return this.http.patch('/api/livreur/availability', { available }); }
  jobs(mine: boolean) { return this.http.get<Job[]>(mine ? '/api/livreur/missions' : '/api/livreur/missions/available'); }
  apply(id: string) { return this.http.post(`/api/livreur/missions/${id}/apply`, {}); }
  collect(id: string, code: string, item_count: string) {
    return this.http.post(`/api/livreur/missions/${id}/collect`, { code, item_count });
  }
  receiveDropoff(id: string, received_count: string) { return this.http.post(`/api/pressing/orders/${id}/received`, { received_count }); }
  advance(id: string, status: string) { return this.http.post(`/api/pressing/orders/${id}/status`, { status }); }
  handToClient(id: string, code: string) { return this.http.post(`/api/pressing/orders/${id}/handover`, { code }); }
  handToCourier(missionId: string) { return this.http.post(`/api/pressing/missions/${missionId}/handover`, {}); }
  deliver(id: string, code: string) { return this.http.post(`/api/livreur/missions/${id}/deliver`, { code }); }
  pay(id: string, method: 'wave' | 'cash', reference = '') { return this.http.post(`/api/orders/${id}/payment`, { method, reference }); }
  paymentsToCheck() { return this.http.get<{ id: string; number: string; amount: number; reference: string }[]>('/api/admin/payments'); }
  decidePayment(id: string, decision: string) { return this.http.post(`/api/admin/payments/${id}/decision`, { decision }); }
  withdraw(id: string, reason: string) { return this.http.post(`/api/livreur/missions/${id}/withdraw`, { reason }); }
  removeCourier(id: string, reason: string) { return this.http.post(`/api/pressing/missions/${id}/release`, { reason }); }
  reschedule(id: string, scheduled_at: string) { return this.http.post(`/api/pressing/missions/${id}/reschedule`, { scheduled_at }); }
  locked() { return this.http.get<{ id: string; number: string; kind: string }[]>('/api/admin/locked'); }
  unlock(kind: string, id: string) { return this.http.post(`/api/admin/${kind}/${id}/unlock`, {}); }
}

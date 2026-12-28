import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

export interface Order {
  id: string; number: string; status: 'SENT' | 'ACCEPTED' | 'REFUSED' | 'CANCELLED';
  total: number; address: string | null; refusal_reason: string | null;
  inbound_mode: string; outbound_mode: string;
  client_name: string; client_phone: string; pressing_name: string;
  items: { name: string; quantity: number; unit_price: number }[];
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
}

import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

export interface Feedback {
  targets: { id: string; name: string; rated: boolean }[];
  disputes: { id: number; reason: string; resolution: string | null }[];
}
export interface Dispute { id: number; reason: string; number: string; full_name: string; phone: string; }

@Injectable({ providedIn: 'root' })
export class FeedbackService {
  private http = inject(HttpClient);
  get(orderId: string) { return this.http.get<Feedback>(`/api/orders/${orderId}/feedback`); }
  review(orderId: string, target_id: string, rating: string, comment: string) {
    return this.http.post(`/api/orders/${orderId}/reviews`, { target_id, rating, comment });
  }
  dispute(orderId: string, reason: string) { return this.http.post(`/api/orders/${orderId}/disputes`, { reason }); }
  open() { return this.http.get<Dispute[]>('/api/admin/disputes'); }
  resolve(id: number, resolution: string) { return this.http.post(`/api/admin/disputes/${id}/resolve`, { resolution }); }
}

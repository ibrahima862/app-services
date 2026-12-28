import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

export interface Recent { id: string; number: string; status: string; total: number; created_at: string; }
interface Base { by_status: Record<string, number>; deliveries: number; recent: Recent[]; }
export interface PressingStats extends Base { validation_status: string; revenue: number; commissions: number; balance: number; }
export interface AdminStats extends Base {
  clients: number; pressings: number; couriers: number; volume: number; commission: number; to_collect: number; to_pay: number;
  todo: { validations: number; payments: number; disputes: number };
}

@Injectable({ providedIn: 'root' })
export class DashboardService {
  private http = inject(HttpClient);
  pressing() { return this.http.get<PressingStats>('/api/pressing/dashboard'); }
  admin() { return this.http.get<AdminStats>('/api/admin/dashboard'); }
}

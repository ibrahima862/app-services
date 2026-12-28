import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

export interface Member { id: string; full_name: string; phone: string; status: string; roles: string[]; }
export interface AdminZone { id: string; name: string; type: string; parent_id: string | null; active: boolean; delivery_fee: number | null; }

@Injectable({ providedIn: 'root' })
export class AdminService {
  private http = inject(HttpClient);
  users(q: string) { return this.http.get<Member[]>('/api/admin/users', { params: { q } }); }
  setActive(id: string, active: boolean) { return this.http.post(`/api/admin/users/${id}/${active ? 'reactivate' : 'suspend'}`, {}); }
  settings() { return this.http.get<Record<string, number>>('/api/admin/settings'); }
  saveSettings(data: object) { return this.http.put('/api/admin/settings', data); }
  zones() { return this.http.get<AdminZone[]>('/api/admin/zones'); }
  addZone(parent_id: string, name: string) { return this.http.post('/api/admin/zones', { parent_id, name }); }
  updateZone(id: string, active: boolean, delivery_fee: string) {
    return this.http.put(`/api/admin/zones/${id}`, { active, delivery_fee: delivery_fee === '' ? null : delivery_fee });
  }
}

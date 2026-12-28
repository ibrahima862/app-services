import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

export interface Item { id: string; name: string; description: string | null; price: number; delay_hours: number; active: boolean; }
export interface Pressing { id: string; trade_name: string; address: string; rating?: number | null; comments?: { id: number; rating: number; comment: string ;length:number}[] }
export interface Courier { id: string; vehicle_type: string; plate: string | null; }

@Injectable({ providedIn: 'root' })
export class CatalogService {
  private http = inject(HttpClient);
  pressings(zone: string) { return this.http.get<Pressing[]>('/api/pressings', { params: zone ? { zone_id: zone } : {} }); }
  pressing(id: string) { return this.http.get<Pressing & { services: Item[]; delivery_fee: number }>(`/api/pressings/${id}`); }
  mine() { return this.http.get<Item[]>('/api/pressing/services'); }
  save(id: string, data: object) {
    return id ? this.http.put(`/api/pressing/services/${id}`, data) : this.http.post('/api/pressing/services', data);
  }
  pending() { return this.http.get<{ providers: Pressing[]; couriers: Courier[] }>('/api/admin/pending'); }
  decide(kind: 'providers' | 'couriers', id: string, decision: string) {
    return this.http.post(`/api/admin/${kind}/${id}/decision`, { decision });
  }
}

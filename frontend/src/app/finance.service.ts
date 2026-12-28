import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

export interface Entry { id: number; type: string; amount: number; number: string | null; }
export interface Account { id: string; full_name: string; phone: string; balance: number; }

@Injectable({ providedIn: 'root' })
export class FinanceService {
  private http = inject(HttpClient);
  mine() { return this.http.get<{ balance: number; entries: Entry[] }>('/api/account/balance'); }
  overview() { return this.http.get<{ commission: number; accounts: Account[] }>('/api/admin/finances'); }
  settle(userId: string, amount: string, reference: string) {
    return this.http.post(`/api/admin/users/${userId}/settlements`, { amount, reference });
  }
}

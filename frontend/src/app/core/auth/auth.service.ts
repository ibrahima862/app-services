import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, of, switchMap, tap } from 'rxjs';

export interface Zone { id: string; name: string; type: string; parent_id: string | null; }
export interface Me { user: { full_name: string; phone: string }; roles: string[]; }
interface Session { token: string; roles: string[]; }

@Injectable({ providedIn: 'root' })
export class AuthService {
  private http = inject(HttpClient);
  /** Gardé en mémoire entre l'inscription et la vérification, jamais enregistré. */
  pending = { phone: '', password: '' };

  get token() { return localStorage.getItem('token'); }
  /** Utilisateur connecté, partagé avec le layout et les gardes de routes. */
  user = signal<Me | null>(null);
  clear() { localStorage.removeItem('token'); this.user.set(null); }
  load(): Observable<Me | null> {
    const current = this.user();
    if (current || !this.token) return of(current);
    return this.me().pipe(tap(m => this.user.set(m)));
  }

  forgot(data: object) { return this.http.post('/api/auth/forgot', data); }
  reset(data: object) { return this.http.post('/api/auth/reset', data); }
  zones() { return this.http.get<Zone[]>('/api/zones'); }
  register(data: object) { return this.http.post('/api/auth/register', data); }
  me() { return this.http.get<Me>('/api/me'); }
  verify(data: object) { return this.session('/api/auth/verify', data); }
  login(data: object) { return this.session('/api/auth/login', data); }
  logout() { return this.http.post('/api/logout', {}).pipe(tap(() => this.clear())); }

  private session(url: string, data: object) {
    return this.http.post<Session>(url, data).pipe(
      tap(s => { localStorage.setItem('token', s.token); this.user.set(null); }),
      switchMap(() => this.load()),
    );
  }
}

export function errorMessage(e: HttpErrorResponse): string {
  if (e.status === 0 || e.status >= 500) return 'Serveur injoignable ou en erreur.';
  if (e.status === 429) return 'Trop de tentatives. Patientez une minute.';
  const first = Object.values<string[]>(e.error?.errors ?? {})[0]?.[0];
  return first ?? e.error?.message ?? 'Une erreur est survenue.';
}

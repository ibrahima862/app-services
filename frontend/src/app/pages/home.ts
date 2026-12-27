import { Component, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService, Me, errorMessage } from '../auth/auth.service';

@Component({
  template: `
    @if (me(); as m) {
      <h1>Bonjour {{ m.user.full_name }}</h1>
      <p>{{ m.user.phone }} · {{ m.roles.join(', ') }}</p>
    }
    @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
    <button (click)="logout()">Se déconnecter</button>`,
})
export class Home {
  private auth = inject(AuthService);
  private router = inject(Router);
  me = signal<Me | null>(null);
  error = signal('');

  constructor() {
    this.auth.me().subscribe({ next: m => this.me.set(m), error: e => this.error.set(errorMessage(e)) });
  }

  logout() {
    this.auth.logout().subscribe({
      next: () => this.router.navigateByUrl('/connexion'),
      error: e => this.error.set(errorMessage(e)),
    });
  }
}

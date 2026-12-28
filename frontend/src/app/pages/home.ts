import { Component, inject, signal } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { AuthService, Me, errorMessage } from '../auth/auth.service';

@Component({
  imports: [RouterLink],
  templateUrl: './home.html',
  styleUrl: './home.css',
})
export class Home {
  private auth = inject(AuthService);
  private router = inject(Router);
  me = signal<Me | null>(null);
  error = signal('');

  constructor() {
    this.auth.me().subscribe({
      next: m => this.me.set(m),
      error: e => this.error.set(errorMessage(e)),
    });
  }

  initiales(nom?: string | null): string {
    if (!nom) return '?';
    return nom
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map(p => p[0]?.toUpperCase() ?? '')
      .join('');
  }

  logout() {
    this.auth.logout().subscribe({
      next: () => this.router.navigateByUrl('/connexion'),
      error: e => this.error.set(errorMessage(e)),
    });
  }
}

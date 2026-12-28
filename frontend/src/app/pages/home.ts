import { Component, inject, signal } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { AuthService, Me, errorMessage } from '../auth/auth.service';

@Component({
  imports: [RouterLink],
  template: `
    @if (me(); as m) {
      <h1>Bonjour {{ m.user.full_name }}</h1>
      <p>{{ m.user.phone }} · {{ m.roles.join(', ') }}</p>
      <p><a routerLink="/pressings">Voir les pressings</a></p>
      @if (m.roles.includes('CLIENT')) { <p><a routerLink="/mes-commandes">Mes commandes</a></p> }
      @if (m.roles.includes('PRESSING')) { <p><a routerLink="/commandes-recues">Commandes reçues</a></p> }
      @if (m.roles.includes('LIVREUR')) { <p><a routerLink="/missions">Missions</a></p> }
      @if (m.roles.includes('PRESSING')) { <p><a routerLink="/mon-catalogue">Mon catalogue</a></p> }
      @if (m.roles.includes('ADMIN')) { <p><a routerLink="/validations">Comptes à valider</a></p> }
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

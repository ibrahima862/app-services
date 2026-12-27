import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { CatalogService, Pressing } from '../catalog.service';

@Component({
  imports: [RouterLink],
  template: `
    <p><a routerLink="/">Accueil</a></p>
    <h1>Pressings</h1>
    @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
    @if (list(); as items) {
      @for (p of items; track p.id) {
        <p><a [routerLink]="['/pressings', p.id]">{{ p.trade_name }}</a><br>{{ p.address }}</p>
      } @empty { <p>Aucun pressing disponible pour le moment.</p> }
    }`,
})
export class Pressings {
  list = signal<Pressing[] | null>(null);
  error = signal('');
  constructor() {
    inject(CatalogService).pressings('').subscribe({ next: l => this.list.set(l), error: e => this.error.set(errorMessage(e)) });
  }
}

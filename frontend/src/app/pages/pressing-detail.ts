import { Component, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { CatalogService, Item, Pressing } from '../catalog.service';

@Component({
  imports: [RouterLink],
  template: `
    <p><a routerLink="/pressings">Tous les pressings</a></p>
    @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
    @if (data(); as p) {
      <h1>{{ p.trade_name }}</h1>
      <p>{{ p.address }}</p>
      @for (s of p.services; track s.id) {
        <p><strong>{{ s.name }}</strong> · {{ s.price }} FCFA · {{ s.delay_hours }} h<br>{{ s.description }}</p>
      } @empty { <p>Aucune prestation disponible.</p> }
    }`,
})
export class PressingDetail {
  data = signal<(Pressing & { services: Item[] }) | null>(null);
  error = signal('');
  constructor() {
    const id = inject(ActivatedRoute).snapshot.paramMap.get('id')!;
    inject(CatalogService).pressing(id).subscribe({ next: p => this.data.set(p), error: e => this.error.set(errorMessage(e)) });
  }
}

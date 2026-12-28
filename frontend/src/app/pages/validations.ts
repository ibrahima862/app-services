import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { OrderService } from '../order.service';
import { CatalogService, Courier, Pressing } from '../catalog.service';

@Component({
  imports: [RouterLink],
  template: `
    <p><a routerLink="/">Accueil</a></p>
    <h1>Comptes à valider</h1>
    @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
    <h2>Paiements Wave à vérifier</h2>
    @for (p of payments(); track p.id) {
      <p>{{ p.number }} · <strong>{{ p.amount }} FCFA</strong> · {{ p.reference }}</p>
      <button (click)="decidePayment(p.id, 'CONFIRMED')">Reçu dans Wave</button>
      <button (click)="decidePayment(p.id, 'REJECTED')">Introuvable</button>
    } @empty { <p>Aucun.</p> }
    <h2>Pressings</h2>
    @for (p of providers(); track p.id) {
      <p>{{ p.trade_name }} · {{ p.address }}</p>
      <button (click)="decide('providers', p.id, 'approved')">Approuver</button>
      <button (click)="decide('providers', p.id, 'rejected')">Refuser</button>
    } @empty { <p>Aucun.</p> }
    <h2>Livreurs</h2>
    @for (c of couriers(); track c.id) {
      <p>{{ c.vehicle_type }} {{ c.plate }}</p>
      <button (click)="decide('couriers', c.id, 'approved')">Approuver</button>
      <button (click)="decide('couriers', c.id, 'rejected')">Refuser</button>
    } @empty { <p>Aucun.</p> }`,
})
export class Validations {
  private catalog = inject(CatalogService);
  private orders = inject(OrderService);
  payments = signal<{ id: string; number: string; amount: number; reference: string }[]>([]);
  providers = signal<Pressing[]>([]);
  couriers = signal<Courier[]>([]);
  error = signal('');

  constructor() { this.load(); }

  decidePayment(id: string, decision: string) {
    this.orders.decidePayment(id, decision).subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }

  load() {
    this.orders.paymentsToCheck().subscribe({ next: p => this.payments.set(p), error: e => this.error.set(errorMessage(e)) });
    this.catalog.pending().subscribe({
      next: r => { this.providers.set(r.providers); this.couriers.set(r.couriers); },
      error: e => this.error.set(errorMessage(e)),
    });
  }

  decide(kind: 'providers' | 'couriers', id: string, decision: string) {
    this.catalog.decide(kind, id, decision).subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

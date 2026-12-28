import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { OrderService } from '../order.service';
import { CatalogService, Courier, Pressing } from '../catalog.service';

@Component({
  imports: [RouterLink],
  templateUrl: './validations.html', styleUrl: './validations.css',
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

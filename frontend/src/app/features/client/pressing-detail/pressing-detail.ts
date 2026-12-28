import { Component, computed, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../../../core/auth/auth.service';
import { CatalogService, Item, Pressing } from '../../../core/services/catalog.service';
import { OrderService } from '../../../core/services/order.service';

type Detail = Pressing & { services: Item[]; delivery_fee: number };

@Component({
  imports: [RouterLink],
  templateUrl: './pressing-detail.html', styleUrl: './pressing-detail.css',
})
export class PressingDetail {
  private orders = inject(OrderService);
  private router = inject(Router);
  private id = inject(ActivatedRoute).snapshot.paramMap.get('id')!;
  data = signal<Detail | null>(null);
  isClient = signal(false);
  quantities = signal<Record<string, number>>({});
  inbound = signal('pickup');
  outbound = signal('delivery');
  address = signal('');
  error = signal('');
  busy = signal(false);

  items = computed(() => Object.entries(this.quantities()).filter(([, q]) => q > 0)
    .map(([service_id, quantity]) => ({ service_id, quantity })));
  needsAddress = computed(() => this.inbound() === 'pickup' || this.outbound() === 'delivery');
  fee = computed(() => (Number(this.inbound() === 'pickup') + Number(this.outbound() === 'delivery')) * (this.data()?.delivery_fee ?? 0));
  total = computed(() => this.fee() + this.items().reduce((sum, i) =>
    sum + i.quantity * (this.data()?.services.find(s => s.id === i.service_id)?.price ?? 0), 0));

  constructor() {
    inject(CatalogService).pressing(this.id).subscribe({ next: p => this.data.set(p), error: e => this.error.set(errorMessage(e)) });
    const auth = inject(AuthService);
    if (auth.token) auth.me().subscribe({ next: m => this.isClient.set(m.roles.includes('CLIENT')), error: () => {} });
  }

  setQuantity(id: string, value: string) {
    this.quantities.update(q => ({ ...q, [id]: Math.max(0, Math.floor(Number(value) || 0)) }));
  }

  order() {
    this.busy.set(true);
    this.error.set('');
    this.orders.create({
      provider_id: this.id, inbound_mode: this.inbound(), outbound_mode: this.outbound(),
      address: this.needsAddress() ? this.address() : null, items: this.items(), expected_total: this.total(),
    }).subscribe({
      next: () => this.router.navigateByUrl('/mes-commandes'),
      error: e => { this.error.set(errorMessage(e)); this.busy.set(false); },
    });
  }
}

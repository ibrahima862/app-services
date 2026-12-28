import { DecimalPipe } from '@angular/common';
import { Component, computed, effect, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../auth/auth.service';
import { CatalogService, Item, Pressing } from '../catalog.service';
import { OrderService } from '../order.service';

interface PressingComment {
  id: string | number;
  rating: number;
  comment: string;
}
type Detail = Pressing & {
  services: Item[];
  delivery_fee: number;
  comments?: PressingComment[];
  rating?: number | null;
};
@Component({
  imports: [RouterLink, DecimalPipe],
  templateUrl: './pressing-detail.html',
  styleUrl: './pressing-detail.css',
})
export class PressingDetail {
  private route = inject(ActivatedRoute);
  private catalog = inject(CatalogService);
  private orders = inject(OrderService);
  private auth = inject(AuthService);
  private router = inject(Router);

  private paramMap = toSignal(this.route.paramMap, { initialValue: this.route.snapshot.paramMap });
  private id = computed(() => this.paramMap().get('id') ?? '');

  data = signal<Detail | null>(null);
  isClient = signal(false);
  quantities = signal<Record<string, number>>({});
  inbound = signal<'pickup' | 'dropoff'>('pickup');
  outbound = signal<'delivery' | 'collect'>('delivery');
  address = signal('');
  error = signal('');
  busy = signal(false);

  items = computed(() =>
    Object.entries(this.quantities())
      .filter(([, q]) => q > 0)
      .map(([service_id, quantity]) => ({ service_id, quantity })),
  );

  needsAddress = computed(
    () => this.inbound() === 'pickup' || this.outbound() === 'delivery',
  );

  fee = computed(() => {
    const unitFee = this.data()?.delivery_fee ?? 0;
    const legs =
      Number(this.inbound() === 'pickup') + Number(this.outbound() === 'delivery');
    return legs * unitFee;
  });

  subtotal = computed(() => {
    const services = this.data()?.services ?? [];
    return this.items().reduce((sum, line) => {
      const price = services.find((s) => s.id === line.service_id)?.price ?? 0;
      return sum + line.quantity * price;
    }, 0);
  });

  total = computed(() => this.fee() + this.subtotal());

  constructor() {
    effect(() => {
      const id = this.id();
      if (!id) return;

      this.data.set(null);
      this.quantities.set({});
      this.error.set('');

      this.catalog.pressing(id).subscribe({
        next: (p) => this.data.set(p),
        error: (e) => this.error.set(errorMessage(e)),
      });
    });

    if (this.auth.token) {
      this.auth.me().subscribe({
        next: (m) => this.isClient.set(m.roles.includes('CLIENT')),
        error: () => this.isClient.set(false),
      });
    }
  }

  setQuantity(id: string, value: string) {
    const parsed = Math.max(0, Math.min(100, Math.floor(Number(value) || 0)));
    this.quantities.update((q) => ({ ...q, [id]: parsed }));
  }

  order() {
    const id = this.id();
    if (!id || !this.items().length) return;
    if (this.needsAddress() && !this.address().trim()) {
      this.error.set('Indiquez l’adresse et un point de repère.');
      return;
    }

    this.busy.set(true);
    this.error.set('');

    this.orders
      .create({
        provider_id: id,
        inbound_mode: this.inbound(),
        outbound_mode: this.outbound(),
        address: this.needsAddress() ? this.address().trim() : null,
        items: this.items(),
        expected_total: this.total(),
      })
      .subscribe({
        next: () => this.router.navigateByUrl('/mes-commandes'),
        error: (e) => {
          this.error.set(errorMessage(e));
          this.busy.set(false);
        },
      });
  }
}
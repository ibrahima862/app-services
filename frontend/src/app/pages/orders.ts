import { Component, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { Order, OrderService } from '../order.service';

@Component({
  imports: [RouterLink],
  template: `
    <p><a routerLink="/">Accueil</a></p>
    <h1>{{ pressing ? 'Commandes reçues' : 'Mes commandes' }}</h1>
    <button (click)="load()">Actualiser</button>
    @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
    @for (o of orders(); track o.id) {
      <hr>
      <p><strong>{{ o.number }}</strong> · {{ labels[o.status] }} · {{ o.total }} FCFA<br>
        {{ pressing ? o.client_name + ' · ' + o.client_phone : o.pressing_name }}</p>
      @for (i of o.items; track $index) { <div>{{ i.quantity }} × {{ i.name }}</div> }
      <p>{{ o.inbound_mode === 'pickup' ? 'Collecte à domicile' : 'Dépôt au pressing' }} ·
        {{ o.outbound_mode === 'delivery' ? 'Livraison' : 'Retrait' }}<br>{{ o.address }}</p>
      @if (o.refusal_reason) { <p>Motif : {{ o.refusal_reason }}</p> }
      @if (o.status === 'SENT') {
        @if (pressing) {
          <label>Motif en cas de refus <input #reason (input)="0"></label>
          <button (click)="decide(o.id, 'ACCEPTED', '')">Accepter</button>
          <button [disabled]="!reason.value.trim()" (click)="decide(o.id, 'REFUSED', reason.value)">Refuser</button>
        } @else {
          <button (click)="cancel(o.id)">Annuler</button>
        }
      }
    } @empty { <p>Aucune commande.</p> }`,
})
export class Orders {
  private service = inject(OrderService);
  pressing = inject(ActivatedRoute).snapshot.data['pressing'] === true;
  labels = { SENT: 'En attente', ACCEPTED: 'Acceptée', REFUSED: 'Refusée', CANCELLED: 'Annulée' };
  orders = signal<Order[]>([]);
  error = signal('');

  constructor() { this.load(); }

  load() {
    this.error.set('');
    this.service.list(this.pressing).subscribe({ next: l => this.orders.set(l), error: e => this.error.set(errorMessage(e)) });
  }

  decide(id: string, decision: string, reason: string) { this.run(this.service.decide(id, decision, reason)); }
  cancel(id: string) { this.run(this.service.cancel(id)); }

  private run(action: ReturnType<OrderService['cancel']>) {
    action.subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

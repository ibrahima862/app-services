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
      @if (o.mission; as m) {
        <p>Collecte : {{ missionLabels[m.status] }}@if (m.courier) { · {{ m.courier.name }} ({{ m.courier.phone }}) }</p>
        @if (m.code) { <p>Code à donner au livreur : <strong>{{ m.code }}</strong></p> }
        @if (pressing && m.status === 'PUBLISHED') {
          @for (a of m.applications; track a.id) {
            <p>{{ a.full_name }} · {{ a.vehicle_type }} · {{ a.completed }} mission(s)</p>
            <button (click)="select(m.id, a.id)">Choisir</button>
          } @empty { <p>Aucune candidature pour le moment.</p> }
        }
        @if (pressing && m.status === 'COLLECTED') {
          <p>{{ m.item_count }} pièce(s) déclarées par le livreur</p>
          <label>Nombre reçu <input #count type="number" min="1" (input)="0"></label>
          <label>Anomalies <input #issues></label>
          <button [disabled]="!count.value" (click)="receive(m.id, count.value, issues.value)">Confirmer la réception</button>
        }
      } @else if (pressing && o.status === 'ACCEPTED' && o.inbound_mode === 'pickup') {
        <label>Date de collecte <input #when type="datetime-local" (input)="0"></label>
        <button [disabled]="!when.value" (click)="publish(o.id, when.value)">Publier la mission</button>
      }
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
  labels = { SENT: 'En attente', ACCEPTED: 'Acceptée', REFUSED: 'Refusée', CANCELLED: 'Annulée', RECEIVED: 'Vêtements reçus' };
  missionLabels = { PUBLISHED: 'recherche d’un livreur', ASSIGNED: 'livreur choisi', COLLECTED: 'vêtements récupérés', DELIVERED: 'déposés au pressing' };
  orders = signal<Order[]>([]);
  error = signal('');

  constructor() { this.load(); }

  load() {
    this.error.set('');
    this.service.list(this.pressing).subscribe({ next: l => this.orders.set(l), error: e => this.error.set(errorMessage(e)) });
  }

  decide(id: string, decision: string, reason: string) { this.run(this.service.decide(id, decision, reason)); }
  cancel(id: string) { this.run(this.service.cancel(id)); }

  publish(id: string, when: string) { this.run(this.service.publish(id, when)); }
  select(id: string, application: string) { this.run(this.service.select(id, application)); }
  receive(id: string, count: string, issues: string) { this.run(this.service.receive(id, count, issues)); }

  private run(action: ReturnType<OrderService['cancel']>) {
    action.subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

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
      @if (o.payment; as p) {
        <p>Paiement {{ p.method === 'wave' ? 'Wave' : 'en espèces' }} : {{ paymentLabels[p.status] }}</p>
      }
      @if (!pressing && o.status !== 'SENT' && o.status !== 'REFUSED' && o.status !== 'CANCELLED'
          && (!o.payment || o.payment.status === 'REJECTED')) {
        <p><a [href]="o.wave_link" target="_blank" rel="noopener">Payer avec Wave</a> : saisissez exactement <strong>{{ o.total }} FCFA</strong>.</p>
        <label>Identifiant de la transaction Wave <input #tx (input)="0"></label>
        <button [disabled]="!tx.value.trim()" (click)="run(service.pay(o.id, 'wave', tx.value.trim()))">J’ai payé</button>
        <button (click)="run(service.pay(o.id, 'cash'))">Je paierai en espèces</button>
      }
      @if (o.refusal_reason) { <p>Motif : {{ o.refusal_reason }}</p> }
      @if (o.mission; as m) {
        <p>{{ m.leg === 'PICKUP' ? 'Collecte' : 'Livraison retour' }} : {{ missionLabels[m.status] }}@if (m.courier) { · {{ m.courier.name }} ({{ m.courier.phone }}) }</p>
        @if (m.code) { <p>Code à donner au livreur : <strong>{{ m.code }}</strong></p> }
        @if (pressing && m.status === 'PUBLISHED') {
          @for (a of m.applications; track a.id) {
            <p>{{ a.full_name }} · {{ a.vehicle_type }} · {{ a.completed }} mission(s)</p>
            <button (click)="select(m.id, a.id)">Choisir</button>
          } @empty { <p>Aucune candidature pour le moment.</p> }
        }
        @if (pressing && m.leg === 'RETURN' && m.status === 'ASSIGNED') {
          <button (click)="run(service.handToCourier(m.id))">Vêtements remis au livreur</button>
        }
        @if (pressing && m.leg === 'PICKUP' && m.status === 'COLLECTED') {
          <p>{{ m.item_count }} pièce(s) déclarées par le livreur</p>
          <label>Nombre reçu <input #count type="number" min="1" (input)="0"></label>
          <label>Anomalies <input #issues></label>
          <button [disabled]="!count.value" (click)="receive(m.id, count.value, issues.value)">Confirmer la réception</button>
        }
      }
      @if (pressing && ((o.status === 'ACCEPTED' && o.inbound_mode === 'pickup' && !o.mission) ||
          (o.status === 'READY' && o.outbound_mode === 'delivery' && o.mission?.leg !== 'RETURN'))) {
        <label>Date souhaitée <input #when type="datetime-local" (input)="0"></label>
        <button [disabled]="!when.value" (click)="publish(o.id, when.value)">
          {{ o.status === 'READY' ? 'Demander une livraison retour' : 'Publier la mission de collecte' }}</button>
      }
      @if (pressing && o.status === 'ACCEPTED' && o.inbound_mode === 'dropoff') {
        <label>Nombre de vêtements reçus <input #dropped type="number" min="1" (input)="0"></label>
        <button [disabled]="!dropped.value" (click)="run(service.receiveDropoff(o.id, dropped.value))">Confirmer le dépôt</button>
      }
      @if (pressing && next[o.status]; as step) {
        <button (click)="run(service.advance(o.id, step))">Passer à : {{ labels[step] }}</button>
      }
      @if (o.pickup_code) { <p>Code à donner au pressing : <strong>{{ o.pickup_code }}</strong></p> }
      @if (pressing && o.status === 'READY' && o.outbound_mode === 'collect') {
        <label>Code du client <input #handover inputmode="numeric" maxlength="4" (input)="0"></label>
        <button [disabled]="!handover.value" (click)="run(service.handToClient(o.id, handover.value))">Remettre au client</button>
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
  service = inject(OrderService);
  pressing = inject(ActivatedRoute).snapshot.data['pressing'] === true;
  labels = { SENT: 'En attente', ACCEPTED: 'Acceptée', REFUSED: 'Refusée', CANCELLED: 'Annulée', RECEIVED: 'Vêtements reçus',
    CHECKING: 'Vérification', CLEANING: 'Nettoyage en cours', IRONING: 'Repassage en cours', CLEANED: 'Nettoyage terminé',
    READY: 'Commande prête', COMPLETED: 'Terminée' } as const;
  next: Partial<Record<Order['status'], 'CHECKING' | 'CLEANING' | 'IRONING' | 'CLEANED' | 'READY'>> =
    { RECEIVED: 'CHECKING', CHECKING: 'CLEANING', CLEANING: 'IRONING', IRONING: 'CLEANED', CLEANED: 'READY' };
  paymentLabels = { PENDING: 'à régler', DECLARED: 'en cours de vérification', CONFIRMED: 'confirmé', REJECTED: 'non retrouvé, vérifiez et recommencez' };
  missionLabels = { PUBLISHED: 'recherche d’un livreur', ASSIGNED: 'livreur choisi', COLLECTED: 'vêtements récupérés', DELIVERED: 'terminée' };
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

  run(action: ReturnType<OrderService['cancel']>) {
    action.subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

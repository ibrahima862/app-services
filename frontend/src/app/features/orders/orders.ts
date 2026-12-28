import { Component, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { errorMessage } from '../../core/auth/auth.service';
import { Order, OrderService } from '../../core/services/order.service';

@Component({
  imports: [RouterLink],
  templateUrl: './orders.html', styleUrl: './orders.css',
})
export class Orders {
  service = inject(OrderService);
  pressing = inject(ActivatedRoute).snapshot.data['pressing'] === true;
  labels = { SENT: 'En attente', ACCEPTED: 'Acceptée', REFUSED: 'Refusée', CANCELLED: 'Annulée', RECEIVED: 'Vêtements reçus',
    CHECKING: 'Vérification', CLEANING: 'Nettoyage en cours', IRONING: 'Repassage en cours', CLEANED: 'Nettoyage terminé',
    READY: 'Commande prête', COMPLETED: 'Terminée', EXPIRED: 'Expirée sans réponse' } as const;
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

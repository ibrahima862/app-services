import { DatePipe } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { Observable } from 'rxjs';
import { errorMessage } from '../auth/auth.service';
import { Job, OrderService } from '../order.service';

@Component({
  imports: [RouterLink, DatePipe],
  template: `
    <p><a routerLink="/">Accueil</a></p>
    <h1>Missions</h1>
    @if (me(); as c) {
      @if (c.validation_status === 'approved') {
        <p>Vous êtes <strong>{{ c.available ? 'disponible' : 'indisponible' }}</strong></p>
        <button (click)="run(service.setAvailable(!c.available))">{{ c.available ? 'Me rendre indisponible' : 'Me rendre disponible' }}</button>
      } @else { <p>Votre compte doit être approuvé par l’administrateur.</p> }
    }
    <button (click)="load()">Actualiser</button>
    @if (error()) { <p class="error" role="alert">{{ error() }}</p> }

    <h2>Disponibles</h2>
    @for (j of open(); track j.id) {
      <p><strong>{{ j.pressing_name }}</strong> · {{ j.leg === 'PICKUP' ? 'collecte' : 'livraison retour' }}<br>{{ j.scheduled_at | date: 'dd/MM HH:mm' : 'UTC' }} · {{ j.net }} FCFA net</p>
      <button [disabled]="j.applied" (click)="run(service.apply(j.id))">{{ j.applied ? 'Candidature envoyée' : 'Postuler' }}</button>
    } @empty { <p>Aucune mission.</p> }

    <h2>Mes missions</h2>
    @for (j of mine(); track j.id) {
      <p><strong>{{ j.number }}</strong> · {{ j.net }} FCFA · {{ labels[j.status] }}<br>
        @if (j.client_address) { Client : {{ j.client_name }} · {{ j.client_phone }}, {{ j.client_address }}<br> }
        Pressing : {{ j.pressing_name }}, {{ j.pressing_address }}</p>
      @if (j.leg === 'PICKUP' && j.status === 'ASSIGNED') {
        <label>Code du client <input #code inputmode="numeric" maxlength="4" (input)="0"></label>
        <label>Nombre de vêtements <input #count type="number" min="1" (input)="0"></label>
        <button [disabled]="!code.value || !count.value" (click)="run(service.collect(j.id, code.value, count.value))">Confirmer la collecte</button>
      }
      @if (j.leg === 'RETURN' && j.status === 'ASSIGNED') { <p>Retirez les vêtements au pressing, qui confirmera la remise.</p> }
      @if (j.leg === 'RETURN' && j.status === 'COLLECTED') {
        <label>Code du client <input #delivery inputmode="numeric" maxlength="4" (input)="0"></label>
        <button [disabled]="!delivery.value" (click)="run(service.deliver(j.id, delivery.value))">Confirmer la livraison</button>
      }
    } @empty { <p>Aucune mission attribuée.</p> }`,
})
export class Missions {
  service = inject(OrderService);
  me = signal<{ available: boolean; validation_status: string } | null>(null);
  open = signal<Job[]>([]);
  mine = signal<Job[]>([]);
  error = signal('');
  labels = { PUBLISHED: 'publiée', ASSIGNED: 'attribuée', COLLECTED: 'en transport', DELIVERED: 'terminée' };

  constructor() { this.load(); }

  load() {
    this.error.set('');
    const fail = (e: any) => this.error.set(errorMessage(e));
    this.service.courier().subscribe({ next: c => this.me.set(c), error: fail });
    this.service.jobs(false).subscribe({ next: j => this.open.set(j), error: fail });
    this.service.jobs(true).subscribe({ next: j => this.mine.set(j), error: fail });
  }

  run(action: Observable<unknown>) {
    this.error.set('');
    action.subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

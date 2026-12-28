import { DatePipe } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { Observable } from 'rxjs';
import { errorMessage } from '../auth/auth.service';
import { Job, OrderService } from '../order.service';
import { DecimalPipe } from '@angular/common';
@Component({
  imports: [RouterLink, DatePipe, DecimalPipe],
  templateUrl: './missions.html', styleUrl: './missions.css',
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

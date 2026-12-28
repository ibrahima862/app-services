import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { OrderService } from '../order.service';
import { Dispute, FeedbackService } from '../feedback.service';

@Component({
  imports: [RouterLink],
  templateUrl: './disputes.html', styleUrl: './disputes.css',
})
export class Disputes {
  private service = inject(FeedbackService);
  private orders = inject(OrderService);
  locked = signal<{ id: string; number: string; kind: string }[]>([]);
  list = signal<Dispute[]>([]);
  error = signal('');
  constructor() { this.load(); }
  unlock(kind: string, id: string) {
    this.orders.unlock(kind, id).subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
  load() {
    this.orders.locked().subscribe({ next: l => this.locked.set(l), error: e => this.error.set(errorMessage(e)) });
    this.service.open().subscribe({ next: l => this.list.set(l), error: e => this.error.set(errorMessage(e)) }); }
  resolve(id: number, answer: string) {
    this.service.resolve(id, answer).subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

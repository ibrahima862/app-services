import { Component, inject, signal } from '@angular/core';
import { errorMessage } from '../../../core/auth/auth.service';
import { CatalogService, Courier, Pressing } from '../../../core/services/catalog.service';
import { DocumentService } from '../../../core/services/document.service';
import { OrderService } from '../../../core/services/order.service';

type Applicant = { full_name: string; phone: string };

@Component({ imports: [], templateUrl: './validations.html', styleUrl: './validations.css' })
export class Validations {
  private catalog = inject(CatalogService);
  private orders = inject(OrderService);
  private documents = inject(DocumentService);
  payments = signal<{ id: string; number: string; amount: number; reference: string }[]>([]);
  providers = signal<(Pressing & Applicant & { owner_id: string })[]>([]);
  couriers = signal<(Courier & Applicant & { user_id: string })[]>([]);
  files = signal<Record<string, { label: string; url: string; name: string }[]>>({});
  error = signal('');

  constructor() { this.load(); }

  load() {
    const fail = (e: any) => this.error.set(errorMessage(e));
    this.orders.paymentsToCheck().subscribe({ next: p => this.payments.set(p), error: fail });
    this.catalog.pending().subscribe({
      next: (r: any) => { this.providers.set(r.providers); this.couriers.set(r.couriers); },
      error: fail,
    });
  }

  show(userId: string) {
    const fail = (e: any) => this.error.set(errorMessage(e));
    this.files.update(f => ({ ...f, [userId]: [] }));
    this.documents.ofUser(userId).subscribe({ next: list => {
      if (!list.length) this.error.set('Aucun document envoyé par cette personne.');
      for (const doc of list) {
        this.documents.download(doc.id).subscribe({ next: res => {
          const name = doc.type + '.' + (res.body!.type.split('/')[1] || 'pdf');
          const file = { label: doc.type === 'piece_identite' ? 'Pièce d’identité' : 'Justificatif', url: URL.createObjectURL(res.body!), name };
          this.files.update(f => ({ ...f, [userId]: [...(f[userId] ?? []), file] }));
        }, error: fail });
      }
    }, error: fail });
  }

  decidePayment(id: string, decision: string) { this.run(this.orders.decidePayment(id, decision)); }
  decide(kind: 'providers' | 'couriers', id: string, decision: string) { this.run(this.catalog.decide(kind, id, decision)); }

  private run(action: ReturnType<OrderService['decidePayment']>) {
    this.error.set('');
    action.subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

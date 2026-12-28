import { Component, inject, signal } from '@angular/core';
import { errorMessage } from '../../../core/auth/auth.service';
import { Entry, FinanceService } from '../../../core/services/finance.service';

@Component({
  imports: [],
  templateUrl: './balance.html', styleUrl: './balance.css',
})
export class Balance {
  labels: Record<string, string> = { SHARE: 'Votre part', CASH: 'Espèces encaissées', PAYOUT: 'Reversement reçu', REPAYMENT: 'Votre règlement' };
  data = signal<{ balance: number; entries: Entry[] } | null>(null);
  error = signal('');
  constructor() {
    inject(FinanceService).mine().subscribe({ next: d => this.data.set(d), error: e => this.error.set(errorMessage(e)) });
  }
}

import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { Entry, FinanceService } from '../finance.service';
import { DecimalPipe } from '@angular/common';
@Component({
  imports: [RouterLink, DecimalPipe],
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

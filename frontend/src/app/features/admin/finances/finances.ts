import { Component, inject, signal } from '@angular/core';
import { errorMessage } from '../../../core/auth/auth.service';
import { Account, FinanceService } from '../../../core/services/finance.service';

@Component({
  imports: [],
  templateUrl: './finances.html', styleUrl: './finances.css',
})
export class Finances {
  private finance = inject(FinanceService);
  commission = signal(0);
  accounts = signal<Account[]>([]);
  error = signal('');

  constructor() { this.load(); }

  load() {
    this.finance.overview().subscribe({
      next: r => { this.commission.set(r.commission); this.accounts.set(r.accounts); },
      error: e => this.error.set(errorMessage(e)),
    });
  }

  settle(id: string, amount: string, reference: string) {
    this.error.set('');
    this.finance.settle(id, amount, reference).subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}

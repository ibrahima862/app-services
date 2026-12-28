import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../../../core/auth/auth.service';
import { DashboardService, PressingStats } from '../../../core/services/dashboard.service';
import { ORDER_STATUS } from '../../../shared/order-status';
import { OrderTable } from '../../../shared/order-table/order-table';
import { StatCard } from '../../../shared/stat-card/stat-card';

@Component({ imports: [RouterLink, StatCard, OrderTable], templateUrl: './dashboard.html', styleUrl: './dashboard.css' })
export class PressingDashboard {
  stats = signal<PressingStats | null>(null);
  error = signal('');
  labels = ORDER_STATUS;

  constructor() {
    inject(DashboardService).pressing().subscribe({ next: s => this.stats.set(s), error: e => this.error.set(errorMessage(e)) });
  }

  statuses(by: Record<string, number>) { return Object.entries(by); }
}

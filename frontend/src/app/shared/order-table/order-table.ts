import { DatePipe } from '@angular/common';
import { Component, input } from '@angular/core';
import { Recent } from '../../core/services/dashboard.service';
import { ORDER_STATUS } from '../order-status';

@Component({ selector: 'app-order-table', imports: [DatePipe], templateUrl: './order-table.html', styleUrl: './order-table.css' })
export class OrderTable {
  orders = input.required<Recent[]>();
  labels = ORDER_STATUS;
}

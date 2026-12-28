import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AdminService, Member } from '../admin.service';
import { errorMessage } from '../auth/auth.service';

@Component({ imports: [RouterLink], templateUrl: './users.html', styleUrl: './users.css' })
export class Users {
  private admin = inject(AdminService);
  list = signal<Member[]>([]);
  error = signal('');
  private query = '';

  constructor() { this.search(''); }

  search(q: string) {
    this.query = q;
    this.admin.users(q).subscribe({ next: l => this.list.set(l), error: e => this.error.set(errorMessage(e)) });
  }

  setActive(id: string, active: boolean) {
    this.error.set('');
    this.admin.setActive(id, active).subscribe({ next: () => this.search(this.query), error: e => this.error.set(errorMessage(e)) });
  }
}

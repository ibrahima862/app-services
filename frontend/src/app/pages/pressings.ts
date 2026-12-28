import { Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { CatalogService, Pressing } from '../catalog.service';

@Component({
  imports: [RouterLink],
  templateUrl: './pressings.html', styleUrl: './pressings.css',
})
export class Pressings {
  list = signal<Pressing[] | null>(null);
  error = signal('');
  constructor() {
    inject(CatalogService).pressings('').subscribe({ next: l => this.list.set(l), error: e => this.error.set(errorMessage(e)) });
  }
}

import { Component, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../../../core/auth/auth.service';
import { catchError, of } from 'rxjs';
import { CatalogService, Pressing } from '../../../core/services/catalog.service';

@Component({
  imports: [RouterLink],
  templateUrl: './pressings.html', styleUrl: './pressings.css',
})
export class Pressings {
  private catalog = inject(CatalogService);
  zones = toSignal(inject(AuthService).zones().pipe(catchError(() => of([]))), { initialValue: [] });
  list = signal<Pressing[] | null>(null);
  error = signal('');

  constructor() { this.filter(''); }

  filter(zone: string) {
    this.catalog.pressings(zone).subscribe({ next: l => this.list.set(l), error: e => this.error.set(errorMessage(e)) });
  }
}

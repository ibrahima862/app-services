import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { CatalogService, Item } from '../catalog.service';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  template: `
    <p><a routerLink="/">Accueil</a></p>
    <h1>Mon catalogue</h1>
    <form [formGroup]="form" (ngSubmit)="submit()">
      <label>Prestation <input formControlName="name"></label>
      <label>Description <input formControlName="description"></label>
      <label>Prix (FCFA) <input type="number" formControlName="price"></label>
      <label>Délai (heures) <input type="number" formControlName="delay_hours"></label>
      <label>Disponible <input type="checkbox" formControlName="active"></label>
      @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
      <button [disabled]="form.invalid || busy()">{{ editing() ? 'Enregistrer' : 'Ajouter' }}</button>
      @if (editing()) { <button type="button" (click)="edit()">Annuler</button> }
    </form>
    @for (s of items(); track s.id) {
      <p><strong>{{ s.name }}</strong> · {{ s.price }} FCFA · {{ s.delay_hours }} h · {{ s.active ? 'disponible' : 'indisponible' }}</p>
      <button type="button" (click)="edit(s)">Modifier</button>
    }`,
})
export class MyCatalog {
  private catalog = inject(CatalogService);
  items = signal<Item[]>([]);
  editing = signal('');
  error = signal('');
  busy = signal(false);
  form = inject(FormBuilder).nonNullable.group({
    name: ['', Validators.required],
    description: '',
    price: [500, [Validators.required, Validators.min(1)]],
    delay_hours: [48, [Validators.required, Validators.min(1)]],
    active: true,
  });

  constructor() { this.load(); }

  load() {
    this.catalog.mine().subscribe({ next: l => this.items.set(l), error: e => this.error.set(errorMessage(e)) });
  }

  edit(item?: Item) {
    this.editing.set(item?.id ?? '');
    this.form.reset(item ? { ...item, description: item.description ?? '' } : undefined);
  }

  submit() {
    this.busy.set(true);
    this.error.set('');
    this.catalog.save(this.editing(), this.form.getRawValue()).subscribe({
      next: () => { this.busy.set(false); this.edit(); this.load(); },
      error: e => { this.busy.set(false); this.error.set(errorMessage(e)); },
    });
  }
}

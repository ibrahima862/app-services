import { DecimalPipe } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { errorMessage } from '../auth/auth.service';
import { CatalogService, Item } from '../catalog.service';

@Component({
  imports: [DecimalPipe, ReactiveFormsModule, RouterLink],
  templateUrl: './my-catalog.html',
  styleUrl: './my-catalog.css',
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
    this.form.reset(
      item
        ? { ...item, description: item.description ?? '' }
        : { name: '', description: '', price: 500, delay_hours: 48, active: true },
    );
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

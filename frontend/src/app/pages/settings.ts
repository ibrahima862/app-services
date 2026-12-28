import { Component, computed, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { Observable } from 'rxjs';
import { AdminService, AdminZone } from '../admin.service';
import { errorMessage } from '../auth/auth.service';

@Component({ imports: [RouterLink, ReactiveFormsModule], templateUrl: './settings.html', styleUrl: './settings.css' })
export class Settings {
  private admin = inject(AdminService);
  zones = signal<AdminZone[]>([]);
  selected = signal('');
  message = signal('');
  error = signal('');
  regions = computed(() => this.zones().filter(z => z.type === 'region'));
  zone = computed(() => this.zones().find(z => z.id === this.selected()));
  form = inject(FormBuilder).nonNullable.group({
    commission_rate: [10, Validators.required], delivery_commission_rate: [10, Validators.required],
    delivery_fee: [1000, Validators.required], debt_cap: [10000, Validators.required], expire_minutes: [720, Validators.required],
  });

  constructor() {
    this.admin.settings().subscribe({ next: s => this.form.patchValue(s), error: e => this.fail(e) });
    this.loadZones();
  }

  /** Les zones contenues dans une zone, à tous les niveaux. */
  inside(id: string): AdminZone[] {
    return this.zones().filter(z => z.parent_id === id).flatMap(z => [z, ...this.inside(z.id)]);
  }

  save() { this.run(this.admin.saveSettings(this.form.getRawValue())); }
  update(z: AdminZone, active: boolean, fee: string) { this.run(this.admin.updateZone(z.id, active, fee)); }
  add(parent: string, name: string) { this.run(this.admin.addZone(parent, name)); }

  private loadZones() { this.admin.zones().subscribe({ next: z => this.zones.set(z), error: e => this.fail(e) }); }
  private fail(e: any) { this.message.set(''); this.error.set(errorMessage(e)); }
  private run(action: Observable<unknown>) {
    this.error.set('');
    this.message.set('');
    action.subscribe({ next: () => { this.message.set('Enregistré.'); this.loadZones(); }, error: e => this.fail(e) });
  }
}

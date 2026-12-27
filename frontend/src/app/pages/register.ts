import { Component, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { catchError, of } from 'rxjs';
import { AuthService, errorMessage } from '../auth/auth.service';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  template: `
    <h1>Créer un compte</h1>
    <form [formGroup]="form" (ngSubmit)="submit()">
      <label>Je suis
        <select formControlName="role">
          <option value="CLIENT">Client</option>
          <option value="PRESSING">Pressing</option>
          <option value="LIVREUR">Livreur</option>
        </select>
      </label>
      <label>Nom complet <input formControlName="full_name" autocomplete="name"></label>
      <label>Téléphone <input formControlName="phone" type="tel" placeholder="77 123 45 67"></label>
      <label>E-mail (facultatif) <input formControlName="email" type="email"></label>
      <label>Mot de passe (8 caractères minimum) <input formControlName="password" type="password" autocomplete="new-password"></label>
      @if (form.value.role === 'PRESSING') {
        <label>Nom commercial <input formControlName="trade_name"></label>
        <label>Adresse <input formControlName="address"></label>
      }
      @if (form.value.role === 'LIVREUR') {
        <label>Véhicule
          <select formControlName="vehicle_type">
            <option value="moto">Moto</option><option value="voiture">Voiture</option>
            <option value="tricycle">Tricycle</option><option value="velo">Vélo</option><option value="pied">À pied</option>
          </select>
        </label>
        <label>Immatriculation (si applicable) <input formControlName="plate"></label>
      }
      @if (form.value.role !== 'CLIENT') {
        <label>Zone
          <select formControlName="zone_id">
            <option value="">Choisir</option>
            @for (z of zones(); track z.id) { <option [value]="z.id">{{ z.name }} ({{ z.type }})</option> }
          </select>
        </label>
      }
      @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
      <button [disabled]="form.invalid || busy()">Recevoir le code</button>
    </form>
    <p><a routerLink="/connexion">J’ai déjà un compte</a></p>`,
})
export class Register {
  private auth = inject(AuthService);
  private router = inject(Router);
  zones = toSignal(this.auth.zones().pipe(catchError(() => of([]))), { initialValue: [] });
  error = signal('');
  busy = signal(false);
  form = inject(FormBuilder).nonNullable.group({
    role: 'CLIENT',
    full_name: ['', Validators.required],
    phone: ['', Validators.required],
    email: ['', Validators.email],
    password: ['', [Validators.required, Validators.minLength(8)]],
    trade_name: '', address: '', vehicle_type: 'moto', plate: '', zone_id: '',
  });

  submit() {
    const v = this.form.getRawValue();
    this.busy.set(true);
    this.error.set('');
    // Les champs vides ne sont pas envoyés.
    this.auth.register(Object.fromEntries(Object.entries(v).filter(([, x]) => x !== ''))).subscribe({
      next: () => {
        this.auth.pending = { phone: v.phone, password: v.password };
        this.router.navigateByUrl('/verification');
      },
      error: e => { this.error.set(errorMessage(e)); this.busy.set(false); },
    });
  }
}

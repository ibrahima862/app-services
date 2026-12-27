import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../auth/auth.service';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  template: `
    <h1>Vérifier mon numéro</h1>
    <form [formGroup]="form" (ngSubmit)="submit()">
      <label>Téléphone <input formControlName="phone" type="tel"></label>
      <label>Mot de passe <input formControlName="password" type="password"></label>
      <label>Code reçu <input formControlName="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code"></label>
      @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
      <button [disabled]="form.invalid || busy()">Valider</button>
    </form>
    <p><a routerLink="/inscription">Recommencer pour recevoir un nouveau code</a></p>`,
})
export class Verify {
  private auth = inject(AuthService);
  private router = inject(Router);
  error = signal('');
  busy = signal(false);
  form = inject(FormBuilder).nonNullable.group({
    phone: [this.auth.pending.phone, Validators.required],
    password: [this.auth.pending.password, Validators.required],
    code: ['', [Validators.required, Validators.pattern(/^\d{6}$/)]],
  });

  submit() {
    this.busy.set(true);
    this.error.set('');
    this.auth.verify(this.form.getRawValue()).subscribe({
      next: () => { this.auth.pending = { phone: '', password: '' }; this.router.navigateByUrl('/'); },
      error: e => { this.error.set(errorMessage(e)); this.busy.set(false); },
    });
  }
}

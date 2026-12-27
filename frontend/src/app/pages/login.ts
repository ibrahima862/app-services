import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../auth/auth.service';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  template: `
    <h1>Connexion</h1>
    <form [formGroup]="form" (ngSubmit)="submit()">
      <label>Téléphone <input formControlName="phone" type="tel"></label>
      <label>Mot de passe <input formControlName="password" type="password"></label>
      
      @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
      <button [disabled]="form.invalid || busy()">Se connecter</button>
    </form>
    <p><a routerLink="/inscription">Créer un compte</a></p>`,
})
export class Login {
  private auth = inject(AuthService);
  private router = inject(Router);
  error = signal('');
  busy = signal(false);
  form = inject(FormBuilder).nonNullable.group({
    phone: [this.auth.pending.phone, Validators.required],
    password: [this.auth.pending.password, Validators.required],
    
  });

  submit() {
    this.busy.set(true);
    this.error.set('');
    this.auth.login(this.form.getRawValue()).subscribe({
      next: () => { this.auth.pending = { phone: '', password: '' }; this.router.navigateByUrl('/'); },
      error: e => { this.error.set(errorMessage(e)); this.busy.set(false); },
    });
  }
}

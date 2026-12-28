import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../../../../core/auth/auth.service';

@Component({ imports: [ReactiveFormsModule, RouterLink], templateUrl: './forgot.html', styleUrl: './forgot.css' })
export class Forgot {
  private auth = inject(AuthService);
  private router = inject(Router);
  sent = signal(false);
  error = signal('');
  busy = signal(false);
  form = inject(FormBuilder).nonNullable.group({
    phone: ['', Validators.required], code: '', password: '',
  });

  submit() {
    const { phone, code, password } = this.form.getRawValue();
    this.busy.set(true);
    this.error.set('');
    const action = this.sent() ? this.auth.reset({ phone, code, password }) : this.auth.forgot({ phone });
    action.subscribe({
      next: () => {
        this.busy.set(false);
        if (this.sent()) this.router.navigateByUrl('/connexion');
        else this.sent.set(true);
      },
      error: e => { this.error.set(errorMessage(e)); this.busy.set(false); },
    });
  }
}

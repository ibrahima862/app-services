import { Component, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { catchError, of } from 'rxjs';
import { AuthService, errorMessage } from '../../../../core/auth/auth.service';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  templateUrl: './register.html', styleUrl: './register.css',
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

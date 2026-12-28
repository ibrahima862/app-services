import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../../../../core/auth/auth.service';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  templateUrl: './verify.html', styleUrl: './verify.css',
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

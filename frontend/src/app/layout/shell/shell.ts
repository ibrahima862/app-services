import { Component, computed, inject, signal } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from '../../core/auth/auth.service';
import { NAVIGATION } from '../navigation';

@Component({ selector: 'app-shell', imports: [RouterLink, RouterLinkActive, RouterOutlet], templateUrl: './shell.html', styleUrl: './shell.css' })
export class Shell {
  auth = inject(AuthService);
  private router = inject(Router);
  open = signal(false);
  links = computed(() => (this.auth.user()?.roles ?? []).flatMap(r => NAVIGATION[r] ?? []));

  constructor() { this.auth.load().subscribe({ error: () => {} }); }

  logout() {
    const leave = () => { this.auth.clear(); this.open.set(false); this.router.navigateByUrl('/connexion'); };
    this.auth.logout().subscribe({ next: leave, error: leave });
  }
}

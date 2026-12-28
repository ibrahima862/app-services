import { Component, inject } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService } from '../../core/auth/auth.service';

/** Oriente chacun vers son espace. */
@Component({ templateUrl: './home.html', styleUrl: './home.css' })
export class Home {
  constructor() {
    const router = inject(Router);
    inject(AuthService).load().subscribe(m => {
      const roles = m?.roles ?? [];
      const target = !m ? '/connexion' : roles.includes('ADMIN') ? '/admin' : roles.includes('PRESSING') ? '/pressing'
        : roles.includes('LIVREUR') ? '/missions' : '/pressings';
      router.navigateByUrl(target, { replaceUrl: true });
    });
  }
}

import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { catchError, map, of } from 'rxjs';
import { AuthService } from './auth.service';

/** Confort de navigation seulement : la sécurité est assurée par l'API. */
export const loggedIn: CanActivateFn = () => inject(AuthService).token ? true : inject(Router).parseUrl('/connexion');

export const role = (name: string): CanActivateFn => () => {
  const router = inject(Router);
  return inject(AuthService).load().pipe(
    map(m => m?.roles.includes(name) ? true : router.parseUrl(m ? '/' : '/connexion')),
    catchError(() => of(router.parseUrl('/connexion'))),
  );
};

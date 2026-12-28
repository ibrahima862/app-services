import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AuthService } from './auth.service';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const router = inject(Router);
  let headers = req.headers.set('Accept', 'application/json');
  if (auth.token && req.url.startsWith('/api/')) headers = headers.set('Authorization', `Bearer ${auth.token}`);
  return next(req.clone({ headers })).pipe(catchError(e => {
    if (e.status === 401) { auth.clear(); router.navigateByUrl('/connexion'); }
    return throwError(() => e);
  }));
};

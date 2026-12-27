import { inject } from '@angular/core';
import { CanActivateFn, Router, Routes } from '@angular/router';
import { AuthService } from './auth/auth.service';
import { Home } from './pages/home';
import { Login } from './pages/login';
import { Register } from './pages/register';
import { Verify } from './pages/verify';

// Confort de navigation seulement : la sécurité est assurée par l'API.
const loggedIn: CanActivateFn = () => inject(AuthService).token ? true : inject(Router).parseUrl('/connexion');

export const routes: Routes = [
  { path: '', component: Home, canActivate: [loggedIn] },
  { path: 'connexion', component: Login },
  { path: 'inscription', component: Register },
  { path: 'verification', component: Verify },
  { path: '**', redirectTo: '' },
];

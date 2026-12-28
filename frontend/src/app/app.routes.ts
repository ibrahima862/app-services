import { inject } from '@angular/core';
import { CanActivateFn, Router, Routes } from '@angular/router';
import { AuthService } from './auth/auth.service';
import { Home } from './pages/home';
import { Login } from './pages/login';
import { Register } from './pages/register';
import { Verify } from './pages/verify';

import { Missions } from './pages/missions';
import { Balance } from './pages/balance';
import { Finances } from './pages/finances';
import { Disputes } from './pages/disputes';
import { FeedbackPage } from './pages/feedback';
import { Settings } from './pages/settings';
import { Users } from './pages/users';
import { Documents } from './pages/documents';
import { Forgot } from './pages/forgot';
import { Orders } from './pages/orders';
import { MyCatalog } from './pages/my-catalog';
import { PressingDetail } from './pages/pressing-detail';
import { Pressings } from './pages/pressings';
import { Validations } from './pages/validations';

// Confort de navigation seulement : la sécurité est assurée par l'API.
const loggedIn: CanActivateFn = () => inject(AuthService).token ? true : inject(Router).parseUrl('/connexion');

export const routes: Routes = [
  { path: '', component: Home, canActivate: [loggedIn] },
  { path: 'pressings', component: Pressings },
  { path: 'pressings/:id', component: PressingDetail },
  { path: 'mon-catalogue', component: MyCatalog, canActivate: [loggedIn] },
  { path: 'validations', component: Validations, canActivate: [loggedIn] },
  { path: 'mes-commandes', component: Orders, canActivate: [loggedIn] },
  { path: 'commandes-recues', component: Orders, canActivate: [loggedIn], data: { pressing: true } },
  { path: 'missions', component: Missions, canActivate: [loggedIn] },
  { path: 'solde', component: Balance, canActivate: [loggedIn] },
  { path: 'finances', component: Finances, canActivate: [loggedIn] },
  { path: 'commandes/:id/avis', component: FeedbackPage, canActivate: [loggedIn] },
  { path: 'reclamations', component: Disputes, canActivate: [loggedIn] },
  { path: 'utilisateurs', component: Users, canActivate: [loggedIn] },
  { path: 'reglages', component: Settings, canActivate: [loggedIn] },
  { path: 'documents', component: Documents, canActivate: [loggedIn] },
  { path: 'mot-de-passe-oublie', component: Forgot },
  { path: 'connexion', component: Login },
  { path: 'inscription', component: Register },
  { path: 'verification', component: Verify },
  { path: '**', redirectTo: '' },
];

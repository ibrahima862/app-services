import { Routes } from '@angular/router';
import { loggedIn, role } from './core/auth/guards';

export const routes: Routes = [
  { path: '', loadComponent: () => import('./features/home/home').then(m => m.Home) },
  { path: 'connexion', loadComponent: () => import('./features/admin/auth/login/login').then(m => m.Login) },
  { path: 'inscription', loadComponent: () => import('./features/admin/auth/register/register').then(m => m.Register) },
  { path: 'verification', loadComponent: () => import('./features/admin/auth/verify/verify').then(m => m.Verify) },
  { path: 'mot-de-passe-oublie', loadComponent: () => import('./features/admin/auth/forgot/forgot').then(m => m.Forgot) },
  { path: 'pressings', loadComponent: () => import('./features/client/pressings/pressings').then(m => m.Pressings) },
  { path: 'pressings/:id', loadComponent: () => import('./features/client/pressing-detail/pressing-detail').then(m => m.PressingDetail) },
  { path: 'mes-commandes', loadComponent: () => import('./features/orders/orders').then(m => m.Orders), canActivate: [role('CLIENT')] },
  { path: 'missions', loadComponent: () => import('./features/courier/missions/missions').then(m => m.Missions), canActivate: [role('LIVREUR')] },
  { path: 'solde', loadComponent: () => import('./features/account/balance/balance').then(m => m.Balance), canActivate: [loggedIn] },
  { path: 'documents', loadComponent: () => import('./features/account/documents/documents').then(m => m.Documents), canActivate: [loggedIn] },
  { path: 'commandes/:id/avis', loadComponent: () => import('./features/account/feedback/feedback').then(m => m.FeedbackPage), canActivate: [loggedIn] },
  { path: 'pressing', canActivate: [role('PRESSING')], children: [
    { path: '', loadComponent: () => import('./features/pressing/dashboard/dashboard').then(m => m.PressingDashboard) },
    { path: 'commandes', loadComponent: () => import('./features/orders/orders').then(m => m.Orders), data: { pressing: true } },
    { path: 'catalogue', loadComponent: () => import('./features/pressing/catalog/my-catalog').then(m => m.MyCatalog) },
  ] },
  { path: 'admin', canActivate: [role('ADMIN')], children: [
    { path: '', loadComponent: () => import('./features/admin/dashboard/dashboard').then(m => m.AdminDashboard) },
    { path: 'validations', loadComponent: () => import('./features/admin/validations/validations').then(m => m.Validations) },
    { path: 'utilisateurs', loadComponent: () => import('./features/admin/users/users').then(m => m.Users) },
    { path: 'finances', loadComponent: () => import('./features/admin/finances/finances').then(m => m.Finances) },
    { path: 'reclamations', loadComponent: () => import('./features/admin/disputes/disputes').then(m => m.Disputes) },
    { path: 'reglages', loadComponent: () => import('./features/admin/settings/settings').then(m => m.Settings) },
  ] },
  { path: '**', redirectTo: '' },
];

import { Routes } from '@angular/router';
import { authGuard } from './core/auth.guard';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'flows' },
  { path: 'login', title: 'Sign in', loadComponent: () => import('./pages/login/login').then(m => m.LoginPage) },
  {
    path: '',
    canActivate: [authGuard],
    children: [
      { path: 'flows', title: 'Flow catalog', loadComponent: () => import('./pages/flows/flows').then(m => m.FlowsPage) },
      { path: 'flows/:id', title: 'Flow details', loadComponent: () => import('./pages/flow-detail/flow-detail').then(m => m.FlowDetailPage) },
      { path: 'predict', title: 'Custom prediction', loadComponent: () => import('./pages/predict/predict').then(m => m.PredictPage) },
      { path: 'results', title: 'My results', loadComponent: () => import('./pages/results/results').then(m => m.ResultsPage) },
      { path: 'results/:id', title: 'Result', loadComponent: () => import('./pages/result-detail/result-detail').then(m => m.ResultDetailPage) },
    ],
  },
  { path: '**', redirectTo: 'flows' },
];

import { Routes } from '@angular/router';
import { authGuard, guestGuard } from './core/auth/auth.guard';

export const routes: Routes = [
  {
    path: 'login',
    canActivate: [guestGuard],
    loadComponent: () => import('./features/auth/login.component').then((m) => m.LoginComponent),
  },
  {
    path: '',
    canActivate: [authGuard],
    loadComponent: () => import('./shared/layout/shell.component').then((m) => m.ShellComponent),
    children: [
      {
        path: '',
        loadComponent: () => import('./features/home/home.component').then((m) => m.HomeComponent),
      },
      {
        path: 'members',
        loadComponent: () =>
          import('./features/members/member-list.component').then((m) => m.MemberListComponent),
      },
      {
        path: 'members/new',
        loadComponent: () =>
          import('./features/members/member-form.component').then((m) => m.MemberFormComponent),
      },
      {
        path: 'members/:id',
        loadComponent: () =>
          import('./features/members/member-detail.component').then((m) => m.MemberDetailComponent),
      },
      {
        path: 'members/:id/edit',
        loadComponent: () =>
          import('./features/members/member-form.component').then((m) => m.MemberFormComponent),
      },
      {
        path: 'categories',
        loadComponent: () =>
          import('./features/categories/category-list.component').then(
            (m) => m.CategoryListComponent,
          ),
      },
    ],
  },
  {
    path: '**',
    redirectTo: '',
  },
];

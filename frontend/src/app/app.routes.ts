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
      {
        path: 'exercises',
        loadComponent: () =>
          import('./features/exercises/exercise-list.component').then(
            (m) => m.ExerciseListComponent,
          ),
      },
      {
        path: 'exercises/new',
        loadComponent: () =>
          import('./features/exercises/exercise-form.component').then(
            (m) => m.ExerciseFormComponent,
          ),
      },
      {
        path: 'exercises/:id',
        loadComponent: () =>
          import('./features/exercises/exercise-detail.component').then(
            (m) => m.ExerciseDetailComponent,
          ),
      },
      {
        path: 'exercises/:id/edit',
        loadComponent: () =>
          import('./features/exercises/exercise-form.component').then(
            (m) => m.ExerciseFormComponent,
          ),
      },
    ],
  },
  {
    path: '**',
    redirectTo: '',
  },
];

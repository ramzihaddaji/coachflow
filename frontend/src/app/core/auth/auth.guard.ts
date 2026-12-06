import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { map } from 'rxjs';
import { AuthService } from './auth.service';

export const authGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  const router = inject(Router);

  if (auth.initialized()) {
    return auth.isAuthenticated() ? true : router.createUrlTree(['/login']);
  }

  return auth.loadMe().pipe(
    map((coach) => (coach ? true : router.createUrlTree(['/login']))),
  );
};

export const guestGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  const router = inject(Router);

  if (auth.initialized()) {
    return auth.isAuthenticated() ? router.createUrlTree(['/']) : true;
  }

  return auth.loadMe().pipe(
    map((coach) => (coach ? router.createUrlTree(['/']) : true)),
  );
};

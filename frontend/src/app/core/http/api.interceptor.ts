import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { ProblemDetails } from '../auth/auth.models';
import { AuthService } from '../auth/auth.service';

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    public readonly type: string,
    message: string,
    public readonly violations: Record<string, string> = {},
  ) {
    super(message);
  }
}

export const apiInterceptor: HttpInterceptorFn = (req, next) => {
  const router = inject(Router);
  const auth = inject(AuthService);

  return next(req).pipe(
    catchError((err: unknown) => {
      if (!(err instanceof HttpErrorResponse)) {
        return throwError(() => err);
      }

      const isAuthCheck = req.url.endsWith('/api/v1/auth/me') || req.url.endsWith('/api/v1/auth/login');
      if (err.status === 401 && !isAuthCheck) {
        auth.clearSession();
        void router.navigateByUrl('/login');
      }

      const body = err.error as Partial<ProblemDetails> | null;
      const violationsMap: Record<string, string> = {};
      if (body && Array.isArray(body.violations)) {
        for (const v of body.violations) {
          if (v?.field && v?.message) {
            violationsMap[v.field] = v.message;
          }
        }
      }

      const message = body?.title ?? 'Une erreur est survenue.';
      const type = body?.type ?? 'UNKNOWN_ERROR';

      return throwError(() => new ApiError(err.status, type, message, violationsMap));
    }),
  );
};

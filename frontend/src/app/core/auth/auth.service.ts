import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, catchError, map, of, tap } from 'rxjs';
import { ApiItemResponse, Coach } from './auth.models';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);

  private readonly _coach = signal<Coach | null>(null);
  private readonly _initialized = signal<boolean>(false);

  readonly coach = this._coach.asReadonly();
  readonly initialized = this._initialized.asReadonly();
  readonly isAuthenticated = computed(() => this._coach() !== null);

  loadMe(): Observable<Coach | null> {
    return this.http.get<ApiItemResponse<Coach>>('/api/v1/auth/me').pipe(
      map((res) => res.data),
      tap((coach) => {
        this._coach.set(coach);
        this._initialized.set(true);
      }),
      catchError(() => {
        this._coach.set(null);
        this._initialized.set(true);
        return of(null);
      }),
    );
  }

  login(email: string, password: string): Observable<Coach> {
    return this.http
      .post<ApiItemResponse<Coach>>('/api/v1/auth/login', { email, password })
      .pipe(
        map((res) => res.data),
        tap((coach) => {
          this._coach.set(coach);
          this._initialized.set(true);
        }),
      );
  }

  logout(): Observable<void> {
    return this.http.post<void>('/api/v1/auth/logout', {}).pipe(
      tap(() => {
        this._coach.set(null);
        void this.router.navigateByUrl('/login');
      }),
    );
  }

  clearSession(): void {
    this._coach.set(null);
  }
}

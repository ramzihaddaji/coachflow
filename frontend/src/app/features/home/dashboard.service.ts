import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, map, tap, throwError } from 'rxjs';
import { ApiItemResponse } from '../../core/auth/auth.models';
import { ApiError } from '../../core/http/api.interceptor';

export interface DashboardCounters {
  activeMembers: number;
  inactiveMembers: number;
  activeExercises: number;
  activeCategories: number;
}

export interface RecentMember {
  id: string;
  firstName: string;
  lastName: string;
  phone: string;
  status: string;
  createdAt: string;
}

export interface DashboardSummary {
  counters: DashboardCounters;
  recentMembers: RecentMember[];
}

@Injectable({ providedIn: 'root' })
export class DashboardService {
  private readonly http = inject(HttpClient);

  private readonly _summary = signal<DashboardSummary | null>(null);
  private readonly _loading = signal<boolean>(false);
  private readonly _error = signal<string | null>(null);

  readonly summary = this._summary.asReadonly();
  readonly loading = this._loading.asReadonly();
  readonly error = this._error.asReadonly();

  load(): Observable<DashboardSummary> {
    this._loading.set(true);
    this._error.set(null);

    return this.http.get<ApiItemResponse<DashboardSummary>>('/api/v1/dashboard').pipe(
      map((res) => res.data),
      tap((data) => {
        this._summary.set(data);
        this._loading.set(false);
      }),
      catchError((err: unknown) => {
        this._loading.set(false);
        this._error.set(
          err instanceof ApiError ? err.message : 'Impossible de charger le tableau de bord.',
        );
        return throwError(() => err);
      }),
    );
  }
}

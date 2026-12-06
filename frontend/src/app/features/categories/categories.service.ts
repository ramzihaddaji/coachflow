import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, map, tap, throwError } from 'rxjs';
import { ApiItemResponse } from '../../core/auth/auth.models';
import { ApiError } from '../../core/http/api.interceptor';
import { CategoryPayload, ExerciseCategory } from './categories.models';

@Injectable({ providedIn: 'root' })
export class CategoriesService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = '/api/v1/exercise-categories';

  private readonly _categories = signal<ExerciseCategory[]>([]);
  private readonly _loading = signal<boolean>(false);
  private readonly _error = signal<string | null>(null);

  readonly categories = this._categories.asReadonly();
  readonly loading = this._loading.asReadonly();
  readonly error = this._error.asReadonly();

  loadAll(): Observable<ExerciseCategory[]> {
    this._loading.set(true);
    this._error.set(null);

    return this.http.get<ApiItemResponse<ExerciseCategory[]>>(this.baseUrl).pipe(
      map((res) => res.data),
      tap((items) => {
        this._categories.set(items);
        this._loading.set(false);
      }),
      catchError((err: unknown) => {
        this._loading.set(false);
        this._error.set(
          err instanceof ApiError ? err.message : 'Impossible de charger les catégories.',
        );
        return throwError(() => err);
      }),
    );
  }

  create(payload: CategoryPayload): Observable<ExerciseCategory> {
    return this.http
      .post<ApiItemResponse<ExerciseCategory>>(this.baseUrl, payload)
      .pipe(
        map((res) => res.data),
        tap((created) => {
          this._categories.update((list) =>
            [...list, created].sort((a, b) => a.name.localeCompare(b.name)),
          );
        }),
      );
  }

  update(id: string, payload: CategoryPayload): Observable<ExerciseCategory> {
    return this.http
      .patch<ApiItemResponse<ExerciseCategory>>(`${this.baseUrl}/${id}`, payload)
      .pipe(
        map((res) => res.data),
        tap((updated) => {
          this._categories.update((list) =>
            list
              .map((item) => (item.id === id ? updated : item))
              .sort((a, b) => a.name.localeCompare(b.name)),
          );
        }),
      );
  }

  archive(id: string): Observable<ExerciseCategory> {
    return this.http
      .post<ApiItemResponse<ExerciseCategory>>(`${this.baseUrl}/${id}/archive`, {})
      .pipe(
        map((res) => res.data),
        tap((updated) => {
          this._categories.update((list) =>
            list.map((item) => (item.id === id ? updated : item)),
          );
        }),
      );
  }

  restore(id: string): Observable<ExerciseCategory> {
    return this.http
      .post<ApiItemResponse<ExerciseCategory>>(`${this.baseUrl}/${id}/restore`, {})
      .pipe(
        map((res) => res.data),
        tap((updated) => {
          this._categories.update((list) =>
            list.map((item) => (item.id === id ? updated : item)),
          );
        }),
      );
  }
}

import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, map, tap, throwError } from 'rxjs';
import { ApiItemResponse } from '../../core/auth/auth.models';
import { ApiError } from '../../core/http/api.interceptor';
import { PaginationMeta } from '../members/members.models';
import {
  Exercise,
  ExerciseListQuery,
  ExerciseListResponse,
  ExercisePayload,
  Muscle,
} from './exercises.models';

@Injectable({ providedIn: 'root' })
export class ExercisesService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = '/api/v1/exercises';

  private readonly _exercises = signal<Exercise[]>([]);
  private readonly _meta = signal<PaginationMeta>({
    page: 1,
    perPage: 20,
    total: 0,
    totalPages: 1,
  });
  private readonly _muscles = signal<Muscle[]>([]);
  private readonly _selectedExercise = signal<Exercise | null>(null);
  private readonly _loading = signal<boolean>(false);
  private readonly _error = signal<string | null>(null);

  readonly exercises = this._exercises.asReadonly();
  readonly meta = this._meta.asReadonly();
  readonly muscles = this._muscles.asReadonly();
  readonly selectedExercise = this._selectedExercise.asReadonly();
  readonly loading = this._loading.asReadonly();
  readonly error = this._error.asReadonly();

  loadMuscles(): Observable<Muscle[]> {
    return this.http.get<ApiItemResponse<Muscle[]>>('/api/v1/muscles').pipe(
      map((res) => res.data),
      tap((items) => this._muscles.set(items)),
    );
  }

  loadList(query: ExerciseListQuery = {}): Observable<ExerciseListResponse> {
    this._loading.set(true);
    this._error.set(null);

    let params = new HttpParams();
    if (query.q) params = params.set('q', query.q);
    if (query.categoryId) params = params.set('categoryId', query.categoryId);
    if (query.difficulty) params = params.set('difficulty', query.difficulty);
    if (query.muscleId) params = params.set('muscleId', query.muscleId);
    if (query.status) params = params.set('status', query.status);
    if (query.page !== undefined) params = params.set('page', String(query.page));
    if (query.perPage !== undefined) params = params.set('perPage', String(query.perPage));
    if (query.sort) params = params.set('sort', query.sort);
    if (query.order) params = params.set('order', query.order);

    return this.http.get<ExerciseListResponse>(this.baseUrl, { params }).pipe(
      tap((res) => {
        this._exercises.set(res.data);
        this._meta.set(res.meta);
        this._loading.set(false);
      }),
      catchError((err: unknown) => {
        this._loading.set(false);
        this._error.set(
          err instanceof ApiError ? err.message : 'Impossible de charger les exercices.',
        );
        return throwError(() => err);
      }),
    );
  }

  getById(id: string): Observable<Exercise> {
    this._loading.set(true);
    this._error.set(null);

    return this.http.get<ApiItemResponse<Exercise>>(`${this.baseUrl}/${id}`).pipe(
      map((res) => res.data),
      tap((exercise) => {
        this._selectedExercise.set(exercise);
        this._loading.set(false);
      }),
      catchError((err: unknown) => {
        this._loading.set(false);
        this._error.set(
          err instanceof ApiError ? err.message : "Impossible de charger l'exercice.",
        );
        return throwError(() => err);
      }),
    );
  }

  create(payload: ExercisePayload): Observable<Exercise> {
    return this.http
      .post<ApiItemResponse<Exercise>>(this.baseUrl, payload)
      .pipe(map((res) => res.data));
  }

  update(id: string, payload: ExercisePayload): Observable<Exercise> {
    return this.http
      .patch<ApiItemResponse<Exercise>>(`${this.baseUrl}/${id}`, payload)
      .pipe(
        map((res) => res.data),
        tap((exercise) => this._selectedExercise.set(exercise)),
      );
  }

  archive(id: string): Observable<Exercise> {
    return this.http
      .post<ApiItemResponse<Exercise>>(`${this.baseUrl}/${id}/archive`, {})
      .pipe(
        map((res) => res.data),
        tap((exercise) => this._selectedExercise.set(exercise)),
      );
  }

  restore(id: string): Observable<Exercise> {
    return this.http
      .post<ApiItemResponse<Exercise>>(`${this.baseUrl}/${id}/restore`, {})
      .pipe(
        map((res) => res.data),
        tap((exercise) => this._selectedExercise.set(exercise)),
      );
  }
}

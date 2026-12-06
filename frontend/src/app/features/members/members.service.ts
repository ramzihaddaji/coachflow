import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, map, tap, throwError } from 'rxjs';
import { ApiItemResponse } from '../../core/auth/auth.models';
import { ApiError } from '../../core/http/api.interceptor';
import {
  CreateMemberPayload,
  Member,
  MemberListQuery,
  MemberListResponse,
  PaginationMeta,
  UpdateMemberPayload,
} from './members.models';

@Injectable({ providedIn: 'root' })
export class MembersService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = '/api/v1/members';

  private readonly _members = signal<Member[]>([]);
  private readonly _meta = signal<PaginationMeta>({
    page: 1,
    perPage: 20,
    total: 0,
    totalPages: 1,
  });
  private readonly _selectedMember = signal<Member | null>(null);
  private readonly _loading = signal<boolean>(false);
  private readonly _error = signal<string | null>(null);

  readonly members = this._members.asReadonly();
  readonly meta = this._meta.asReadonly();
  readonly selectedMember = this._selectedMember.asReadonly();
  readonly loading = this._loading.asReadonly();
  readonly error = this._error.asReadonly();

  loadList(query: MemberListQuery = {}): Observable<MemberListResponse> {
    this._loading.set(true);
    this._error.set(null);

    let params = new HttpParams();
    if (query.page !== undefined) params = params.set('page', String(query.page));
    if (query.perPage !== undefined) params = params.set('perPage', String(query.perPage));
    if (query.sort) params = params.set('sort', query.sort);
    if (query.order) params = params.set('order', query.order);
    if (query.q) params = params.set('q', query.q);
    if (query.status) params = params.set('status', query.status);

    return this.http.get<MemberListResponse>(this.baseUrl, { params }).pipe(
      tap((res) => {
        this._members.set(res.data);
        this._meta.set(res.meta);
        this._loading.set(false);
      }),
      catchError((err: unknown) => {
        this._loading.set(false);
        this._error.set(
          err instanceof ApiError ? err.message : 'Impossible de charger les adhérents.',
        );
        return throwError(() => err);
      }),
    );
  }

  getById(id: string): Observable<Member> {
    this._loading.set(true);
    this._error.set(null);

    return this.http.get<ApiItemResponse<Member>>(`${this.baseUrl}/${id}`).pipe(
      map((res) => res.data),
      tap((member) => {
        this._selectedMember.set(member);
        this._loading.set(false);
      }),
      catchError((err: unknown) => {
        this._loading.set(false);
        this._error.set(
          err instanceof ApiError ? err.message : "Impossible de charger la fiche adhérent.",
        );
        return throwError(() => err);
      }),
    );
  }

  create(payload: CreateMemberPayload): Observable<Member> {
    return this.http
      .post<ApiItemResponse<Member>>(this.baseUrl, payload)
      .pipe(map((res) => res.data));
  }

  update(id: string, payload: UpdateMemberPayload): Observable<Member> {
    return this.http
      .patch<ApiItemResponse<Member>>(`${this.baseUrl}/${id}`, payload)
      .pipe(
        map((res) => res.data),
        tap((member) => this._selectedMember.set(member)),
      );
  }

  deactivate(id: string): Observable<Member> {
    return this.http
      .post<ApiItemResponse<Member>>(`${this.baseUrl}/${id}/deactivate`, {})
      .pipe(
        map((res) => res.data),
        tap((member) => this._selectedMember.set(member)),
      );
  }

  activate(id: string): Observable<Member> {
    return this.http
      .post<ApiItemResponse<Member>>(`${this.baseUrl}/${id}/activate`, {})
      .pipe(
        map((res) => res.data),
        tap((member) => this._selectedMember.set(member)),
      );
  }
}

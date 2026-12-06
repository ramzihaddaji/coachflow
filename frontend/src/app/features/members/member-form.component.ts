import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MatSnackBar } from '@angular/material/snack-bar';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { ApiError } from '../../core/http/api.interceptor';
import { applyServerViolations, getControlError } from '../../shared/forms/form-errors.util';
import { StateFeedbackComponent } from '../../shared/ui/state-feedback.component';
import { MembersService } from './members.service';

@Component({
  selector: 'app-member-form',
  standalone: true,
  imports: [
    ReactiveFormsModule,
    RouterLink,
    MatCardModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatProgressSpinnerModule,
    StateFeedbackComponent,
  ],
  template: `
    <section class="page">
      <div class="top-actions">
        <a mat-button [routerLink]="isEdit() ? ['/members', memberId()] : ['/members']">← Retour</a>
      </div>

      @if (loadingInitial()) {
        <app-state-feedback [loading]="true" />
      } @else if (loadError()) {
        <app-state-feedback [error]="loadError()" (retry)="loadMember()" />
      } @else {
        <mat-card appearance="outlined">
          <mat-card-header>
            <mat-card-title>{{ isEdit() ? "Modifier l'adhérent" : 'Nouvel adhérent' }}</mat-card-title>
          </mat-card-header>

          <mat-card-content>
            @if (errorMessage()) {
              <div class="alert-error" role="alert">
                <p>{{ errorMessage() }}</p>
                @if (duplicatePhone()) {
                  <button
                    mat-stroked-button
                    color="warn"
                    type="button"
                    [disabled]="saving()"
                    (click)="submit(true)"
                  >
                    Créer quand même
                  </button>
                }
              </div>
            }

            <form [formGroup]="form" (ngSubmit)="submit(false)" novalidate class="form-grid">
              <mat-form-field appearance="outline">
                <mat-label>Prénom</mat-label>
                <input matInput formControlName="firstName" />
                @if (errorFor('firstName')) {
                  <mat-error>{{ errorFor('firstName') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline">
                <mat-label>Nom</mat-label>
                <input matInput formControlName="lastName" />
                @if (errorFor('lastName')) {
                  <mat-error>{{ errorFor('lastName') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline" class="full-width">
                <mat-label>Téléphone</mat-label>
                <input matInput formControlName="phone" placeholder="+21612345678" />
                <mat-hint>Format international (ex. +216…)</mat-hint>
                @if (errorFor('phone')) {
                  <mat-error>{{ errorFor('phone') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline">
                <mat-label>Date de naissance</mat-label>
                <input matInput type="date" formControlName="birthDate" />
                @if (errorFor('birthDate')) {
                  <mat-error>{{ errorFor('birthDate') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline">
                <mat-label>Date d'inscription</mat-label>
                <input matInput type="date" formControlName="enrolledAt" />
                @if (errorFor('enrolledAt')) {
                  <mat-error>{{ errorFor('enrolledAt') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline" class="full-width">
                <mat-label>Notes</mat-label>
                <textarea matInput rows="3" formControlName="notes"></textarea>
                @if (errorFor('notes')) {
                  <mat-error>{{ errorFor('notes') }}</mat-error>
                }
              </mat-form-field>

              <div class="form-actions full-width">
                <button mat-flat-button color="primary" type="submit" [disabled]="saving()">
                  @if (saving()) {
                    <mat-spinner diameter="20"></mat-spinner>
                  } @else {
                    {{ isEdit() ? 'Enregistrer' : 'Créer' }}
                  }
                </button>
              </div>
            </form>
          </mat-card-content>
        </mat-card>
      }
    </section>
  `,
  styles: `
    .page {
      max-width: 680px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 0.75rem 1rem;
      margin-top: 1rem;
    }
    .full-width {
      grid-column: 1 / -1;
    }
    .form-actions {
      display: flex;
      justify-content: flex-end;
      margin-top: 0.5rem;
    }
    .alert-error {
      background: #fdecea;
      color: #b71c1c;
      border: 1px solid #f5c2c0;
      border-radius: 8px;
      padding: 0.75rem 1rem;
      margin-top: 1rem;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
    }
    .alert-error p {
      margin: 0;
    }
  `,
})
export class MemberFormComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly service = inject(MembersService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly snackBar = inject(MatSnackBar);

  readonly memberId = signal<string | null>(null);
  readonly isEdit = computed(() => this.memberId() !== null);
  readonly loadingInitial = signal(false);
  readonly loadError = signal<string | null>(null);
  readonly saving = signal(false);
  readonly errorMessage = signal<string | null>(null);
  readonly duplicatePhone = signal(false);

  readonly form = this.fb.nonNullable.group({
    firstName: ['', [Validators.required]],
    lastName: ['', [Validators.required]],
    phone: ['', [Validators.required]],
    birthDate: ['', [Validators.required]],
    enrolledAt: [new Date().toISOString().slice(0, 10), [Validators.required]],
    notes: [''],
  });

  ngOnInit(): void {
    const id = this.route.snapshot.paramMap.get('id');
    if (id) {
      this.memberId.set(id);
      this.loadMember();
    }
  }

  loadMember(): void {
    const id = this.memberId();
    if (!id) {
      return;
    }
    this.loadingInitial.set(true);
    this.loadError.set(null);
    this.service.getById(id).subscribe({
      next: (member) => {
        this.form.patchValue({
          firstName: member.firstName,
          lastName: member.lastName,
          phone: member.phone,
          birthDate: member.birthDate.slice(0, 10),
          enrolledAt: member.enrolledAt.slice(0, 10),
          notes: member.notes ?? '',
        });
        this.loadingInitial.set(false);
      },
      error: (err: unknown) => {
        this.loadingInitial.set(false);
        this.loadError.set(
          err instanceof ApiError ? err.message : "Impossible de charger l'adhérent.",
        );
      },
    });
  }

  errorFor(field: keyof typeof this.form.controls): string | null {
    return getControlError(this.form.controls[field]);
  }

  submit(confirmDuplicate: boolean): void {
    this.form.markAllAsTouched();
    if (this.form.invalid || this.saving()) {
      return;
    }

    this.saving.set(true);
    this.errorMessage.set(null);
    this.duplicatePhone.set(false);

    const raw = this.form.getRawValue();
    const payload = {
      firstName: raw.firstName.trim(),
      lastName: raw.lastName.trim(),
      phone: raw.phone.trim(),
      birthDate: raw.birthDate,
      enrolledAt: raw.enrolledAt,
      notes: raw.notes.trim() ? raw.notes.trim() : null,
      ...(confirmDuplicate ? { confirmDuplicate: true } : {}),
    };

    const id = this.memberId();
    const request$ = id ? this.service.update(id, payload) : this.service.create(payload);

    request$.subscribe({
      next: (member) => {
        this.saving.set(false);
        this.snackBar.open(
          id ? 'Adhérent mis à jour.' : 'Adhérent créé.',
          'Fermer',
          { duration: 3000 },
        );
        void this.router.navigate(['/members', member.id]);
      },
      error: (err: unknown) => {
        this.saving.set(false);
        if (err instanceof ApiError) {
          applyServerViolations(this.form, err.violations);
          if (err.status === 409 && err.type === 'DUPLICATE_PHONE') {
            this.duplicatePhone.set(true);
            this.errorMessage.set(
              'Un adhérent possède déjà ce numéro de téléphone. Voulez-vous continuer ?',
            );
            return;
          }
          this.errorMessage.set(err.message);
          return;
        }
        this.errorMessage.set('Une erreur est survenue.');
      },
    });
  }
}

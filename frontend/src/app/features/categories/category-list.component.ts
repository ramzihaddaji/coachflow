import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatChipsModule } from '@angular/material/chips';
import { MatDialog } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSnackBar } from '@angular/material/snack-bar';
import { ApiError } from '../../core/http/api.interceptor';
import { applyServerViolations, getControlError } from '../../shared/forms/form-errors.util';
import { ConfirmDialogComponent } from '../../shared/ui/confirm-dialog.component';
import { StateFeedbackComponent } from '../../shared/ui/state-feedback.component';
import { ExerciseCategory } from './categories.models';
import { CategoriesService } from './categories.service';

@Component({
  selector: 'app-category-list',
  standalone: true,
  imports: [
    ReactiveFormsModule,
    MatCardModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatChipsModule,
    StateFeedbackComponent,
  ],
  template: `
    <section class="page">
      <header class="page-header">
        <h1>Catégories d'exercices</h1>
      </header>

      <mat-card appearance="outlined">
        <mat-card-header>
          <mat-card-title>
            {{ editingId() ? 'Renommer la catégorie' : 'Nouvelle catégorie' }}
          </mat-card-title>
        </mat-card-header>
        <mat-card-content>
          @if (formError()) {
            <div class="alert-error" role="alert">{{ formError() }}</div>
          }

          <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="category-form">
            <mat-form-field appearance="outline" class="name-field">
              <mat-label>Nom</mat-label>
              <input matInput formControlName="name" placeholder="Ex. Force, Cardio…" />
              @if (errorFor('name')) {
                <mat-error>{{ errorFor('name') }}</mat-error>
              }
            </mat-form-field>

            <mat-form-field appearance="outline" class="desc-field">
              <mat-label>Description (optionnelle)</mat-label>
              <input matInput formControlName="description" />
              @if (errorFor('description')) {
                <mat-error>{{ errorFor('description') }}</mat-error>
              }
            </mat-form-field>

            <div class="form-actions">
              @if (editingId()) {
                <button mat-button type="button" (click)="cancelEdit()">Annuler</button>
              }
              <button mat-flat-button color="primary" type="submit" [disabled]="saving()">
                {{ editingId() ? 'Enregistrer' : 'Ajouter' }}
              </button>
            </div>
          </form>
        </mat-card-content>
      </mat-card>

      <app-state-feedback
        [loading]="service.loading()"
        [error]="service.error()"
        [empty]="!service.loading() && !service.error() && service.categories().length === 0"
        emptyMessage="Aucune catégorie créée pour le moment."
        (retry)="reload()"
      />

      @if (!service.loading() && !service.error() && service.categories().length > 0) {
        <div class="category-list">
          @for (cat of service.categories(); track cat.id) {
            <mat-card appearance="outlined" class="category-item">
              <div class="cat-info">
                <div class="cat-title">
                  <strong>{{ cat.name }}</strong>
                  <mat-chip [class.inactive]="!cat.isActive">
                    {{ cat.isActive ? 'Active' : 'Archivée' }}
                  </mat-chip>
                </div>
                @if (cat.description) {
                  <p class="cat-desc">{{ cat.description }}</p>
                }
              </div>

              <div class="cat-actions">
                <button mat-stroked-button type="button" (click)="startEdit(cat)">Renommer</button>
                @if (cat.isActive) {
                  <button mat-stroked-button color="warn" type="button" (click)="confirmArchive(cat)">
                    Archiver
                  </button>
                } @else {
                  <button mat-stroked-button color="primary" type="button" (click)="restore(cat)">
                    Restaurer
                  </button>
                }
              </div>
            </mat-card>
          }
        </div>
      }
    </section>
  `,
  styles: `
    .page {
      max-width: 820px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
    }
    .page-header h1 {
      margin: 0;
    }
    .category-form {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      gap: 0.75rem;
      margin-top: 0.75rem;
    }
    .name-field {
      flex: 1 1 200px;
    }
    .desc-field {
      flex: 2 1 280px;
    }
    .form-actions {
      display: flex;
      gap: 0.5rem;
      padding-top: 0.4rem;
    }
    .alert-error {
      background: #fdecea;
      color: #b71c1c;
      border: 1px solid #f5c2c0;
      border-radius: 8px;
      padding: 0.75rem 1rem;
      margin-top: 0.75rem;
    }
    .category-list {
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }
    .category-item {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 1rem;
    }
    .cat-title {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }
    .cat-desc {
      margin: 0.35rem 0 0;
      color: #64748b;
      font-size: 0.9rem;
    }
    .cat-actions {
      display: flex;
      gap: 0.5rem;
    }
    mat-chip.inactive {
      opacity: 0.7;
    }
  `,
})
export class CategoryListComponent implements OnInit {
  readonly service = inject(CategoriesService);
  private readonly fb = inject(FormBuilder);
  private readonly dialog = inject(MatDialog);
  private readonly snackBar = inject(MatSnackBar);

  readonly editingId = signal<string | null>(null);
  readonly saving = signal(false);
  readonly formError = signal<string | null>(null);

  readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.maxLength(100)]],
    description: ['', [Validators.maxLength(1000)]],
  });

  ngOnInit(): void {
    this.reload();
  }

  reload(): void {
    this.service.loadAll().subscribe({ error: () => {} });
  }

  errorFor(field: 'name' | 'description'): string | null {
    return getControlError(this.form.controls[field]);
  }

  startEdit(category: ExerciseCategory): void {
    this.editingId.set(category.id);
    this.formError.set(null);
    this.form.patchValue({
      name: category.name,
      description: category.description ?? '',
    });
  }

  cancelEdit(): void {
    this.editingId.set(null);
    this.formError.set(null);
    this.form.reset({ name: '', description: '' });
  }

  submit(): void {
    this.form.markAllAsTouched();
    if (this.form.invalid || this.saving()) {
      return;
    }

    this.saving.set(true);
    this.formError.set(null);

    const raw = this.form.getRawValue();
    const payload = {
      name: raw.name.trim(),
      description: raw.description.trim() ? raw.description.trim() : null,
    };

    const id = this.editingId();
    const request$ = id ? this.service.update(id, payload) : this.service.create(payload);

    request$.subscribe({
      next: () => {
        this.saving.set(false);
        this.cancelEdit();
        this.snackBar.open(id ? 'Catégorie renommée.' : 'Catégorie créée.', 'Fermer', {
          duration: 3000,
        });
      },
      error: (err: unknown) => {
        this.saving.set(false);
        if (err instanceof ApiError) {
          applyServerViolations(this.form, err.violations);
          this.formError.set(err.message);
          return;
        }
        this.formError.set('Une erreur est survenue.');
      },
    });
  }

  confirmArchive(category: ExerciseCategory): void {
    const ref = this.dialog.open(ConfirmDialogComponent, {
      data: {
        title: 'Archiver la catégorie',
        message: `Voulez-vous vraiment archiver « ${category.name} » ?`,
        confirmLabel: 'Archiver',
      },
    });

    ref.afterClosed().subscribe((confirmed) => {
      if (!confirmed) {
        return;
      }
      this.service.archive(category.id).subscribe({
        next: () => {
          this.snackBar.open('Catégorie archivée.', 'Fermer', { duration: 3000 });
        },
        error: (err: unknown) => {
          const msg = err instanceof ApiError ? err.message : "Erreur lors de l'archivage.";
          this.snackBar.open(msg, 'Fermer', { duration: 4000 });
        },
      });
    });
  }

  restore(category: ExerciseCategory): void {
    this.service.restore(category.id).subscribe({
      next: () => {
        this.snackBar.open('Catégorie restaurée.', 'Fermer', { duration: 3000 });
      },
      error: (err: unknown) => {
        const msg = err instanceof ApiError ? err.message : 'Erreur lors de la restauration.';
        this.snackBar.open(msg, 'Fermer', { duration: 4000 });
      },
    });
  }
}

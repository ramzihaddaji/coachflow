import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MatRadioModule } from '@angular/material/radio';
import { MatSelectModule } from '@angular/material/select';
import { MatSnackBar } from '@angular/material/snack-bar';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { ApiError } from '../../core/http/api.interceptor';
import { applyServerViolations, getControlError } from '../../shared/forms/form-errors.util';
import { StateFeedbackComponent } from '../../shared/ui/state-feedback.component';
import { CategoriesService } from '../categories/categories.service';
import { Difficulty } from './exercises.models';
import { ExercisesService } from './exercises.service';

@Component({
  selector: 'app-exercise-form',
  standalone: true,
  imports: [
    ReactiveFormsModule,
    RouterLink,
    MatCardModule,
    MatFormFieldModule,
    MatInputModule,
    MatSelectModule,
    MatRadioModule,
    MatButtonModule,
    MatProgressSpinnerModule,
    StateFeedbackComponent,
  ],
  template: `
    <section class="page">
      <div class="top-actions">
        <a mat-button [routerLink]="isEdit() ? ['/exercises', exerciseId()] : ['/exercises']">
          ← Retour
        </a>
      </div>

      @if (loadingInitial()) {
        <app-state-feedback [loading]="true" />
      } @else if (loadError()) {
        <app-state-feedback [error]="loadError()" (retry)="loadExercise()" />
      } @else {
        <mat-card appearance="outlined">
          <mat-card-header>
            <mat-card-title>{{ isEdit() ? "Modifier l'exercice" : 'Nouvel exercice' }}</mat-card-title>
          </mat-card-header>

          <mat-card-content>
            @if (errorMessage()) {
              <div class="alert-error" role="alert">{{ errorMessage() }}</div>
            }

            <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="form-grid">
              <mat-form-field appearance="outline" class="full-width">
                <mat-label>Nom</mat-label>
                <input matInput formControlName="name" />
                @if (errorFor('name')) {
                  <mat-error>{{ errorFor('name') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline">
                <mat-label>Catégorie</mat-label>
                <mat-select formControlName="categoryId">
                  @for (cat of activeCategories(); track cat.id) {
                    <mat-option [value]="cat.id">{{ cat.name }}</mat-option>
                  }
                </mat-select>
                @if (errorFor('categoryId')) {
                  <mat-error>{{ errorFor('categoryId') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline">
                <mat-label>Difficulté</mat-label>
                <mat-select formControlName="difficulty">
                  <mat-option value="BEGINNER">Débutant</mat-option>
                  <mat-option value="INTERMEDIATE">Intermédiaire</mat-option>
                  <mat-option value="ADVANCED">Avancé</mat-option>
                </mat-select>
                @if (errorFor('difficulty')) {
                  <mat-error>{{ errorFor('difficulty') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline" class="full-width">
                <mat-label>URL vidéo (YouTube ou Vimeo)</mat-label>
                <input matInput formControlName="videoUrl" placeholder="https://www.youtube.com/watch?v=..." />
                @if (errorFor('videoUrl')) {
                  <mat-error>{{ errorFor('videoUrl') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline" class="full-width">
                <mat-label>Description</mat-label>
                <textarea matInput rows="2" formControlName="description"></textarea>
                @if (errorFor('description')) {
                  <mat-error>{{ errorFor('description') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline" class="full-width">
                <mat-label>Instructions</mat-label>
                <textarea matInput rows="4" formControlName="instructions"></textarea>
                @if (errorFor('instructions')) {
                  <mat-error>{{ errorFor('instructions') }}</mat-error>
                }
              </mat-form-field>

              <mat-form-field appearance="outline" class="full-width">
                <mat-label>Muscles ciblés</mat-label>
                <mat-select multiple formControlName="muscleIds" (selectionChange)="onMusclesChange()">
                  @for (m of service.muscles(); track m.id) {
                    <mat-option [value]="m.id">{{ m.name }}</mat-option>
                  }
                </mat-select>
              </mat-form-field>

              @if (selectedMuscles().length > 0) {
                <div class="full-width primary-muscle-box">
                  <label class="primary-label">Muscle principal (optionnel)</label>
                  <mat-radio-group formControlName="primaryMuscleId" class="radio-group">
                    <mat-radio-button value="">Aucun</mat-radio-button>
                    @for (m of selectedMuscles(); track m.id) {
                      <mat-radio-button [value]="m.id">{{ m.name }}</mat-radio-button>
                    }
                  </mat-radio-group>
                </div>
              }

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
      max-width: 720px;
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
    .primary-muscle-box {
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 0.75rem 1rem;
    }
    .primary-label {
      display: block;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    .radio-group {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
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
    }
  `,
})
export class ExerciseFormComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  readonly service = inject(ExercisesService);
  private readonly categoriesService = inject(CategoriesService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly snackBar = inject(MatSnackBar);

  readonly exerciseId = signal<string | null>(null);
  readonly isEdit = computed(() => this.exerciseId() !== null);
  readonly loadingInitial = signal(false);
  readonly loadError = signal<string | null>(null);
  readonly saving = signal(false);
  readonly errorMessage = signal<string | null>(null);

  readonly activeCategories = computed(() =>
    this.categoriesService.categories().filter((c) => c.isActive),
  );

  readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.maxLength(150)]],
    categoryId: ['', [Validators.required]],
    difficulty: ['BEGINNER' as Difficulty, [Validators.required]],
    videoUrl: [''],
    description: [''],
    instructions: [''],
    muscleIds: [[] as string[]],
    primaryMuscleId: [''],
  });

  readonly selectedMuscles = computed(() => {
    const ids = new Set(this.form.controls.muscleIds.value);
    return this.service.muscles().filter((m) => ids.has(m.id));
  });

  ngOnInit(): void {
    this.categoriesService.loadAll().subscribe({ error: () => {} });
    this.service.loadMuscles().subscribe({ error: () => {} });

    const id = this.route.snapshot.paramMap.get('id');
    if (id) {
      this.exerciseId.set(id);
      this.loadExercise();
    }
  }

  loadExercise(): void {
    const id = this.exerciseId();
    if (!id) {
      return;
    }
    this.loadingInitial.set(true);
    this.loadError.set(null);
    this.service.getById(id).subscribe({
      next: (ex) => {
        const primary = ex.muscles.find((m) => m.isPrimary);
        this.form.patchValue({
          name: ex.name,
          categoryId: ex.category.id,
          difficulty: ex.difficulty,
          videoUrl: ex.videoUrl ?? '',
          description: ex.description ?? '',
          instructions: ex.instructions ?? '',
          muscleIds: ex.muscles.map((m) => m.muscleId),
          primaryMuscleId: primary ? primary.muscleId : '',
        });
        this.loadingInitial.set(false);
      },
      error: (err: unknown) => {
        this.loadingInitial.set(false);
        this.loadError.set(
          err instanceof ApiError ? err.message : "Impossible de charger l'exercice.",
        );
      },
    });
  }

  onMusclesChange(): void {
    const selected = this.form.controls.muscleIds.value;
    const currentPrimary = this.form.controls.primaryMuscleId.value;
    if (currentPrimary && !selected.includes(currentPrimary)) {
      this.form.controls.primaryMuscleId.setValue('');
    }
  }

  errorFor(field: keyof typeof this.form.controls): string | null {
    return getControlError(this.form.controls[field]);
  }

  submit(): void {
    this.form.markAllAsTouched();
    if (this.form.invalid || this.saving()) {
      return;
    }

    this.saving.set(true);
    this.errorMessage.set(null);

    const raw = this.form.getRawValue();
    const payload = {
      name: raw.name.trim(),
      categoryId: raw.categoryId,
      difficulty: raw.difficulty,
      description: raw.description.trim() ? raw.description.trim() : null,
      instructions: raw.instructions.trim() ? raw.instructions.trim() : null,
      videoUrl: raw.videoUrl.trim() ? raw.videoUrl.trim() : null,
      muscles: raw.muscleIds.map((muscleId) => ({
        muscleId,
        isPrimary: muscleId === raw.primaryMuscleId,
      })),
    };

    const id = this.exerciseId();
    const request$ = id ? this.service.update(id, payload) : this.service.create(payload);

    request$.subscribe({
      next: (ex) => {
        this.saving.set(false);
        this.snackBar.open(
          id ? 'Exercice mis à jour.' : 'Exercice créé.',
          'Fermer',
          { duration: 3000 },
        );
        void this.router.navigate(['/exercises', ex.id]);
      },
      error: (err: unknown) => {
        this.saving.set(false);
        if (err instanceof ApiError) {
          applyServerViolations(this.form, err.violations);
          this.errorMessage.set(err.message);
          return;
        }
        this.errorMessage.set('Une erreur est survenue.');
      },
    });
  }
}

import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatChipsModule } from '@angular/material/chips';
import { MatDialog } from '@angular/material/dialog';
import { MatSnackBar } from '@angular/material/snack-bar';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { ApiError } from '../../core/http/api.interceptor';
import { ConfirmDialogComponent } from '../../shared/ui/confirm-dialog.component';
import { StateFeedbackComponent } from '../../shared/ui/state-feedback.component';
import { Difficulty } from './exercises.models';
import { ExercisesService } from './exercises.service';

const DIFFICULTY_LABELS: Record<Difficulty, string> = {
  BEGINNER: 'Débutant',
  INTERMEDIATE: 'Intermédiaire',
  ADVANCED: 'Avancé',
};

@Component({
  selector: 'app-exercise-detail',
  standalone: true,
  imports: [RouterLink, MatCardModule, MatButtonModule, MatChipsModule, StateFeedbackComponent],
  template: `
    <section class="page">
      <div class="top-actions">
        <a mat-button routerLink="/exercises">← Retour à la liste</a>
      </div>

      <app-state-feedback
        [loading]="service.loading()"
        [error]="service.error()"
        [empty]="!service.loading() && !service.error() && !service.selectedExercise()"
        emptyMessage="Exercice introuvable."
        (retry)="load()"
      />

      @if (!service.loading() && !service.error() && service.selectedExercise(); as ex) {
        <mat-card appearance="outlined">
          <mat-card-header>
            <mat-card-title>{{ ex.name }}</mat-card-title>
            <mat-card-subtitle>
              {{ ex.category.name }} · {{ difficultyLabel(ex.difficulty) }}
            </mat-card-subtitle>
          </mat-card-header>

          <mat-card-content class="details">
            <div class="status-row">
              <mat-chip>{{ ex.isActive ? 'Actif' : 'Archivé' }}</mat-chip>
            </div>

            @if (ex.description) {
              <div>
                <strong>Description</strong>
                <p>{{ ex.description }}</p>
              </div>
            }

            @if (ex.instructions) {
              <div>
                <strong>Instructions</strong>
                <p class="pre-wrap">{{ ex.instructions }}</p>
              </div>
            }

            @if (ex.videoUrl) {
              <div>
                <strong>Vidéo</strong>
                <p>
                  <a [href]="ex.videoUrl" target="_blank" rel="noopener noreferrer">
                    Voir la vidéo de démonstration
                  </a>
                </p>
              </div>
            }

            <div>
              <strong>Muscles ciblés</strong>
              @if (ex.muscles.length === 0) {
                <p>Aucun muscle renseigné.</p>
              } @else {
                <div class="muscles-chips">
                  @for (m of ex.muscles; track m.muscleId) {
                    <mat-chip [highlighted]="m.isPrimary">
                      {{ m.name }}{{ m.isPrimary ? ' (Principal)' : '' }}
                    </mat-chip>
                  }
                </div>
              }
            </div>
          </mat-card-content>

          <mat-card-actions align="end" class="actions">
            <a mat-stroked-button [routerLink]="['/exercises', ex.id, 'edit']">Modifier</a>
            @if (ex.isActive) {
              <button
                mat-flat-button
                color="warn"
                type="button"
                [disabled]="mutating()"
                (click)="confirmArchive(ex.id, ex.name)"
              >
                Archiver
              </button>
            } @else {
              <button
                mat-flat-button
                color="primary"
                type="button"
                [disabled]="mutating()"
                (click)="restore(ex.id)"
              >
                Restaurer
              </button>
            }
          </mat-card-actions>
        </mat-card>
      }
    </section>
  `,
  styles: `
    .page {
      max-width: 760px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    .details {
      display: flex;
      flex-direction: column;
      gap: 1rem;
      margin-top: 1rem;
    }
    .pre-wrap {
      white-space: pre-wrap;
    }
    .muscles-chips {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-top: 0.5rem;
    }
    .actions {
      gap: 0.5rem;
      padding: 1rem;
    }
  `,
})
export class ExerciseDetailComponent implements OnInit {
  readonly service = inject(ExercisesService);
  private readonly route = inject(ActivatedRoute);
  private readonly dialog = inject(MatDialog);
  private readonly snackBar = inject(MatSnackBar);

  readonly mutating = signal(false);

  private get exerciseId(): string {
    return this.route.snapshot.paramMap.get('id') ?? '';
  }

  ngOnInit(): void {
    this.load();
  }

  difficultyLabel(d: Difficulty): string {
    return DIFFICULTY_LABELS[d];
  }

  load(): void {
    if (!this.exerciseId) {
      return;
    }
    this.service.getById(this.exerciseId).subscribe({ error: () => {} });
  }

  confirmArchive(id: string, name: string): void {
    const ref = this.dialog.open(ConfirmDialogComponent, {
      data: {
        title: "Archiver l'exercice",
        message: `Voulez-vous vraiment archiver « ${name} » ?`,
        confirmLabel: 'Archiver',
      },
    });

    ref.afterClosed().subscribe((confirmed) => {
      if (!confirmed) {
        return;
      }
      this.mutating.set(true);
      this.service.archive(id).subscribe({
        next: () => {
          this.mutating.set(false);
          this.snackBar.open('Exercice archivé.', 'Fermer', { duration: 3000 });
        },
        error: (err: unknown) => {
          this.mutating.set(false);
          const msg = err instanceof ApiError ? err.message : "Erreur lors de l'archivage.";
          this.snackBar.open(msg, 'Fermer', { duration: 4000 });
        },
      });
    });
  }

  restore(id: string): void {
    this.mutating.set(true);
    this.service.restore(id).subscribe({
      next: () => {
        this.mutating.set(false);
        this.snackBar.open('Exercice restauré.', 'Fermer', { duration: 3000 });
      },
      error: (err: unknown) => {
        this.mutating.set(false);
        const msg = err instanceof ApiError ? err.message : 'Erreur lors de la restauration.';
        this.snackBar.open(msg, 'Fermer', { duration: 4000 });
      },
    });
  }
}

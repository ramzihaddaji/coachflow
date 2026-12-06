import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatButtonToggleModule } from '@angular/material/button-toggle';
import { MatChipsModule } from '@angular/material/chips';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatSelectModule } from '@angular/material/select';
import { MatSortModule, Sort } from '@angular/material/sort';
import { MatTableModule } from '@angular/material/table';
import { Router, RouterLink } from '@angular/router';
import { SearchBarComponent } from '../../shared/ui/search-bar.component';
import { StateFeedbackComponent } from '../../shared/ui/state-feedback.component';
import { CategoriesService } from '../categories/categories.service';
import {
  Difficulty,
  Exercise,
  ExerciseListQuery,
  ExerciseStatusFilter,
} from './exercises.models';
import { ExercisesService } from './exercises.service';

const DIFFICULTY_LABELS: Record<Difficulty, string> = {
  BEGINNER: 'Débutant',
  INTERMEDIATE: 'Intermédiaire',
  ADVANCED: 'Avancé',
};

@Component({
  selector: 'app-exercise-list',
  standalone: true,
  imports: [
    RouterLink,
    MatTableModule,
    MatSortModule,
    MatPaginatorModule,
    MatButtonModule,
    MatButtonToggleModule,
    MatFormFieldModule,
    MatSelectModule,
    MatChipsModule,
    SearchBarComponent,
    StateFeedbackComponent,
  ],
  template: `
    <section class="page">
      <header class="page-header">
        <h1>Exercices</h1>
        <a mat-flat-button color="primary" routerLink="/exercises/new">Nouvel exercice</a>
      </header>

      <div class="filters">
        <app-search-bar
          label="Rechercher un exercice"
          placeholder="Nom…"
          [value]="query().q ?? ''"
          (searchChange)="onSearch($event)"
        />

        <mat-form-field appearance="outline" subscriptSizing="dynamic" class="filter-select">
          <mat-label>Catégorie</mat-label>
          <mat-select [value]="query().categoryId ?? ''" (selectionChange)="onCategoryChange($event.value)">
            <mat-option value="">Toutes</mat-option>
            @for (cat of categoriesService.categories(); track cat.id) {
              <mat-option [value]="cat.id">{{ cat.name }}</mat-option>
            }
          </mat-select>
        </mat-form-field>

        <mat-form-field appearance="outline" subscriptSizing="dynamic" class="filter-select">
          <mat-label>Difficulté</mat-label>
          <mat-select [value]="query().difficulty ?? ''" (selectionChange)="onDifficultyChange($event.value)">
            <mat-option value="">Toutes</mat-option>
            <mat-option value="BEGINNER">Débutant</mat-option>
            <mat-option value="INTERMEDIATE">Intermédiaire</mat-option>
            <mat-option value="ADVANCED">Avancé</mat-option>
          </mat-select>
        </mat-form-field>

        <mat-form-field appearance="outline" subscriptSizing="dynamic" class="filter-select">
          <mat-label>Muscle</mat-label>
          <mat-select [value]="query().muscleId ?? ''" (selectionChange)="onMuscleChange($event.value)">
            <mat-option value="">Tous</mat-option>
            @for (m of service.muscles(); track m.id) {
              <mat-option [value]="m.id">{{ m.name }}</mat-option>
            }
          </mat-select>
        </mat-form-field>

        <mat-button-toggle-group
          [value]="query().status ?? 'ACTIVE'"
          (change)="onStatusChange($event.value)"
          aria-label="Filtrer par statut"
        >
          <mat-button-toggle value="ACTIVE">Actifs</mat-button-toggle>
          <mat-button-toggle value="INACTIVE">Archivés</mat-button-toggle>
          <mat-button-toggle value="ALL">Tous</mat-button-toggle>
        </mat-button-toggle-group>
      </div>

      <app-state-feedback
        [loading]="service.loading()"
        [error]="service.error()"
        [empty]="!service.loading() && !service.error() && service.exercises().length === 0"
        emptyMessage="Aucun exercice trouvé."
        (retry)="reload()"
      />

      @if (!service.loading() && !service.error() && service.exercises().length > 0) {
        <div class="table-container">
          <table
            mat-table
            [dataSource]="service.exercises()"
            matSort
            (matSortChange)="onSortChange($event)"
          >
            <ng-container matColumnDef="name">
              <th mat-header-cell *matHeaderCellDef mat-sort-header>Nom</th>
              <td mat-cell *matCellDef="let e">{{ e.name }}</td>
            </ng-container>

            <ng-container matColumnDef="category">
              <th mat-header-cell *matHeaderCellDef>Catégorie</th>
              <td mat-cell *matCellDef="let e">{{ e.category.name }}</td>
            </ng-container>

            <ng-container matColumnDef="difficulty">
              <th mat-header-cell *matHeaderCellDef mat-sort-header>Difficulté</th>
              <td mat-cell *matCellDef="let e">{{ difficultyLabel(e.difficulty) }}</td>
            </ng-container>

            <ng-container matColumnDef="status">
              <th mat-header-cell *matHeaderCellDef>Statut</th>
              <td mat-cell *matCellDef="let e">
                <mat-chip [class.inactive]="!e.isActive">
                  {{ e.isActive ? 'Actif' : 'Archivé' }}
                </mat-chip>
              </td>
            </ng-container>

            <tr mat-header-row *matHeaderRowDef="displayedColumns"></tr>
            <tr
              mat-row
              *matRowDef="let row; columns: displayedColumns"
              class="clickable-row"
              (click)="openDetail(row)"
            ></tr>
          </table>

          <mat-paginator
            [length]="service.meta().total"
            [pageIndex]="service.meta().page - 1"
            [pageSize]="service.meta().perPage"
            [pageSizeOptions]="[10, 20, 50, 100]"
            (page)="onPageChange($event)"
          />
        </div>
      }
    </section>
  `,
  styles: `
    .page {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    .page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }
    .page-header h1 {
      margin: 0;
    }
    .filters {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 0.75rem;
    }
    .filter-select {
      min-width: 170px;
    }
    .table-container {
      background: #ffffff;
      border-radius: 8px;
      overflow: hidden;
      border: 1px solid #e2e8f0;
    }
    table {
      width: 100%;
    }
    .clickable-row {
      cursor: pointer;
    }
    .clickable-row:hover {
      background: #f1f5f9;
    }
    mat-chip.inactive {
      opacity: 0.7;
    }
  `,
})
export class ExerciseListComponent implements OnInit {
  readonly service = inject(ExercisesService);
  readonly categoriesService = inject(CategoriesService);
  private readonly router = inject(Router);

  readonly displayedColumns = ['name', 'category', 'difficulty', 'status'];
  readonly query = signal<ExerciseListQuery>({
    page: 1,
    perPage: 20,
    status: 'ACTIVE',
    sort: 'name',
    order: 'asc',
    q: '',
  });

  ngOnInit(): void {
    this.categoriesService.loadAll().subscribe({ error: () => {} });
    this.service.loadMuscles().subscribe({ error: () => {} });
    this.reload();
  }

  difficultyLabel(d: Difficulty): string {
    return DIFFICULTY_LABELS[d];
  }

  reload(): void {
    this.service.loadList(this.query()).subscribe({ error: () => {} });
  }

  onSearch(q: string): void {
    this.query.update((prev) => ({ ...prev, q, page: 1 }));
    this.reload();
  }

  onCategoryChange(categoryId: string): void {
    this.query.update((prev) => ({ ...prev, categoryId: categoryId || undefined, page: 1 }));
    this.reload();
  }

  onDifficultyChange(difficulty: Difficulty | ''): void {
    this.query.update((prev) => ({ ...prev, difficulty: difficulty || undefined, page: 1 }));
    this.reload();
  }

  onMuscleChange(muscleId: string): void {
    this.query.update((prev) => ({ ...prev, muscleId: muscleId || undefined, page: 1 }));
    this.reload();
  }

  onStatusChange(status: ExerciseStatusFilter): void {
    this.query.update((prev) => ({ ...prev, status, page: 1 }));
    this.reload();
  }

  onSortChange(sort: Sort): void {
    if (!sort.direction) {
      this.query.update((prev) => ({ ...prev, sort: 'name', order: 'asc', page: 1 }));
    } else {
      this.query.update((prev) => ({
        ...prev,
        sort: sort.active,
        order: sort.direction as 'asc' | 'desc',
        page: 1,
      }));
    }
    this.reload();
  }

  onPageChange(event: PageEvent): void {
    this.query.update((prev) => ({
      ...prev,
      page: event.pageIndex + 1,
      perPage: event.pageSize,
    }));
    this.reload();
  }

  openDetail(exercise: Exercise): void {
    void this.router.navigate(['/exercises', exercise.id]);
  }
}

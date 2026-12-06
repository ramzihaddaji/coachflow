import { DatePipe } from '@angular/common';
import { Component, OnInit, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatListModule } from '@angular/material/list';
import { RouterLink } from '@angular/router';
import { StateFeedbackComponent } from '../../shared/ui/state-feedback.component';
import { DashboardService } from './dashboard.service';

@Component({
  selector: 'app-home',
  standalone: true,
  imports: [
    DatePipe,
    RouterLink,
    MatCardModule,
    MatButtonModule,
    MatListModule,
    StateFeedbackComponent,
  ],
  template: `
    <section class="page">
      <header class="page-header">
        <h1>Tableau de bord</h1>
        <div class="shortcuts">
          <a mat-flat-button color="primary" routerLink="/members/new">Nouvel adhérent</a>
          <a mat-stroked-button routerLink="/exercises/new">Nouvel exercice</a>
        </div>
      </header>

      <app-state-feedback
        [loading]="service.loading()"
        [error]="service.error()"
        (retry)="reload()"
      />

      @if (!service.loading() && !service.error() && service.summary(); as data) {
        <div class="counters-grid">
          <mat-card appearance="outlined" class="counter-card">
            <mat-card-header>
              <mat-card-title>{{ data.counters.activeMembers }}</mat-card-title>
              <mat-card-subtitle>Adhérents actifs</mat-card-subtitle>
            </mat-card-header>
            <mat-card-actions>
              <a mat-button routerLink="/members">Voir la liste</a>
            </mat-card-actions>
          </mat-card>

          <mat-card appearance="outlined" class="counter-card">
            <mat-card-header>
              <mat-card-title>{{ data.counters.inactiveMembers }}</mat-card-title>
              <mat-card-subtitle>Adhérents inactifs</mat-card-subtitle>
            </mat-card-header>
            <mat-card-actions>
              <a mat-button routerLink="/members">Gérer</a>
            </mat-card-actions>
          </mat-card>

          <mat-card appearance="outlined" class="counter-card">
            <mat-card-header>
              <mat-card-title>{{ data.counters.activeExercises }}</mat-card-title>
              <mat-card-subtitle>Exercices actifs</mat-card-subtitle>
            </mat-card-header>
            <mat-card-actions>
              <a mat-button routerLink="/exercises">Voir le catalogue</a>
            </mat-card-actions>
          </mat-card>

          <mat-card appearance="outlined" class="counter-card">
            <mat-card-header>
              <mat-card-title>{{ data.counters.activeCategories }}</mat-card-title>
              <mat-card-subtitle>Catégories actives</mat-card-subtitle>
            </mat-card-header>
            <mat-card-actions>
              <a mat-button routerLink="/categories">Gérer</a>
            </mat-card-actions>
          </mat-card>
        </div>

        <mat-card appearance="outlined">
          <mat-card-header>
            <mat-card-title>5 derniers adhérents créés</mat-card-title>
          </mat-card-header>
          <mat-card-content>
            @if (data.recentMembers.length === 0) {
              <p class="empty-text">Aucun adhérent enregistré pour le moment.</p>
            } @else {
              <mat-nav-list>
                @for (m of data.recentMembers; track m.id) {
                  <a mat-list-item [routerLink]="['/members', m.id]">
                    <span matListItemTitle>{{ m.firstName }} {{ m.lastName }}</span>
                    <span matListItemLine>
                      {{ m.phone }} · {{ m.createdAt | date: 'dd/MM/yyyy' }}
                    </span>
                  </a>
                }
              </mat-nav-list>
            }
          </mat-card-content>
        </mat-card>
      }
    </section>
  `,
  styles: `
    .page {
      max-width: 1000px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      gap: 1.5rem;
    }
    .page-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }
    .page-header h1 {
      margin: 0;
    }
    .shortcuts {
      display: flex;
      gap: 0.75rem;
    }
    .counters-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
    }
    .counter-card mat-card-title {
      font-size: 2rem;
      font-weight: 700;
    }
    .empty-text {
      color: #64748b;
      margin: 1rem 0 0;
    }
  `,
})
export class HomeComponent implements OnInit {
  readonly service = inject(DashboardService);

  ngOnInit(): void {
    this.reload();
  }

  reload(): void {
    this.service.load().subscribe({ error: () => {} });
  }
}

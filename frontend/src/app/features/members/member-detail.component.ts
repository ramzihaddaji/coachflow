import { DatePipe } from '@angular/common';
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
import { MembersService } from './members.service';

@Component({
  selector: 'app-member-detail',
  standalone: true,
  imports: [
    DatePipe,
    RouterLink,
    MatCardModule,
    MatButtonModule,
    MatChipsModule,
    StateFeedbackComponent,
  ],
  template: `
    <section class="page">
      <div class="top-actions">
        <a mat-button routerLink="/members">← Retour à la liste</a>
      </div>

      <app-state-feedback
        [loading]="service.loading()"
        [error]="service.error()"
        [empty]="!service.loading() && !service.error() && !service.selectedMember()"
        emptyMessage="Fiche adhérent introuvable."
        (retry)="load()"
      />

      @if (!service.loading() && !service.error() && service.selectedMember(); as member) {
        <mat-card appearance="outlined">
          <mat-card-header>
            <mat-card-title>{{ member.firstName }} {{ member.lastName }}</mat-card-title>
            <mat-card-subtitle>
              <mat-chip>{{ member.status === 'ACTIVE' ? 'Actif' : 'Inactif' }}</mat-chip>
            </mat-card-subtitle>
          </mat-card-header>

          <mat-card-content class="details-grid">
            <div>
              <strong>Téléphone</strong>
              <p>{{ member.phone }}</p>
            </div>
            <div>
              <strong>Date de naissance</strong>
              <p>{{ member.birthDate | date: 'dd/MM/yyyy' }}</p>
            </div>
            <div>
              <strong>Date d'inscription</strong>
              <p>{{ member.enrolledAt | date: 'dd/MM/yyyy' }}</p>
            </div>
            <div class="notes">
              <strong>Notes</strong>
              <p>{{ member.notes || 'Aucune note.' }}</p>
            </div>
          </mat-card-content>

          <mat-card-actions align="end" class="actions">
            <a mat-stroked-button [routerLink]="['/members', member.id, 'edit']">Modifier</a>
            @if (member.status === 'ACTIVE') {
              <button
                mat-flat-button
                color="warn"
                type="button"
                [disabled]="mutating()"
                (click)="confirmDeactivate(member.id, member.firstName + ' ' + member.lastName)"
              >
                Désactiver
              </button>
            } @else {
              <button
                mat-flat-button
                color="primary"
                type="button"
                [disabled]="mutating()"
                (click)="activate(member.id)"
              >
                Réactiver
              </button>
            }
          </mat-card-actions>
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
    .details-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-top: 1rem;
    }
    .details-grid .notes {
      grid-column: 1 / -1;
    }
    .actions {
      gap: 0.5rem;
      padding: 1rem;
    }
  `,
})
export class MemberDetailComponent implements OnInit {
  readonly service = inject(MembersService);
  private readonly route = inject(ActivatedRoute);
  private readonly dialog = inject(MatDialog);
  private readonly snackBar = inject(MatSnackBar);

  readonly mutating = signal(false);

  private get memberId(): string {
    return this.route.snapshot.paramMap.get('id') ?? '';
  }

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    if (!this.memberId) {
      return;
    }
    this.service.getById(this.memberId).subscribe({ error: () => {} });
  }

  confirmDeactivate(id: string, fullName: string): void {
    const ref = this.dialog.open(ConfirmDialogComponent, {
      data: {
        title: "Désactiver l'adhérent",
        message: `Voulez-vous vraiment désactiver ${fullName} ?`,
        confirmLabel: 'Désactiver',
      },
    });

    ref.afterClosed().subscribe((confirmed) => {
      if (!confirmed) {
        return;
      }
      this.mutating.set(true);
      this.service.deactivate(id).subscribe({
        next: () => {
          this.mutating.set(false);
          this.snackBar.open('Adhérent désactivé.', 'Fermer', { duration: 3000 });
        },
        error: (err: unknown) => {
          this.mutating.set(false);
          const msg = err instanceof ApiError ? err.message : 'Erreur lors de la désactivation.';
          this.snackBar.open(msg, 'Fermer', { duration: 4000 });
        },
      });
    });
  }

  activate(id: string): void {
    this.mutating.set(true);
    this.service.activate(id).subscribe({
      next: () => {
        this.mutating.set(false);
        this.snackBar.open('Adhérent réactivé.', 'Fermer', { duration: 3000 });
      },
      error: (err: unknown) => {
        this.mutating.set(false);
        const msg = err instanceof ApiError ? err.message : 'Erreur lors de la réactivation.';
        this.snackBar.open(msg, 'Fermer', { duration: 4000 });
      },
    });
  }
}

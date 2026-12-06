import { DatePipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatButtonToggleModule } from '@angular/material/button-toggle';
import { MatChipsModule } from '@angular/material/chips';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatSortModule, Sort } from '@angular/material/sort';
import { MatTableModule } from '@angular/material/table';
import { Router, RouterLink } from '@angular/router';
import { SearchBarComponent } from '../../shared/ui/search-bar.component';
import { StateFeedbackComponent } from '../../shared/ui/state-feedback.component';
import { Member, MemberListQuery, MemberStatusFilter } from './members.models';
import { MembersService } from './members.service';

@Component({
  selector: 'app-member-list',
  standalone: true,
  imports: [
    DatePipe,
    RouterLink,
    MatTableModule,
    MatSortModule,
    MatPaginatorModule,
    MatButtonModule,
    MatButtonToggleModule,
    MatChipsModule,
    SearchBarComponent,
    StateFeedbackComponent,
  ],
  template: `
    <section class="page">
      <header class="page-header">
        <h1>Adhérents</h1>
        <a mat-flat-button color="primary" routerLink="/members/new">Nouvel adhérent</a>
      </header>

      <div class="filters">
        <app-search-bar
          label="Rechercher un adhérent"
          placeholder="Nom ou prénom…"
          [value]="query().q ?? ''"
          (searchChange)="onSearch($event)"
        />

        <mat-button-toggle-group
          [value]="query().status ?? 'ACTIVE'"
          (change)="onStatusChange($event.value)"
          aria-label="Filtrer par statut"
        >
          <mat-button-toggle value="ACTIVE">Actifs</mat-button-toggle>
          <mat-button-toggle value="INACTIVE">Inactifs</mat-button-toggle>
          <mat-button-toggle value="ALL">Tous</mat-button-toggle>
        </mat-button-toggle-group>
      </div>

      <app-state-feedback
        [loading]="service.loading()"
        [error]="service.error()"
        [empty]="!service.loading() && !service.error() && service.members().length === 0"
        emptyMessage="Aucun adhérent trouvé."
        (retry)="reload()"
      />

      @if (!service.loading() && !service.error() && service.members().length > 0) {
        <div class="table-container">
          <table
            mat-table
            [dataSource]="service.members()"
            matSort
            (matSortChange)="onSortChange($event)"
          >
            <ng-container matColumnDef="lastName">
              <th mat-header-cell *matHeaderCellDef mat-sort-header>Nom</th>
              <td mat-cell *matCellDef="let m">{{ m.lastName }}</td>
            </ng-container>

            <ng-container matColumnDef="firstName">
              <th mat-header-cell *matHeaderCellDef mat-sort-header>Prénom</th>
              <td mat-cell *matCellDef="let m">{{ m.firstName }}</td>
            </ng-container>

            <ng-container matColumnDef="phone">
              <th mat-header-cell *matHeaderCellDef>Téléphone</th>
              <td mat-cell *matCellDef="let m">{{ m.phone }}</td>
            </ng-container>

            <ng-container matColumnDef="enrolledAt">
              <th mat-header-cell *matHeaderCellDef mat-sort-header>Inscription</th>
              <td mat-cell *matCellDef="let m">{{ m.enrolledAt | date: 'dd/MM/yyyy' }}</td>
            </ng-container>

            <ng-container matColumnDef="status">
              <th mat-header-cell *matHeaderCellDef>Statut</th>
              <td mat-cell *matCellDef="let m">
                <mat-chip [class.inactive]="m.status === 'INACTIVE'">
                  {{ m.status === 'ACTIVE' ? 'Actif' : 'Inactif' }}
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
      justify-content: space-between;
      gap: 1rem;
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
export class MemberListComponent implements OnInit {
  readonly service = inject(MembersService);
  private readonly router = inject(Router);

  readonly displayedColumns = ['lastName', 'firstName', 'phone', 'enrolledAt', 'status'];
  readonly query = signal<MemberListQuery>({
    page: 1,
    perPage: 20,
    status: 'ACTIVE',
    sort: 'lastName',
    order: 'asc',
    q: '',
  });

  ngOnInit(): void {
    this.reload();
  }

  reload(): void {
    this.service.loadList(this.query()).subscribe({ error: () => {} });
  }

  onSearch(q: string): void {
    this.query.update((prev) => ({ ...prev, q, page: 1 }));
    this.reload();
  }

  onStatusChange(status: MemberStatusFilter): void {
    this.query.update((prev) => ({ ...prev, status, page: 1 }));
    this.reload();
  }

  onSortChange(sort: Sort): void {
    if (!sort.direction) {
      this.query.update((prev) => ({ ...prev, sort: 'lastName', order: 'asc', page: 1 }));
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

  openDetail(member: Member): void {
    void this.router.navigate(['/members', member.id]);
  }
}

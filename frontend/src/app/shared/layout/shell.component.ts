import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatToolbarModule } from '@angular/material/toolbar';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from '../../core/auth/auth.service';

@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive, MatToolbarModule, MatButtonModule],
  template: `
    <div class="shell">
      <mat-toolbar color="primary" class="topbar">
        <a routerLink="/" class="brand">CoachFlow</a>
        <nav class="nav-links" aria-label="Navigation principale">
          <a mat-button routerLink="/members" routerLinkActive="active-link">Adhérents</a>
          <a mat-button routerLink="/categories" routerLinkActive="active-link">Catégories</a>
          <a mat-button routerLink="/exercises" routerLinkActive="active-link">Exercices</a>
        </nav>
        <span class="spacer"></span>
        @if (auth.coach(); as coach) {
          <span class="email">{{ coach.email }}</span>
        }
        <button mat-stroked-button type="button" (click)="logout()">Se déconnecter</button>
      </mat-toolbar>
      <main class="content">
        <router-outlet />
      </main>
    </div>
  `,
  styles: `
    .shell {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background: #f8fafc;
    }
    .topbar {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    .brand {
      font-weight: 700;
      color: inherit;
      text-decoration: none;
    }
    .nav-links {
      display: flex;
      gap: 0.25rem;
    }
    .active-link {
      background: rgba(255, 255, 255, 0.15);
    }
    .spacer {
      flex: 1;
    }
    .email {
      font-size: 0.9rem;
      opacity: 0.9;
    }
    .content {
      flex: 1;
      padding: 1.5rem;
    }
  `,
})
export class ShellComponent {
  readonly auth = inject(AuthService);

  logout(): void {
    this.auth.logout().subscribe();
  }
}

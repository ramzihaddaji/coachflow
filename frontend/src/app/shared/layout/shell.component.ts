import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatToolbarModule } from '@angular/material/toolbar';
import { RouterOutlet } from '@angular/router';
import { AuthService } from '../../core/auth/auth.service';

@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [RouterOutlet, MatToolbarModule, MatButtonModule],
  template: `
    <div class="shell">
      <mat-toolbar color="primary" class="topbar">
        <span class="brand">CoachFlow</span>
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

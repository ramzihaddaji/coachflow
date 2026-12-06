import { Component, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { AuthService } from '../../core/auth/auth.service';

@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [RouterOutlet],
  template: `
    <div class="shell">
      <header class="topbar">
        <span class="brand">CoachFlow</span>
        <div class="user-actions">
          @if (auth.coach(); as coach) {
            <span class="email">{{ coach.email }}</span>
          }
          <button type="button" class="logout-btn" (click)="logout()">Se déconnecter</button>
        </div>
      </header>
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
      justify-content: space-between;
      padding: 0.75rem 1.5rem;
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
    }
    .brand {
      font-weight: 700;
      font-size: 1.15rem;
    }
    .user-actions {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    .email {
      color: #475569;
      font-size: 0.9rem;
    }
    .logout-btn {
      padding: 0.45rem 0.85rem;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      background: #ffffff;
      cursor: pointer;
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

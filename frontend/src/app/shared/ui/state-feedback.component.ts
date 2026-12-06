import { Component, input, output } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';

@Component({
  selector: 'app-state-feedback',
  standalone: true,
  imports: [MatProgressSpinnerModule, MatButtonModule],
  template: `
    @if (loading()) {
      <div class="state-box" role="status">
        <mat-spinner diameter="36"></mat-spinner>
        <p>Chargement…</p>
      </div>
    } @else if (error()) {
      <div class="state-box state-error" role="alert">
        <p>{{ error() }}</p>
        @if (retryable()) {
          <button mat-stroked-button type="button" (click)="retry.emit()">Réessayer</button>
        }
      </div>
    } @else if (empty()) {
      <div class="state-box state-empty">
        <p>{{ emptyMessage() }}</p>
      </div>
    }
  `,
  styles: `
    .state-box {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0.75rem;
      padding: 2.5rem 1rem;
      color: #475569;
      text-align: center;
    }
    .state-error {
      color: #b71c1c;
    }
  `,
})
export class StateFeedbackComponent {
  readonly loading = input<boolean>(false);
  readonly error = input<string | null>(null);
  readonly empty = input<boolean>(false);
  readonly emptyMessage = input<string>('Aucun résultat.');
  readonly retryable = input<boolean>(true);
  readonly retry = output<void>();
}

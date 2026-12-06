import { CommonModule } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../core/auth/auth.service';
import { ApiError } from '../../core/http/api.interceptor';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <main class="login-page">
      <section class="login-card" aria-labelledby="login-title">
        <h1 id="login-title">CoachFlow</h1>
        <p class="subtitle">Connexion à l'espace coach</p>

        @if (errorMessage()) {
          <div class="alert-error" role="alert">{{ errorMessage() }}</div>
        }

        <form [formGroup]="form" (ngSubmit)="onSubmit()" novalidate>
          <div class="field">
            <label for="email">Adresse e-mail</label>
            <input
              id="email"
              type="email"
              formControlName="email"
              autocomplete="email"
              placeholder="coach@exemple.fr"
            />
            @if (fieldError('email')) {
              <p class="field-error">{{ fieldError('email') }}</p>
            }
          </div>

          <div class="field">
            <label for="password">Mot de passe</label>
            <input
              id="password"
              type="password"
              formControlName="password"
              autocomplete="current-password"
            />
            @if (fieldError('password')) {
              <p class="field-error">{{ fieldError('password') }}</p>
            }
          </div>

          <button type="submit" [disabled]="loading()">
            {{ loading() ? 'Connexion…' : 'Se connecter' }}
          </button>
        </form>
      </section>
    </main>
  `,
  styles: `
    .login-page {
      min-height: 100vh;
      display: grid;
      place-items: center;
      background: #f5f7fa;
      padding: 1rem;
    }
    .login-card {
      width: 100%;
      max-width: 400px;
      background: #ffffff;
      border-radius: 12px;
      padding: 2rem;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }
    h1 {
      margin: 0 0 0.25rem;
      font-size: 1.5rem;
    }
    .subtitle {
      margin: 0 0 1.5rem;
      color: #5f6b7a;
      font-size: 0.95rem;
    }
    .alert-error {
      background: #fdecea;
      color: #b71c1c;
      border: 1px solid #f5c2c0;
      border-radius: 8px;
      padding: 0.75rem 1rem;
      margin-bottom: 1rem;
      font-size: 0.9rem;
    }
    .field {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
      margin-bottom: 1rem;
    }
    label {
      font-weight: 600;
      font-size: 0.9rem;
    }
    input {
      padding: 0.65rem 0.75rem;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 1rem;
    }
    .field-error {
      margin: 0;
      color: #b71c1c;
      font-size: 0.85rem;
    }
    button {
      width: 100%;
      padding: 0.75rem;
      border: none;
      border-radius: 8px;
      background: #2563eb;
      color: #ffffff;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
    }
    button:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
  `,
})
export class LoginComponent {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  readonly loading = signal(false);
  readonly errorMessage = signal<string | null>(null);
  readonly serverViolations = signal<Record<string, string>>({});

  readonly form = this.fb.nonNullable.group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', [Validators.required, Validators.minLength(12)]],
  });

  fieldError(name: 'email' | 'password'): string | null {
    const serverMsg = this.serverViolations()[name];
    if (serverMsg) {
      return serverMsg;
    }

    const ctrl = this.form.controls[name];
    if (!ctrl.touched && !ctrl.dirty) {
      return null;
    }

    if (ctrl.hasError('required')) {
      return 'Ce champ est requis.';
    }
    if (ctrl.hasError('email')) {
      return 'Adresse e-mail invalide.';
    }
    if (ctrl.hasError('minlength')) {
      return 'Le mot de passe doit contenir au moins 12 caractères.';
    }

    return null;
  }

  onSubmit(): void {
    this.form.markAllAsTouched();
    if (this.form.invalid || this.loading()) {
      return;
    }

    this.loading.set(true);
    this.errorMessage.set(null);
    this.serverViolations.set({});

    const { email, password } = this.form.getRawValue();
    this.auth.login(email, password).subscribe({
      next: () => {
        this.loading.set(false);
        void this.router.navigateByUrl('/');
      },
      error: (err: unknown) => {
        this.loading.set(false);
        if (err instanceof ApiError) {
          this.serverViolations.set(err.violations);
          if (err.status === 401) {
            this.errorMessage.set('Identifiants invalides.');
          } else if (err.status === 429) {
            this.errorMessage.set('Trop de tentatives de connexion. Réessayez dans une minute.');
          } else {
            this.errorMessage.set(err.message);
          }
          return;
        }
        this.errorMessage.set('Impossible de joindre le serveur.');
      },
    });
  }
}

import { CommonModule } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { Router } from '@angular/router';
import { AuthService } from '../../core/auth/auth.service';
import { ApiError } from '../../core/http/api.interceptor';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    MatCardModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatProgressSpinnerModule,
  ],
  template: `
    <main class="login-page">
      <mat-card class="login-card" appearance="outlined">
        <mat-card-header>
          <mat-card-title>CoachFlow</mat-card-title>
          <mat-card-subtitle>Connexion à l'espace coach</mat-card-subtitle>
        </mat-card-header>

        <mat-card-content>
          @if (errorMessage()) {
            <div class="alert-error" role="alert">{{ errorMessage() }}</div>
          }

          <form [formGroup]="form" (ngSubmit)="onSubmit()" novalidate class="login-form">
            <mat-form-field appearance="outline" class="full-width">
              <mat-label>Adresse e-mail</mat-label>
              <input
                matInput
                type="email"
                formControlName="email"
                autocomplete="email"
                placeholder="coach@exemple.fr"
              />
              @if (fieldError('email')) {
                <mat-error>{{ fieldError('email') }}</mat-error>
              }
            </mat-form-field>

            <mat-form-field appearance="outline" class="full-width">
              <mat-label>Mot de passe</mat-label>
              <input
                matInput
                type="password"
                formControlName="password"
                autocomplete="current-password"
              />
              @if (fieldError('password')) {
                <mat-error>{{ fieldError('password') }}</mat-error>
              }
            </mat-form-field>

            <button
              mat-flat-button
              color="primary"
              type="submit"
              class="full-width submit-btn"
              [disabled]="loading()"
            >
              @if (loading()) {
                <mat-spinner diameter="20"></mat-spinner>
              } @else {
                Se connecter
              }
            </button>
          </form>
        </mat-card-content>
      </mat-card>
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
      padding: 1rem;
    }
    .login-form {
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
      margin-top: 1rem;
    }
    .full-width {
      width: 100%;
    }
    .submit-btn {
      height: 44px;
    }
    .alert-error {
      background: #fdecea;
      color: #b71c1c;
      border: 1px solid #f5c2c0;
      border-radius: 8px;
      padding: 0.75rem 1rem;
      margin-top: 1rem;
      font-size: 0.9rem;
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

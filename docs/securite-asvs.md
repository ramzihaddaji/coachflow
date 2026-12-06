# Audit de sécurité OWASP Top 10 / ASVS — CoachFlow V1

## 1. Contrôle d'accès (A01:2021 — Broken Access Control)
- **Statut** : Conforme.
- Toutes les routes `/api/*` (hors `/api/v1/health`, `/api/v1/auth/login`, `/api/v1/auth/logout`) exigent `ROLE_COACH` (`security.yaml`).
- Chaque repository métier (`ExerciseCategoryRepository`, `ExerciseRepository`, `DashboardService`) filtre systématiquement par `coach = :coach`.
- Les Voters (`CategoryVoter`, `ExerciseVoter`) vérifient la propriété ; l'accès à une ressource d'un autre coach renvoie `404 NOT_FOUND` (testé dans `CategoryControllerTest`, `ExerciseControllerTest`, `DashboardControllerTest`).
- Protection CSRF par double-submit cookie (`XSRF-TOKEN` / `X-XSRF-TOKEN`) + `Content-Type: application/json` exigé sur toutes les écritures (`CsrfProtectionListener`).

## 2. Défaillances cryptographiques (A02:2021)
- **Statut** : Conforme.
- Mots de passe hachés avec l'algorithme `auto` de Symfony (bcrypt/argon2id), longueur minimale 12 caractères (`CreateCoachCommand`).
- Cookies de session `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS.

## 3. Injection (A03:2021)
- **Statut** : Conforme.
- Requêtes Doctrine ORM / DQL paramétrées uniquement (aucune concaténation SQL).
- Validation stricte des DTO via `#[MapRequestPayload]` / `#[MapQueryString]` et `VideoUrlValidator` (HTTPS obligatoire, domaines `youtube.com`, `youtu.be`, `vimeo.com` uniquement ; rejet de `javascript:`, `data:`, `http:`).

## 4. Conception non sécurisée & mauvaise configuration (A04 / A05:2021)
- **Statut** : Conforme.
- Erreurs normalisées en Problem Details (`ApiExceptionListener`) sans fuite de stacktrace en production.
- `APP_ENV=prod` bloqué dans `app:seed-demo`.
- RLS activé sur toutes les tables Supabase.
- En-têtes de sécurité et CSP stricte configurés dans Nginx (`docker/nginx/default.conf`).

## 5. Composants vulnérables (A06:2021)
- **Statut** : Conforme.
- `composer audit` et `npm audit --audit-level=high` exécutés automatiquement en CI GitHub Actions.

## 6. Identification, authentification & journalisation (A07 / A09:2021)
- **Statut** : Conforme.
- `login_throttling` (5 tentatives/min → `429 TOO_MANY_REQUESTS`) testé dans `AuthControllerTest`.
- Aucun secret ni mot de passe loggé ou versionné (`.env.local` ignoré par Git).

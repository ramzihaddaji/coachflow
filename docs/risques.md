# Registre des risques — CoachFlow V1

| ID | Risque | Impact | Probabilité | Mitigation |
| --- | --- | --- | --- | --- |
| R1 | Fuite de données entre coachs | Critique | Faible | Filtrage systématique par `coach` dans les repositories + Voters (`404` si non propriétaire). |
| R2 | Attaque CSRF sur session cookie | Élevé | Moyenne | Double-submit cookie `XSRF-TOKEN` / `X-XSRF-TOKEN` + `Content-Type: application/json` exigé + `SameSite=Lax`. |
| R3 | Brute-force sur `/api/v1/auth/login` | Élevé | Moyenne | `login_throttling` (5 tentatives/min) renvoyant `429 TOO_MANY_REQUESTS`. |
| R4 | Injection XSS via URL vidéo | Élevé | Faible | Validateur `VideoUrl` (HTTPS uniquement, domaines `youtube.com`, `youtu.be`, `vimeo.com`) + `rel="noopener noreferrer"`. |
| R5 | Doublon de numéro de téléphone | Moyen | Moyenne | Format E.164 normalisé + avertissement `409 DUPLICATE_PHONE` avec confirmation explicite (`confirmDuplicate: true`). |
| R6 | Exposition de secrets (clés Supabase, port base, `.env.local`) | Critique | Faible | `.env.local` ignoré par Git, `debug:dotenv` vérifié avant tests, RLS activé sur toutes les tables Supabase. |
| R7 | Exécution de tests destructifs sur Supabase | Critique | Faible | Base de test dédiée sur `127.0.0.1:5432` via `.env.test` ; `app:seed-demo` bloqué si `APP_ENV=prod`. |
| R8 | Incohérence des muscles d'un exercice | Moyen | Faible | Remplacement en bloc dans une transaction (`clearMuscles` + `flush`) + contrainte unique partielle sur `is_primary`. |
| R9 | Archivage d'une catégorie cassant les exercices existants | Moyen | Faible | Archivage logique (`isActive = false`) ; seule la création/modification vers une catégorie archivée est refusée (`422 CATEGORY_ARCHIVED`). |
| R10 | Régression silencieuse | Moyen | Moyenne | CI GitHub Actions : `php-cs-fixer`, `phpstan --level=6`, `composer audit`, `phpunit`, `npm audit`, `prettier`, `ng test`, `ng build`. |

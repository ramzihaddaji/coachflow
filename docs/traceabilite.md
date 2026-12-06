# Matrice de traçabilité — CoachFlow V1

| Exigence / CA | Cas d'utilisation | Route API | Test automatisé | Lot |
| --- | --- | --- | --- | --- |
| Authentification par session | Connexion, session, déconnexion, throttling | `POST /api/v1/auth/login`, `POST /logout`, `GET /me` | `AuthControllerTest` | Lot 1 |
| Protection CSRF | Double-submit cookie `XSRF-TOKEN` / `X-XSRF-TOKEN` | Toutes écritures `/api/*` | `AuthControllerTest` | Lot 1 |
| CA-03, CA-04, CA-05 | CRUD adhérents, recherche, pagination, désactivation | `GET/POST /api/v1/members`, `GET/PATCH /{id}`, `POST /deactivate`, `/activate` | `MemberControllerTest` (backend externe) | Lot 2 |
| CA-09 | Isolation par coach (404 autre coach) | Toutes routes `/members`, `/exercise-categories`, `/exercises` | `CategoryControllerTest`, `ExerciseControllerTest`, `DashboardControllerTest` | Lots 2-5 |
| CA-10 | Référentiel muscles & CRUD catégories | `GET /api/v1/muscles`, `GET/POST/PATCH /exercise-categories`, `/archive`, `/restore` | `CategoryServiceTest`, `CategoryControllerTest` | Lot 3 |
| CA-06, CA-07, CA-08 | CRUD exercices, filtres, vidéo HTTPS, muscles | `GET/POST /api/v1/exercises`, `GET/PATCH /{id}`, `/archive`, `/restore` | `VideoUrlValidatorTest`, `ExerciseControllerTest` | Lot 4 |
| Compteurs = base | Tableau de bord coach | `GET /api/v1/dashboard` | `DashboardControllerTest` | Lot 5 |

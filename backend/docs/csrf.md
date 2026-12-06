# Protection CSRF sur l'API CoachFlow

## Décision
Utilisation du pattern **Double-Submit Cookie** (`XSRF-TOKEN` / `X-XSRF-TOKEN`) combiné à l'exigence de `Content-Type: application/json` sur toutes les requêtes d'écriture (`/api/*` en `POST`, `PUT`, `PATCH`, `DELETE`).

## Fonctionnement
1. Sur toute réponse `/api/*`, si le cookie `XSRF-TOKEN` est absent, Symfony dépose un cookie `XSRF-TOKEN` (aléatoire 32 octets encodés en hex, `HttpOnly=false`, `SameSite=Lax`, `Path=/`).
2. Angular `HttpClient` lit nativement le cookie `XSRF-TOKEN` (via `withXsrfConfiguration`) et envoie automatiquement sa valeur dans l'en-tête `X-XSRF-TOKEN` sur les requêtes mutantes.
3. Avant d'exécuter une requête d'écriture sur `/api/*`, `App\Shared\Api\CsrfProtectionListener` vérifie :
   - que `Content-Type` commence par `application/json` (sinon `415 Unsupported Media Type` en Problem Details) ;
   - que le cookie `XSRF-TOKEN` et l'en-tête `X-XSRF-TOKEN` sont présents et identiques via `hash_equals()` (sinon `403 FORBIDDEN` en Problem Details).

## Pourquoi ce choix
- Compatible nativement avec Angular (`provideHttpClient(withXsrfConfiguration(...))`) sans endpoint dédié supplémentaire.
- Ne nécessite pas de stocker un secret CSRF par session côté serveur tout en empêchant les attaques CSRF cross-origin (un site tiers ne peut ni lire le cookie `XSRF-TOKEN` grâce à la Same-Origin Policy, ni forger l'en-tête personnalisé `X-XSRF-TOKEN` sans preflight CORS, et CORS est désactivé).

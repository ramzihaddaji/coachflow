# Procédure de gestion d'incident & reprise — CoachFlow

## 1. Supervision de base
- Endpoint de santé public : `GET /api/v1/health` (vérifie la disponibilité applicative).
- Journaux applicatifs Symfony (`var/log/prod.log`) et Nginx (`/var/log/nginx/error.log`).
- Alerte si `GET /api/v1/health` renvoie != 200 ou si le taux d'erreurs 5xx dépasse 1%.

## 2. Sauvegardes et restauration (RTO < 1 heure)
- **Fréquence** : sauvegarde quotidienne automatique de la base PostgreSQL (Supabase / `pg_dump --format=custom`).
- **Procédure de restauration** :
  1. Provisionner une instance PostgreSQL cible (ou restaurer un point dans le temps Supabase).
  2. Restaurer le dump : `pg_restore --clean --if-exists --no-owner -d "$DATABASE_URL" backup.dump`.
  3. Appliquer les éventuelles migrations manquantes : `php bin/console doctrine:migrations:migrate --no-interaction`.
  4. Vérifier `GET /api/v1/health` et la connexion coach.

## 3. En cas d'incident de sécurité
1. Révoquer immédiatement `APP_SECRET` et les clés/mots de passe de base de données.
2. Redéployer avec de nouveaux secrets injectés via les variables d'environnement de l'hébergeur.
3. Analyser les journaux d'accès Nginx et Symfony.

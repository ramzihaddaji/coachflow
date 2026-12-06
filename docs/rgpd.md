# Conformité RGPD — CoachFlow V1

## 1. Données collectées
- **Coach (`users`)** : adresse e-mail, mot de passe haché.
- **Adhérents (`member_profiles`)** : prénom, nom, téléphone (E.164), date de naissance, date d'inscription, notes éventuelles.

## 2. Finalité et minimisation
- Données strictement nécessaires au suivi sportif par le coach (V1 : un seul coach, ~30 adhérents).
- Aucun traceur publicitaire, aucun cookie tiers (seul cookie fonctionnel de session + `XSRF-TOKEN`).

## 3. Sécurité et cloisonnement
- Chiffrement en transit (HTTPS / TLS 1.2+).
- Row Level Security (RLS) activé sur toutes les tables Supabase.
- Accès authentifié et cloisonné par coach.

## 4. Durée de conservation & droits
- Les adhérents inactifs peuvent être désactivés (`status = INACTIVE`) puis supprimés sur demande.
- Droit d'accès, de rectification et d'effacement exercé directement via le coach.

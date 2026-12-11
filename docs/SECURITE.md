# Sécurité de DOUK BUSINESS

## Ce que l'application fait déjà

| Domaine | Mesure |
|---|---|
| Connexion | Mots de passe hachés (bcrypt), 5 essais avant blocage temporaire (par adresse e-mail et IP), 10 requêtes par minute et par adresse IP sur les pages de connexion, journal des connexions réussies et échouées |
| Mots de passe | 8 caractères minimum (lettres et chiffres) ; en production : majuscules, symboles et refus des mots de passe divulgués (Have I Been Pwned) |
| Sessions | Chiffrées, cookies `HttpOnly`, `SameSite=Lax`, `Secure` avec HTTPS ; déconnexion des autres appareils depuis « Mon profil » |
| Comptes | Compte suspendu déconnecté immédiatement (web et API) ; jetons API révoqués après changement ou réinitialisation du mot de passe |
| API | Jetons Sanctum par appareil, expiration (30 jours, `API_TOKEN_DAYS`), révocables ; 60 requêtes par minute |
| Isolation | Chaque donnée porte `company_id` ; filtrage automatique (`BelongsToCompany`) ; un document d'une autre entreprise répond « introuvable » (404) ; règles `exists` limitées à l'entreprise active |
| Autorisations | Rôles (propriétaire, administrateur, gérant, comptable, vendeur, magasinier, lecture seule) et une Policy par modèle ; vérification côté serveur pour chaque action |
| Navigateur | Politique de sécurité du contenu stricte (aucun script ni style en ligne), `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS en HTTPS |
| Formulaires | Jeton CSRF, validation serveur (FormRequest), protection contre l'injection SQL (requêtes préparées) et le XSS (échappement Blade) |
| Intégrité | Numérotation sans trou ; documents émis figés (annulation par avoir / contre-passation) ; écritures comptables immuables ; stock jamais négatif |
| Traçabilité | Journal d'audit (qui, quoi, quand, valeurs avant / après) |
| Données sur mobile | L'application installable ne met en cache aucune page ni donnée d'entreprise |
| Sauvegardes | Quotidiennes, hors du dossier public, téléchargeables uniquement par le super administrateur |

## Liste de contrôle avant la mise en service

Lancez `php artisan douk:check`, puis vérifiez :

- [ ] `APP_ENV=production` et `APP_DEBUG=false`
- [ ] HTTPS actif (certificat valide), `APP_URL` en `https://`, `SESSION_SECURE_COOKIE=true`
- [ ] Le domaine pointe sur le dossier `public/` (jamais sur la racine du projet : `.env` doit rester inaccessible)
- [ ] Mot de passe MySQL propre à l'application (pas `root`), base non exposée sur Internet (port 3306 fermé)
- [ ] Super administrateur : mot de passe fort, changé après l'installation ; démonstration (`douk-demo`) non installée ou supprimée
- [ ] Envoi d'e-mails configuré (`MAIL_*`) pour la réinitialisation des mots de passe
- [ ] Tâche cron active (`php artisan schedule:list`) et première sauvegarde réussie
- [ ] Copie des sauvegardes **hors du serveur** (autre machine, stockage en ligne) et test de restauration au moins une fois
- [ ] Pare-feu : seuls les ports 22 (SSH par clé), 80 et 443 ouverts (`sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable`)
- [ ] Mises à jour de sécurité automatiques du système (`sudo apt install unattended-upgrades`)
- [ ] Droits des fichiers : propriétaire `www-data`, `.env` en lecture seule (`chmod 640 .env`)

## Bonnes pratiques d'exploitation

- Donnez à chaque personne **son propre compte** et le rôle le plus restreint possible (un vendeur n'a pas accès à la trésorerie ni à la paie).
- Retirez immédiatement l'accès d'un employé qui quitte l'entreprise (Membres et rôles, ou suspension du compte).
- Consultez le journal d'audit en cas de doute sur une modification.
- Faites les mises à jour (`git pull`) régulièrement : elles sauvegardent puis migrent sans perte de données.
- Signalez une faille à l'administrateur du dépôt plutôt que dans une discussion publique.

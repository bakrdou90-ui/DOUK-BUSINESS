# Mise en production de DOUK BUSINESS

Ce guide installe DOUK BUSINESS sur un serveur Linux (VPS Ubuntu 24.04 : OVH, Hetzner, Contabo, DigitalOcean…).
Pour un poste Windows avec Laravel Herd, voir le README (`installer-windows.bat`).

## 1. Prérequis

| Élément | Version |
|---|---|
| PHP | 8.3 ou plus, extensions `bcmath`, `ctype`, `curl`, `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `zlib` |
| Base de données | MySQL 8 (ou MariaDB 10.11+) |
| Serveur web | Nginx (ou Apache) |
| Outils | Composer 2, Git, Certbot (HTTPS) |

```bash
sudo apt update && sudo apt install -y nginx mysql-server git unzip certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-bcmath php8.3-intl php8.3-curl php8.3-zip
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
```

## 2. Base de données

```bash
sudo mysql
```

```sql
CREATE DATABASE douk_business CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'douk'@'localhost' IDENTIFIED BY 'un-mot-de-passe-long-et-unique';
GRANT ALL PRIVILEGES ON douk_business.* TO 'douk'@'localhost';
FLUSH PRIVILEGES;
```

## 3. Code et configuration

```bash
sudo mkdir -p /var/www && cd /var/www
sudo git clone https://github.com/bakrdou90-ui/DOUK-BUSINESS.git douk-business
sudo chown -R www-data:www-data douk-business
cd douk-business
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data cp .env.example .env
sudo -u www-data php artisan key:generate
```

Dans `.env` :

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://erp.mon-domaine.sn

DB_CONNECTION=mysql
DB_DATABASE=douk_business
DB_USERNAME=douk
DB_PASSWORD=un-mot-de-passe-long-et-unique

SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
LOG_LEVEL=warning

MAIL_MAILER=smtp
MAIL_HOST=smtp.mon-fournisseur.com
MAIL_PORT=587
MAIL_USERNAME=…
MAIL_PASSWORD=…
MAIL_FROM_ADDRESS=no-reply@mon-domaine.sn

SUPER_ADMIN_EMAIL=admin@mon-domaine.sn
SUPER_ADMIN_PASSWORD=   # vide = mot de passe aléatoire affiché une seule fois

BACKUP_KEEP=14
BACKUP_TIME=02:15
```

Puis :

```bash
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan db:seed --force          # crée le super administrateur
sudo -u www-data php artisan douk:accounting-backfill # plan comptable de chaque entreprise
sudo -u www-data php artisan optimize
sudo -u www-data php artisan douk:check               # contrôle final
```

Ne lancez **pas** `DemoSeeder` en production (données fictives).

## 4. Nginx et HTTPS

`/etc/nginx/sites-available/douk-business` :

```nginx
server {
    listen 80;
    server_name erp.mon-domaine.sn;
    root /var/www/douk-business/public;
    index index.php;
    charset utf-8;
    client_max_body_size 20m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location = /sw.js { add_header Cache-Control "no-cache"; try_files $uri =404; }
    location ~* \.(css|js|svg|png|ico|webmanifest)$ { expires 30d; access_log off; try_files $uri =404; }
    location ~ /\.(?!well-known) { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/douk-business /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d erp.mon-domaine.sn     # certificat HTTPS gratuit, renouvelé automatiquement
```

## 5. Tâches planifiées (sauvegardes, nettoyage)

```bash
sudo crontab -u www-data -e
```

```cron
* * * * * cd /var/www/douk-business && php artisan schedule:run >> /dev/null 2>&1
```

Tâches incluses (`routes/console.php`) : sauvegarde de la base chaque nuit (`douk:backup`, `BACKUP_TIME`),
suppression des jetons API expirés, nettoyage des liens de réinitialisation.
Vérification : `php artisan schedule:list`.

## 6. File d'attente (facultatif)

Les e-mails et traitements différés utilisent la file `database`. Avec Supervisor :

`/etc/supervisor/conf.d/douk-worker.conf`

```ini
[program:douk-worker]
command=php /var/www/douk-business/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/douk-business/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

## 7. Mise à jour

```bash
cd /var/www/douk-business
sudo -u www-data php artisan douk:backup          # sauvegarde avant mise à jour
sudo -u www-data php artisan down
sudo -u www-data git pull
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data php artisan migrate --force      # migrations non destructives
sudo -u www-data php artisan douk:accounting-backfill
sudo -u www-data php artisan optimize
sudo supervisorctl restart douk-worker            # si la file d'attente est utilisée
sudo -u www-data php artisan up
```

## 8. Sauvegarde et restauration

- Automatique chaque nuit dans `storage/app/backups` (ou `BACKUP_PATH`), les `BACKUP_KEEP` plus récentes sont gardées.
- Manuelle : `php artisan douk:backup`, ou menu **Administration › Sauvegardes** (super administrateur) pour créer et télécharger.
- **Copiez régulièrement une sauvegarde hors du serveur** (exemple : `rclone copy storage/app/backups remote:douk` en cron).
- Restauration MySQL (remplace le contenu de la base) :

```bash
php artisan down
gunzip -c storage/app/backups/douk-2026-12-11-021500.sql.gz | mysql -u douk -p douk_business
php artisan optimize:clear && php artisan up
```

## 9. Hébergement mutualisé (cPanel, o2switch…)

1. Envoyez le projet **au-dessus** du dossier public (`~/douk-business`), puis faites pointer le domaine vers `~/douk-business/public`.
2. Créez la base MySQL dans cPanel et renseignez `.env`.
3. Dans « Terminal » ou « Tâches Cron » : `php artisan migrate --force`, puis le cron de la section 5.
4. La sauvegarde n'utilise pas `mysqldump` : elle fonctionne aussi en mutualisé.

## 10. Supervision

- Santé : `GET /up` (200 si l'application répond).
- Journaux : `storage/logs/laravel.log` (`LOG_LEVEL=warning` en production).
- Contrôle de configuration : `php artisan douk:check` (code de sortie 1 en cas de problème bloquant).

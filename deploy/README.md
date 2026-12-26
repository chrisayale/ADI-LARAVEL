# Mise en ligne d'ADI-digital

| Adresse | Rôle |
|---|---|
| `https://adi.kivugreen.cd` | L'application complète (pages et traitements) |
| `https://adi-api.kivugreen.cd` | Contrôle de santé sur `/up` ; le reste redirige vers le site |

L'application est un seul site Laravel : elle n'a pas encore d'API séparée.

Serveur : `95.216.18.142` (AlmaLinux 10). Il héberge aussi la réservation de bus (`guv`)
et les sites Kivugreen : ne modifiez ni leurs conteneurs, ni leurs fichiers, hors l'étape 2.

Trajet d'une requête : Cloudflare (HTTPS) → conteneur Caddy du projet `guv` (port 80) →
conteneur `web` (`172.18.0.1:8085`) → conteneur `app` (PHP) → conteneur `db` (PostgreSQL).

## 1. Préparer le serveur (une seule fois)

Docker, Compose, git et curl sont déjà installés. Vérifiez que le port est libre
(la commande ne doit rien afficher) :

```bash
ss -ltn | grep ':8085 '
```

S'il est pris, changez `WEB_PORT` dans `deploy/.env` et le port dans `deploy/Caddyfile.adi`.

```bash
git clone https://github.com/chrisayale/ADI-LARAVEL.git /opt/adi
cd /opt/adi
cp deploy/.env.example deploy/.env
chmod 600 deploy/.env
vi deploy/.env        # remplir APP_KEY et DB_PASSWORD
```

Si le dépôt devient privé, ajoutez une « deploy key » en lecture seule sur GitHub.

## 2. Domaine (après l'étape 4)

Les deux domaines arrivent déjà sur ce serveur par Cloudflare. Il reste à les déclarer
dans le Caddy existant. Ajoutez le bloc avec `cat >>` et n'utilisez pas `sed -i` : le
conteneur ne verrait pas un fichier remplacé.

```bash
cd /opt/guv/bus-booking-platform/BE-bus-booking-platform
caddy=be-bus-booking-platform-caddy-1
cp -p Caddyfile Caddyfile.avant-adi-$(date +%Y%m%d-%H%M%S)
cat /opt/adi/deploy/Caddyfile.adi >> Caddyfile
docker exec $caddy caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile \
  && docker exec $caddy caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile
```

`reload` ne coupe pas les autres sites, et garde l'ancienne configuration en cas d'erreur.
Pour annuler : `cat Caddyfile.avant-adi-<date> > Caddyfile`, puis relancez `caddy reload`.

Cloudflare joint le serveur en HTTP (mode « Flexible ») : ce tronçon n'est pas chiffré.
Passer en « Full (strict) » concerne tous les sites de `kivugreen.cd` : à prévoir à part.

## 3. Reprendre les données de Render (avant le premier `deploy.sh`)

Suspendez d'abord le site web sur Render, pour qu'aucun paiement ne soit saisi pendant
la copie. Sa base doit rester active. L'adresse se trouve dans Render > base > External Database URL.

```bash
cd /opt/adi/deploy
docker compose up -d --wait db
read -rs RENDER_URL && export RENDER_URL     # collez l'adresse, puis Entrée
docker compose exec -T -e RENDER_URL db sh -c \
  'pg_dump "$RENDER_URL" -Fc --no-owner --no-privileges' > render.dump
unset RENDER_URL
docker compose exec -T db sh -c \
  'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner --no-privileges --exit-on-error' < render.dump
```

Si `pg_dump` signale une version trop ancienne, mettez la version de Render dans
`POSTGRES_VERSION`. Faites-le avant d'avoir des données ici : une base existante ne
s'ouvre pas avec une autre version.

Les photos et documents envoyés sur Render ne sont pas dans la base. S'il en reste,
copiez-les dans `storage/app/public` du conteneur `app`.

Pour une base vide, lancez après le premier déploiement :

```bash
docker compose exec -u www-data -e HOME=/tmp app php artisan db:seed --class=RolePermissionSeeder --force
docker compose exec -u www-data -e HOME=/tmp app php artisan tinker
```

Gardez `-u www-data` pour toute commande `artisan` : lancée en `root`, elle crée des fichiers de
cache que le site ne peut plus modifier, et des pages répondent alors par une erreur 500.

Le premier crée les rôles. Dans le second, créez votre super administrateur, puis tapez `exit` :

```php
$u = App\Models\User::create(['name' => 'Votre nom', 'email' => 'vous@exemple.com', 'password' => Hash::make('un mot de passe long'), 'status' => 'active']);
$u->assignRole('super_admin');
```

N'utilisez pas `db:seed` sans `--class` : il crée un compte dont le mot de passe est dans le code.

## 4. Mettre en ligne

```bash
cd /opt/adi
git pull --ff-only
./deploy/deploy.sh
```

Le script construit les images, sauvegarde la base et les fichiers, applique les
migrations, redémarre, puis vérifie que le site répond.

Contrôles :

```bash
curl -I https://adi-api.kivugreen.cd/up      # 200
curl -I https://adi.kivugreen.cd/login       # 200
```

Si vous avez repris des données existantes, changez tout de suite le mot de passe de ces
comptes, ou désactivez-les : leurs mots de passe initiaux figurent dans le code.

- `guest@adi-digital.com` (super administrateur)
- `admin@sacco.com`, `treasurer@sacco.com`, `alice@ssacco.com`, `collector@sacco.com`
- `admin@kanzanza.com`

## 5. Sauvegardes

Tous les jours à 2 h (`crontab -e`) :

```
0 2 * * * /opt/adi/deploy/backup.sh >> /var/log/adi-backup.log 2>&1
```

Les fichiers restent 14 jours dans `deploy/backups`. Copiez-les aussi hors du serveur.

## 6. Revenir en arrière

`deploy/releases.log` liste les versions mises en ligne. Pour remettre l'avant-dernière :

```bash
cd /opt/adi/deploy
RELEASE=<version> WHATSAPP_RELEASE=$(git rev-parse --short HEAD:whatsapp) docker compose up -d --no-build --wait
```

Cela ne touche pas aux données. Pour restaurer aussi la base, **ce qui efface tout ce qui
a été saisi depuis la sauvegarde** :

```bash
docker compose stop web app
docker compose exec -T db sh -c \
  'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists --no-owner --exit-on-error' < backups/db-<date>.dump
RELEASE=<version> WHATSAPP_RELEASE=$(git rev-parse --short HEAD:whatsapp) docker compose up -d --no-build --wait
```

## 7. En cas de problème

```bash
cd /opt/adi/deploy
docker compose ps
docker compose logs --tail 80 app web
```

## WhatsApp

Le conteneur `whatsapp` (dossier `whatsapp/`, écrit en Go avec whatsmeow) est le seul relié à
WhatsApp. Le conteneur `scheduler` envoie chaque minute les notifications en attente et écrit les
rappels d'échéance à 8 h. Le secret qu'ils partagent, `WHATSAPP_TOKEN`, est créé par `deploy.sh`.

1. Prenez un numéro réservé à ADI : whatsmeow n'est pas officiel, WhatsApp peut bloquer le numéro.
2. Super admin > WhatsApp > « Relier un numéro », puis scannez le code avec ce téléphone.
3. Envoyez un message d'essai depuis la même page.

Un déploiement ne redémarre ce conteneur que si le dossier `whatsapp/` a changé : la connexion reste ouverte.
La liaison est gardée dans le volume `adi_whatsapp`. Elle n'est pas sauvegardée : en cas de perte,
scannez de nouveau le code. Journaux : `cd deploy && docker compose logs --tail 80 whatsapp scheduler`.
Si WhatsApp change son service et que plus rien ne passe, mettez whatsmeow à jour :
`cd whatsapp && go get go.mau.fi/whatsmeow@latest && go mod tidy && go test ./...`, puis redéployez.

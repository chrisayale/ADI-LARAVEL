#!/usr/bin/env bash
# Deploys the commit checked out on the server. Usage: ./deploy/deploy.sh
set -euo pipefail
cd "$(dirname "$0")"

[ -f .env ] || { echo "deploy/.env manque : copiez deploy/.env.example."; exit 1; }
for name in APP_KEY DB_PASSWORD; do
    grep -qE "^$name=.+" .env || { echo "$name est vide dans deploy/.env."; exit 1; }
done
if grep -qE '^APP_DEBUG=true' .env; then echo "APP_DEBUG doit rester a false."; exit 1; fi

# Secret shared by the site and the WhatsApp program: made once
if ! grep -qE '^WHATSAPP_TOKEN=.+' .env; then
    sed -i '/^WHATSAPP_TOKEN=/d' .env
    printf '\nWHATSAPP_TOKEN=%s\n' "$(openssl rand -hex 32)" >> .env
fi

RELEASE=$(git rev-parse --short HEAD)
# Named after its own code: the WhatsApp program only restarts when that code changes
WHATSAPP_RELEASE=$(git rev-parse --short HEAD:whatsapp)
export RELEASE WHATSAPP_RELEASE
docker compose build app web
if ! docker image inspect "adi-whatsapp:$WHATSAPP_RELEASE" > /dev/null 2>&1; then
    docker compose build whatsapp
fi

# Back up before anything changes, unless this is the first deployment.
if [ -n "$(docker compose ps -q --status running app)" ]; then
    ./backup.sh
fi

docker compose up -d --wait db
docker compose run --rm app php artisan migrate --force
docker compose up -d --wait

bind=$(sed -n 's/^WEB_BIND=//p' .env)
port=$(sed -n 's/^WEB_PORT=//p' .env)
for _ in $(seq 1 15); do
    if curl -fsS -H 'Host: adi-api.kivugreen.cd' "http://${bind:-127.0.0.1}:${port:-8085}/up" > /dev/null; then
        echo "$RELEASE" >> releases.log
        echo "Version $RELEASE en ligne."
        exit 0
    fi
    sleep 2
done
echo "Le site ne repond pas. Journaux : cd deploy && docker compose logs --tail 80 app web"
exit 1

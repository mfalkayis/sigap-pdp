#!/usr/bin/env bash
set -euo pipefail

echo "==> [1/5] Pulling latest code from origin/main..."
git pull origin main

echo "==> [2/5] Building & starting production containers..."
docker compose -f docker-compose.prod.yml up -d --build

echo "==> [3/5] Running database migrations..."
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force

echo "==> [4/5] Caching Laravel configuration, routes, and views..."
docker compose -f docker-compose.prod.yml exec -T app php artisan optimize

echo "==> [5/5] Restarting queue workers..."
docker compose -f docker-compose.prod.yml exec -T app php artisan queue:restart

echo ""
echo "Deployment complete! Container status:"
docker compose -f docker-compose.prod.yml ps

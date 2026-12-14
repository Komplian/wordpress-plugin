#!/usr/bin/env bash
# Installs WordPress in the containers of docker-compose.yml and activates the
# plugin, Yoast SEO and the Plugin Check tool. Safe to run again.
set -euo pipefail
cd "$(dirname "$0")"
docker compose up -d db wordpress
wp() { docker compose run --rm -T cli "$@"; }
for _ in $(seq 1 60); do
  if wp core is-installed >/dev/null 2>&1 || wp db check >/dev/null 2>&1; then break; fi
  sleep 2
done
if ! wp core is-installed >/dev/null 2>&1; then
  wp core install --url=http://localhost:8383 --title="Clínica Dental Sonrisa" --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
fi
wp language core install es_ES --activate >/dev/null 2>&1 || true
wp rewrite structure '/%postname%/' --hard >/dev/null
wp plugin activate komplian
wp plugin install wordpress-seo --activate >/dev/null 2>&1 || wp plugin activate wordpress-seo
wp plugin install plugin-check >/dev/null 2>&1 || true
echo "WordPress on http://localhost:8383/wp-admin (admin / admin)"

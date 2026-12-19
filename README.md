# Komplian Sales OS Connector

The official WordPress plugin of [Komplian](https://komplian.com) (slug `komplian-sales-os-connector` on WordPress.org). It connects a WordPress site to a Komplian workspace in one click:

- **Connect without copying keys.** «Connect with Komplian» in Settings → Komplian. You approve it in Komplian and come back. The plugin creates its own user, «Komplian», with the Author role and a closed list of capabilities (its own posts and their images; never `unfiltered_html` or anything that administers the site), and nobody can sign in with it.
- **Chat and website button** on every page, from a single switch.
- **Forms and booking calendars** as blocks («Komplian form», «Komplian calendar») or shortcodes: `[komplian_form slug="contact"]`, `[komplian_calendar slug="first-visit" display="button" label="Book"]`. Komplian's own scripts draw them; the plugin draws no popup of its own.
- **Your blog.** The articles you approve in Komplian are published by the «Komplian» user. With Yoast SEO or Rank Math, each article also gets its SEO title and description.

Disconnecting, from the plugin or from Komplian, deletes the plugin's application passwords. Your posts stay where they are.

## Requirements

WordPress 6.5 or later and PHP 7.4 or later. Application Passwords must be available: WordPress turns them off on sites without https, except on local sites.

## Developing

A real WordPress (7.2, PHP 8.3) with the plugin mounted read-only from this folder:

```bash
docker compose -f dev/docker-compose.yml up -d
bash dev/setup.sh
```

WordPress is at http://localhost:8383 (admin / admin, local only). The plugin talks to a Komplian API at `http://host.docker.internal:4383`, loads the chat in visitors' browsers from `http://localhost:4383` (the same API, at the address the browser can reach) and sends the browser to an app at `http://localhost:3383`. Change them with `KOMPLIAN_API_URL`, `KOMPLIAN_PUBLIC_API_URL` and `KOMPLIAN_APP_URL` in the environment of the `wordpress` service, or define them in `wp-config.php`.

`dev/setup.sh` also installs Yoast SEO and [Plugin Check](https://wordpress.org/plugins/plugin-check/).

### Checks

```bash
# PHP 7.4 syntax
for f in $(git ls-files '*.php'); do docker run --rm -v "$PWD":/p -w /p php:7.4-cli php -l "$f"; done

# The directory's checks, on the copy that ships (without dev/ and bin/)
bash bin/build-zip.sh
docker cp build/komplian-sales-os-connector komplian-wp-wordpress-1:/var/www/html/wp-content/plugins/komplian-built
docker compose -f dev/docker-compose.yml run --rm -T cli plugin check komplian-built --slug=komplian-sales-os-connector
docker exec komplian-wp-wordpress-1 rm -rf /var/www/html/wp-content/plugins/komplian-built
```

`--slug` makes Plugin Check read the text domain against the directory's slug, although the folder is called `komplian-built`.

### Translations

The source strings are English. On WordPress.org translations come from translate.wordpress.org, so `languages/` does not ship (`.distignore`). The Spanish catalogue in `languages/` is kept to import there. After changing a string:

```bash
docker compose -f dev/docker-compose.yml run --rm -T cli i18n make-pot wp-content/plugins/komplian wp-content/plugins/komplian/languages/komplian-sales-os-connector.pot --exclude=dev,bin,build --domain=komplian-sales-os-connector
# then update languages/komplian-sales-os-connector-es_ES.po
```

### Release

`bash bin/build-zip.sh` writes `build/komplian-sales-os-connector.zip`. It leaves out the files listed in `.distignore`.

## License

GPL-2.0-or-later. See `LICENSE`.

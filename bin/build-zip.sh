#!/usr/bin/env bash
# Builds komplian-sales-os-connector.zip as the WordPress.org directory would publish it: the
# repository without what .distignore lists. Nothing is compiled.
set -euo pipefail
cd "$(dirname "$0")/.."
out="${1:-build}"
slug=komplian-sales-os-connector
rm -rf "$out/$slug" "$out/$slug.zip"
mkdir -p "$out/$slug"
rsync -a --exclude-from=<(sed 's#^/##' .distignore) --exclude "$out" ./ "$out/$slug/"
(cd "$out" && zip -qr "$slug.zip" "$slug")
echo "$out/$slug.zip"

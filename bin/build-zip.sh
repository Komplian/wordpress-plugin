#!/usr/bin/env bash
# Builds komplian.zip as the WordPress.org directory would publish it: the
# repository without what .distignore lists. Nothing is compiled.
set -euo pipefail
cd "$(dirname "$0")/.."
out="${1:-build}"
rm -rf "$out/komplian" "$out/komplian.zip"
mkdir -p "$out/komplian"
rsync -a --exclude-from=<(sed 's#^/##' .distignore) --exclude "$out" ./ "$out/komplian/"
(cd "$out" && zip -qr komplian.zip komplian)
echo "$out/komplian.zip"

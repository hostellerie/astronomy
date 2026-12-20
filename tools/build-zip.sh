#!/bin/sh
# Astronomy | Deterministic Geeklog 2.2.2-compatible development package.
set -eu
cd "$(dirname "$0")/.."
version=$(php -r '$v = json_decode(file_get_contents("plugin.json"), true);
    if (!isset($v["version"]) || !preg_match("/\\A[0-9]+\\.[0-9]+\\.[0-9]+\\z/D", $v["version"])) exit(1);
    echo $v["version"];')
file="astronomy_${version}_2.2.2.zip"
mkdir -p dist
stage=$(mktemp -d "${TMPDIR:-/tmp}/astronomy-package.XXXXXX")
trap 'rm -rf -- "$stage"' EXIT HUP INT TERM
mkdir "$stage/astronomy"
cp LICENSE README.md ROADMAP.md CHANGELOG.md plugin.json *.php functions.inc "$stage/astronomy/"
for dir in admin docs language lib public_html templates; do cp -R "$dir" "$stage/astronomy/"; done
find "$stage/astronomy" -type f -exec chmod 0644 {} +
export TZ=UTC
find "$stage/astronomy" -type f -exec touch -t 200001010000.00 {} +
(cd "$stage" && find astronomy -type f | LC_ALL=C sort | zip -q -X "$file" -@)
unzip -tq "$stage/$file"
mv "$stage/$file" "dist/$file"
(cd dist && sha256sum "$file" > "$file.sha256")
echo "Generated dist/$file"

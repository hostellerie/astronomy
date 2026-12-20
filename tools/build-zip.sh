#!/bin/sh
# Astronomy | Build a reproducible Geeklog development ZIP (GPL-2.0-only).
set -eu
cd "$(dirname "$0")/.."
version=$(php -r '$v = json_decode(file_get_contents("plugin.json"), true);
    if (!isset($v["version"]) || !preg_match("/\A[0-9]+\.[0-9]+\.[0-9]+\z/D", $v["version"])) exit(1);
    echo $v["version"];')
mkdir -p dist
stage=$(mktemp -d "$PWD/dist/.stage.XXXXXX")
trap 'rm -rf -- "$stage"' EXIT HUP INT TERM
mkdir "$stage/astronomy"
cp LICENSE README.md ROADMAP.md CHANGELOG.md plugin.json *.php functions.inc "$stage/astronomy/"
for dir in admin docs language lib public_html templates; do cp -R "$dir" "$stage/astronomy/"; done
find "$stage/astronomy" -type f -exec chmod 0644 {} +
export TZ=UTC
find "$stage/astronomy" -type f -exec touch -t 200001010000.00 {} +
(cd "$stage" && find astronomy -type f | LC_ALL=C sort | zip -q -X candidate.zip -@)
unzip -tq "$stage/candidate.zip"
mv "$stage/candidate.zip" "dist/astronomy-$version.zip"
(cd dist && sha256sum "astronomy-$version.zip" > "astronomy-$version.zip.sha256")

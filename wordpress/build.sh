#!/usr/bin/env bash
# Makes the installable files: dist/alanfal-doc.zip (theme, includes the plugin) and dist/alanfal-core.zip.
set -euo pipefail
cd "$(dirname "$0")"
rm -rf dist && mkdir dist
zip -qr9 dist/alanfal-core.zip alanfal-core -x '*.DS_Store'
cp dist/alanfal-core.zip alanfal-doc/inc/alanfal-core.zip
zip -qr9 dist/alanfal-doc.zip alanfal-doc -x '*.DS_Store'
rm alanfal-doc/inc/alanfal-core.zip
ls -la dist

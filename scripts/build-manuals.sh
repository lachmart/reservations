#!/usr/bin/env bash
# Builds the customer PDF guides from docs/navody/*.html into resources/manuals/.
#
#   scripts/build-manuals.sh                    all guides
#   scripts/build-manuals.sh cameo-thunderwash  only guides whose file name contains this
#
# Output: resources/manuals/navod-<name>.pdf plus page count, and PNG previews
# in .build/manual-previews/ for a visual check. Needs Google Chrome and poppler
# (pdfinfo, pdftoppm). Run on the host, not in ddev.
set -euo pipefail

cd "$(dirname "$0")/.."
SRC=docs/navody
OUT=resources/manuals
PREVIEW=.build/manual-previews
CHROME="${CHROME:-/Applications/Google Chrome.app/Contents/MacOS/Google Chrome}"

[[ -x "$CHROME" ]] || { echo "Chrome not found at $CHROME (set CHROME=...)" >&2; exit 1; }
mkdir -p "$OUT" "$PREVIEW"

shopt -s nullglob
built=0
for html in "$SRC"/*.html; do
  name=$(basename "$html" .html)
  [[ "$name" == _* ]] && continue                 # _sablona.html etc.
  [[ -n "${1:-}" && "$name" != *"$1"* ]] && continue

  pdf="$OUT/navod-$name.pdf"
  "$CHROME" --headless=new --disable-gpu --no-pdf-header-footer \
    --virtual-time-budget=8000 --print-to-pdf="$PWD/$pdf" "file://$PWD/$html" 2>/dev/null

  pages=$(pdfinfo "$pdf" | awk '/^Pages:/ {print $2}')
  find "$PREVIEW" -name "$name-*.png" -delete
  pdftoppm -r 70 -png "$pdf" "$PREVIEW/$name"
  printf '%-45s %s page(s)  %s\n' "$pdf" "$pages" "$(du -h "$pdf" | cut -f1)"
  built=$((built + 1))
done

[[ $built -gt 0 ]] || { echo "No guide matched." >&2; exit 1; }
echo "Previews: $PREVIEW/"

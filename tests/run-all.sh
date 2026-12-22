#!/bin/sh
# Usage: DOLIBARR_SRC=/path/to/dolibarr-source tests/run-all.sh
# Runs unit, gating, language and render tests against the TCPDF/TCPDI of the given Dolibarr tree.
set -e
cd "$(dirname "$0")"
export TESTOUT="${TESTOUT:-/tmp/simpleqrbill-tests-$$}"
php unit.php
php gating.php
php langs.php
php render.php
python3 decode.py "$TESTOUT" || { echo "decode.py failed or missing deps (pip install pymupdf opencv-python-headless)"; exit 1; }

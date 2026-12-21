#!/bin/sh
# Builds module_simpleqrbill-<version>.zip (folder "simpleqrbill" at the zip root; no tests, no dev files).
set -e
cd "$(dirname "$0")"
V=$(sed -n "s/.*\$this->version = '\([^']*\)'.*/\1/p" core/modules/modSimpleQrBill.class.php)
[ -n "$V" ] || { echo "version not found"; exit 1; }
T=$(mktemp -d); mkdir "$T/simpleqrbill"
cp -r admin class core langs ChangeLog.md LICENSE README.md README-fr_FR.md "$T/simpleqrbill/"
(cd "$T" && zip -qr "module_simpleqrbill-$V.zip" simpleqrbill)
mv "$T/module_simpleqrbill-$V.zip" .
rm -rf "$T"
echo "module_simpleqrbill-$V.zip"

#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 2 || ( $1 != github && $1 != wporg ) || -z $2 ]]; then
	echo "Usage: bin/build-zip.sh <github|wporg> <output.zip>" >&2
	exit 2
fi

output=$2
if [[ -e $output || -L $output ]]; then
	echo "Refusing to overwrite $output" >&2
	exit 1
fi

root=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
temp=$(mktemp -d)
trap 'rm -rf "$temp"' EXIT

git -C "$root" archive --prefix=lingobridge/ HEAD | tar -xf - -C "$temp"
if [[ $1 == wporg ]]; then
	rm -f "$temp"/lingobridge/languages/*.{po,mo,l10n.php,json}
fi

(
	cd "$temp"
	zip -qr release.zip lingobridge/
)
# Publish from the caller's directory and guard against a concurrent build.
set -C
cat "$temp/release.zip" > "$output"
count=$(unzip -Z1 "$temp/release.zip" | awk '!/\/$/ { n++ } END { print n+0 }')
printf 'Created %s (%s files)\n' "$output" "$count"

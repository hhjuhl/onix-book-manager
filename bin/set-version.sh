#!/usr/bin/env bash
# Set the plugin version everywhere and start a changelog section. Usage: bin/set-version.sh 0.3.0
set -euo pipefail

version="${1:-}"
if ! [[ "$version" =~ ^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(-[0-9A-Za-z.-]+)?$ ]]; then
	echo "Use a semantic version, such as 0.3.0" >&2
	exit 1
fi
cd "$(dirname "$0")/.."

perl -pi -e "s/^( \* Version:\s*).*/\${1}$version/; s/(define\( 'OBM_VERSION', ')[^']*/\${1}$version/" onix-book-manager.php
perl -pi -e "s/^(Stable tag:\s*).*/\${1}$version/" readme.txt
if ! grep -qF "## [$version]" CHANGELOG.md; then
	perl -0pi -e "s/\n## \[/\n## [$version] - $(date +%F)\n\n## [/" CHANGELOG.md
fi

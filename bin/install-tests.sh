#!/usr/bin/env bash
# Download WordPress, WooCommerce and the ONIX schema used by the tests.
set -euo pipefail

WP_VERSION="${WP_VERSION:-6.9.1}"
WC_VERSION="${WC_VERSION:-10.5.0}"
DIR="$(cd "$(dirname "$0")/.." && pwd)/tests/tmp"
mkdir -p "$DIR"

fetch() {
	curl -fsSL --retry 3 -o "$DIR/$1.zip" "$2"
	unzip -qo "$DIR/$1.zip" -d "$DIR/$3"
}

[ -d "$DIR/wordpress" ] || fetch wordpress "https://downloads.wordpress.org/release/wordpress-$WP_VERSION.zip" .
[ -d "$DIR/woocommerce" ] || fetch woocommerce "https://downloads.wordpress.org/plugin/woocommerce.$WC_VERSION.zip" .
[ -d "$DIR/xsd" ] || fetch xsd "https://dbk.dk/wp-content/uploads/2025/11/ONIX_3_1_XSD.zip" xsd

#!/usr/bin/env bash
# Vendor the web3e/crypto-gateway-php SDK into includes/lib/ so the plugin ships self-contained
# (WordPress hosts have no Composer). Prefers a Composer install; falls back to a sibling checkout.
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
dest="$root/includes/lib/Web3e/Gateway"

if [ -d "$root/vendor/web3e/crypto-gateway-php/src" ]; then
  src="$root/vendor/web3e/crypto-gateway-php/src"
elif [ -d "$root/../crypto-gateway-php/src" ]; then
  src="$root/../crypto-gateway-php/src"
else
  echo "SDK source not found. Run 'composer require web3e/crypto-gateway-php' or clone it as a sibling of this repo." >&2
  exit 1
fi

mkdir -p "$dest"
cp "$src"/*.php "$dest"/
echo "Vendored SDK from: $src -> $dest"
ls -1 "$dest"

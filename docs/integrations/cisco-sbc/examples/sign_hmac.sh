#!/usr/bin/env bash
set -euo pipefail

if [[ $# -lt 1 || -z "${1:-}" ]]; then
  echo "Uso: cat body.json | ./sign_hmac.sh <secret>" >&2
  exit 1
fi

secret="$1"
# -hmac lee el mensaje desde STDIN en binario y emite el digest hexadecimal.
openssl dgst -sha256 -hmac "$secret" | awk '{print $NF}'

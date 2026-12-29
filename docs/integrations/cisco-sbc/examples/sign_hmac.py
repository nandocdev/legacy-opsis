#!/usr/bin/env python3
"""Firma HMAC-SHA256 del cuerpo crudo leído desde STDIN (stdlib only)."""

import hashlib
import hmac
import sys


def main() -> int:
    if len(sys.argv) < 2 or not sys.argv[1]:
        sys.stderr.write("Uso: cat body.json | python3 sign_hmac.py <secret>\n")
        return 1

    secret = sys.argv[1].encode("utf-8")
    body = sys.stdin.buffer.read()
    signature = hmac.new(secret, body, hashlib.sha256).hexdigest()
    sys.stdout.write(signature + "\n")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())

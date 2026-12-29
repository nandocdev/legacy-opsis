#!/usr/bin/env python3
"""Prueba de aceptación del contrato HMAC OPSIS-SBC (stdlib only).

Uso:
  python3 acceptance.py --base-url https://opsis.example --secret SECRET \
    --queue-name "Cola Demo" --call-id "CISCO-SBC-ACCEPT-1"
"""

import argparse
import hashlib
import hmac
import json
import sys
import urllib.error
import urllib.request
from datetime import datetime, timezone


def sign(secret: str, body: bytes) -> str:
    return hmac.new(secret.encode("utf-8"), body, hashlib.sha256).hexdigest()


def request(base_url: str, method: str, path: str, body: bytes, signature: str, header: str) -> tuple[int, str]:
    url = base_url.rstrip("/") + path
    request_obj = urllib.request.Request(
        url,
        data=body,
        method=method,
        headers={
            "Content-Type": "application/json",
            "Accept": "application/json",
            header: signature,
        },
    )

    try:
        with urllib.request.urlopen(request_obj, timeout=15) as response:
            return response.status, response.read().decode("utf-8", errors="replace")
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode("utf-8", errors="replace")


def compact_json(payload: dict) -> bytes:
    return json.dumps(payload, separators=(",", ":"), ensure_ascii=False).encode("utf-8")


def main() -> int:
    parser = argparse.ArgumentParser(description="Aceptación HMAC OPSIS-SBC")
    parser.add_argument("--base-url", required=True)
    parser.add_argument("--secret", required=True)
    parser.add_argument("--queue-name", default="Cola Demo")
    parser.add_argument("--call-id", default=f"CISCO-SBC-ACCEPT-{int(datetime.now(timezone.utc).timestamp())}")
    parser.add_argument("--header", default="X-Cisco-Signature")
    args = parser.parse_args()

    now = datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
    start_payload = {
        "call_id": args.call_id,
        "queue_name": args.queue_name,
        "ani": "6612-3456",
        "timestamp": now,
    }
    start_body = compact_json(start_payload)
    start_signature = sign(args.secret, start_body)

    failures: list[str] = []

    def check(name: str, condition: bool, detail: str) -> None:
        status = "PASS" if condition else "FAIL"
        print(f"[{status}] {name}: {detail}")
        if not condition:
            failures.append(name)

    status, body = request(args.base_url, "POST", "/api/contact-center/calls/start", start_body, start_signature, args.header)
    check("start firmado", status in (200, 201), f"HTTP {status} {body[:300]}")

    record_id = None
    try:
        record_id = json.loads(body).get("callRecordId")
    except json.JSONDecodeError:
        pass

    status, body = request(args.base_url, "POST", "/api/contact-center/calls/start", start_body, start_signature, args.header)
    check("start replay idempotente", status == 200, f"HTTP {status} {body[:300]}")

    tampered_start_body = compact_json({**start_payload, "ani": "6612-9999"})
    status, body = request(args.base_url, "POST", "/api/contact-center/calls/start", tampered_start_body, start_signature, args.header)
    check("start alterado rechazado", status == 403, f"HTTP {status} {body[:300]}")

    if record_id is None:
        check("close firmado", False, "No se obtuvo callRecordId del start")
        return 1

    close_payload = {
        "call_id": args.call_id,
        "end_timestamp": now,
        "call_status": "closed",
    }
    close_body = compact_json(close_payload)
    close_signature = sign(args.secret, close_body)

    close_path = f"/api/contact-center/calls/{record_id}/close"
    status, body = request(args.base_url, "PUT", close_path, close_body, close_signature, args.header)
    check("close firmado", status == 200, f"HTTP {status} {body[:300]}")

    status, body = request(args.base_url, "PUT", close_path, close_body, close_signature, args.header)
    check("close replay idempotente", status == 200, f"HTTP {status} {body[:300]}")

    tampered_close_body = compact_json({**close_payload, "call_status": "abandoned"})
    status, body = request(args.base_url, "PUT", close_path, tampered_close_body, close_signature, args.header)
    check("close alterado rechazado", status == 403, f"HTTP {status} {body[:300]}")

    if failures:
        print(f"\nRESULTADO: FAIL ({', '.join(failures)})")
        return 1

    print(f"\nRESULTADO: PASS (call_id={args.call_id}, callRecordId={record_id})")
    return 0


if __name__ == "__main__":
    sys.exit(main())

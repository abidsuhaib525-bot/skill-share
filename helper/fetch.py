#!/usr/bin/env python3
"""Server-side fetch with a real Chrome TLS fingerprint (curl_cffi).

Cloudflare scores the TLS/JA3 fingerprint long before it looks at cookies, so a
plain curl request is challenged no matter how fresh the session is. This helper
impersonates Chrome, which is what lets the site work with cookies only - no
browser open, no per-visitor login.
"""
import argparse
import json
import sys

from curl_cffi import requests as cr


def load_netscape(path):
    jar = {}
    if not path:
        return jar
    try:
        with open(path, "r", encoding="utf-8", errors="replace") as fh:
            for line in fh:
                line = line.strip()
                if not line or line.startswith("#"):
                    continue
                parts = line.split("\t")
                if len(parts) < 7:
                    continue
                name, value = parts[5], parts[6]
                if name:
                    jar[name] = value
    except OSError:
        pass
    return jar


def main():
    p = argparse.ArgumentParser()
    p.add_argument("--url", required=True)
    p.add_argument("--out", required=True)
    p.add_argument("--cookies", default="")
    p.add_argument("--referer", default="https://www.skillshare.com/")
    p.add_argument("--impersonate", default="chrome")
    p.add_argument("--max-bytes", type=int, default=8_000_000)
    p.add_argument("--headers", default="{}")
    p.add_argument("--timeout", type=int, default=40)
    p.add_argument("--allow-status", action="store_true")
    p.add_argument("--method", default="GET")
    p.add_argument("--data-file", default="")
    args = p.parse_args()

    try:
        extra = json.loads(args.headers or "{}")
    except json.JSONDecodeError:
        extra = {}

    headers = {"Referer": args.referer}
    for key, value in extra.items():
        # the UA must match the impersonated fingerprint, never override it
        if key.lower() == "user-agent":
            continue
        headers[key] = value

    result = {"ok": False}
    try:
        data = None
        if args.data_file:
            with open(args.data_file, "r", encoding="utf-8") as fh:
                data = fh.read()
        if args.method.upper() == "POST":
            resp = cr.post(
                args.url,
                impersonate=args.impersonate,
                cookies=load_netscape(args.cookies),
                headers=headers,
                data=data or "",
                timeout=args.timeout,
                allow_redirects=True,
                verify=True,
            )
        else:
            resp = cr.get(
                args.url,
                impersonate=args.impersonate,
                cookies=load_netscape(args.cookies),
                headers=headers,
                timeout=args.timeout,
                allow_redirects=True,
                verify=True,
            )
        body = resp.text
        truncated = len(body) > args.max_bytes
        result = {
            "ok": True,
            "status": resp.status_code,
            "url": str(resp.url),
            "truncated": truncated,
            "body": body[: args.max_bytes],
            "headers": {k.lower(): v for k, v in resp.headers.items()},
            "cookies": "; ".join(f"{k}={v}" for k, v in resp.cookies.items()),
        }
    except Exception as exc:  # noqa: BLE001 - surface everything to PHP
        result = {"ok": False, "error": f"{type(exc).__name__}: {exc}"}

    with open(args.out, "w", encoding="utf-8") as fh:
        json.dump(result, fh)
    return 0 if result.get("ok") else 1


if __name__ == "__main__":
    sys.exit(main())
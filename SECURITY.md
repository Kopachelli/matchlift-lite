# Security Policy

## Reporting a vulnerability

Please report security issues privately to **security@matchlift.dev**. Do not open a public issue.

Include: affected version, a description, reproduction steps, and impact. We aim to acknowledge
within 3 business days and to ship a fix promptly, crediting you unless you prefer otherwise.

## Scope

MatchLift is **display only** — it does not process payments or write donation data. The main
surface area is:

- Admin AJAX endpoints (nonce + `manage_options` protected).
- Output escaping of the frontend scope wrapper.

## Supported versions

The latest minor release receives security fixes.

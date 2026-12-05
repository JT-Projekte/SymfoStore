# Security and privacy

## HTTP headers and Content-Security-Policy

Every response carries `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`,
`Permissions-Policy`, `Cross-Origin-Opener-Policy` and – on HTTPS in production – HSTS.

The storefront sends a strict Content-Security-Policy: scripts only from the shop itself plus a
per-request nonce. Inline scripts in your own templates need the nonce:

```twig
<script nonce="{{ csp_nonce() }}">…</script>
```

To allow an external service (e.g. analytics that you load after cookie consent), extend the policy
in `custom/config/services.yaml`:

```yaml
parameters:
    symfostore.csp_extra:
        script-src: ['https://plausible.io']
        connect-src: ['https://plausible.io']
```

The admin allows inline scripts (EasyAdmin needs them) but no external sources. Forms may post to the
hosted payment pages of Stripe and PayPal.

## Content

- Customer input is always escaped.
- Rich text from the admin (descriptions, legal texts) is sanitized on output (sanitizer
  `app.rich_text`): scripts, event handlers, `style` attributes and `javascript:` links are removed.

## Back office

- Two-factor authentication (TOTP) is mandatory for every admin user.
- Roles: `ROLE_ADMIN` > `ROLE_SHOP_MANAGER` > `ROLE_SUPPORT` / `ROLE_WAREHOUSE`.
- Every change made in the back office is recorded in the audit log (System → Audit log): who, when,
  which object, old and new values. Passwords, TOTP secrets and tokens are masked.
- Change the admin URL with `ADMIN_PATH` to reduce automated login attempts.

## Personal data in logs

- IP addresses in application logs are shortened (IPv4 last octet, IPv6 last 80 bits).
- The 404 log stores path, hits and the referrer without query string – no IP addresses.
- The bundled Caddy configuration writes no access log.
- Rate limiting (login, registration, coupons, withdrawal) keeps IP-based counters in the cache for at
  most one hour.

## Dependencies

Dependabot opens weekly pull requests for Composer packages and GitHub Actions; major versions of
EasyAdmin are excluded and upgraded deliberately. CI runs `composer audit` on every push.

## Reporting vulnerabilities

Please do not open public issues for vulnerabilities; use GitHub's private vulnerability reporting
of the repository.

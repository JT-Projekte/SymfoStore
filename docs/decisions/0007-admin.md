# 0007 – Admin: EasyAdmin 4, mandatory TOTP, configurable path

Date: 2026-12-05 · Status: accepted

- EasyAdmin is pinned to **4.x** as required (Composer would pick 5.x). Deprecated 4.x APIs are
  avoided (`MenuItem::linkTo()`, `#[AdminRoute]`).
- The admin lives under `ADMIN_PATH` (env var, default `admin`). Because routes and firewall
  patterns are compiled, the Kernel reads it at container build time; changing it requires a
  cache clear.
- 2FA (TOTP, scheb/2fa) is **mandatory**: an admin without a confirmed secret is redirected to the
  enrolment page (QR code) before any admin page can be used. `symfostore:admin:create` resets 2FA.
- Roles: `ROLE_ADMIN` > `ROLE_SHOP_MANAGER` > (`ROLE_SUPPORT`, `ROLE_WAREHOUSE`), all implying
  `ROLE_BACKOFFICE` (admin area access). CRUD controllers and menu items check the least
  privileged role that needs them.
- Prices and stock are edited inside the product form, but persisted through the Pricing and
  Inventory modules' services (`ProductVariantType`).

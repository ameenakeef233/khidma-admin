# Task 01 — Laravel administrator authorization

Status: RESOLVED in the local audit branch; not deployed. Scope is Laravel
management-route authorization only, not overall KHIDMA production security.

## Root cause and confirmed impact

Management routes previously used authentication alone. Public Laravel
registration created and authenticated any account. The pre-fix SQLite tests
confirmed ordinary users could GET /users (200), change another profile's role
from 1 to 3, and delete that profile. Public registration also led to management
access. Unauthorized listing POST reached validation (422); a successful listing
insert was not claimed. Tests operated on synthetic in-memory records only.

## Administrator identity

The owner supplied the administrator email after reviewing the proposed
server-side ID allowlist. A read-only transaction against public.users found
exactly one matching existing Laravel account, ID 1. Only its ID was selected;
no password or credential value was printed, and no live row was changed.

Laravel authenticates App\Models\User through its web session guard. Mobile
profiles.role and Supabase auth identities are not used for admin authorization.
Local ignored .env now contains KHIDMA_ADMIN_USER_IDS=1. No email or account ID
is hardcoded in application logic. Runtime inspection confirmed the effective
allowlist is ["1"] and configuration is not cached locally.

Only existing owner-verified Laravel users IDs may be provisioned. Never
pre-authorize future account IDs. IDs remain privileged until the server-side
configuration removes them. Email/profile edits and registration inputs cannot
alter membership. Deprovision IDs when accounts are deleted; do not reuse IDs.

## Scoped changes

- app/Http/Middleware/EnsureAdministrator.php:12 — checks the web guard User
  against a strict server-side string-ID allowlist; empty/malformed membership
  denies access with 403.
- config/admin.php:6 — parses KHIDMA_ADMIN_USER_IDS, accepts positive integer
  IDs only, defaults to an empty list. Does not trust request parameters.
- routes/web.php:25 — protects the entire existing management route group;
  removes the overridden duplicate dashboard definition. Existing user
  marketplace route additions are preserved. Login/logout/profile routes stay
  separate from management authorization.
- bootstrap/app.php:16 — orders authorization before SubstituteBindings, so
  unauthorized requests do not reach model binding or controllers.
- .env.example:67 — documents an empty default; no administrator is implicitly
  authorized in a fresh installation.
- tests/Feature/Security/AdminAuthorizationTest.php:50 — 14 security tests.
- This report replaces the earlier blocked checkpoint.
- Local ignored .env receives only the verified administrator ID setting.

Registration remains available for ordinary Laravel accounts, preserving
existing functionality. It does not confer administration rights; its existing
redirect to /dashboard leads to 403 for an unapproved registrant. The supplied
role/is_admin/id/config payload fields cannot bypass authorization.

## Executed tests

All tests use existing PHPUnit/Laravel dependencies, SQLite :memory:, array
mail/session/cache, and synthetic data. The security fixture checks the database
driver and name BEFORE fixture DDL. No app schema/migration file was changed.
The normal Laravel test CSRF bypass applies; these are authorization tests, not
proof of CSRF protection. An authenticated attacker can obtain their own CSRF
token, so CSRF alone could not fix the original issue.

| Run | Tests | Assertions | Result |
|---|---:|---:|---|
| Original suite before fix | 25 | 61 | 25 passed |
| Initial authorization reproduction before fix | 6 | 18 | 1 passed, 5 failed |
| Full suite before fix | 31 | 79 | 26 passed, 5 failed |
| Original six security regressions after fix | 6 | 20 | 6 passed |
| Expanded authorization suite after fix | 14 | 279 | 14 passed |
| Complete final suite after scoped formatting | 39 | 340 | 39 passed |

Coverage executed:

- Every current management route and verb: 35 routes / 59 route-method pairs,
  including HEAD, POST, PUT, PATCH and DELETE; guests redirect to login and
  ordinary authenticated users receive 403. Nonexistent target IDs also get
  denied before binding, rather than relying on a 404.
- Registration with role/is_admin hints and attempts to inject the approved ID
  or allowlist configuration remains unauthorized.
- Verified administrator identity represented by a synthetic Laravel account
  with ID 1: real login controller, dashboard, user list/detail, listing create
  form and validation, profile update/delete, logout and post-logout denial.
- Allowlist revocation blocks an existing session on its next management request;
  account profile and logout remain accessible.
- Changed/reclaimed email and role-3 mobile profiles do not confer admin access.
- Empty/malformed allowlist values deny access.

Runtime inventory independently confirmed 35 management routes, 59 method pairs,
zero management routes missing the middleware, and the expected local allowlist.
Existing Pint formatted only the explicitly scoped files. No new tools installed.

Reproduce:

```sh
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL='' CACHE_STORE=array SESSION_DRIVER=array MAIL_MAILER=array QUEUE_CONNECTION=sync LOG_CHANNEL=stderr VIEW_COMPILED_PATH=/private/tmp php vendor/bin/phpunit --do-not-cache-result
```

Add `--group admin-authorization` for the 14 focused tests.

## Limits, remaining risks and rollout

No live administrator password login/browser E2E was performed: account identity
was verified read-only and login/access regression used isolated fixtures. The
full business behavior of every controller was not re-tested; all management
route/verb denial paths were exercised. No payments, payouts, emails or live
management mutations were triggered. Other audit findings remain outside scope.
Application authorization does not resolve independent Supabase grants/RLS risks.

No deployment was performed. Before deploying elsewhere, identify the approved
Laravel account ID in THAT environment, set KHIDMA_ADMIN_USER_IDS, and rebuild
any Laravel config cache through the normal rollout. Empty configuration blocks
all management access intentionally. Removing an ID plus refreshing cached
configuration revokes access on the next request. Do not copy local IDs blindly
across independently provisioned databases.

## Git and scope verification

Branch: codex/khidma-quality-audit. No commits, pushes, merges or deployment.
Task 01 adds middleware/config/test/report files, changes routes/bootstrap/
.env.example, and configures the ignored local .env. Existing marketplace
controller/model/view edits remain byte-identical to the task-start snapshot;
its route additions remain present. No mobile, payment logic, business-rule,
AGENTS.md, composer.json/lock, schema or RLS edits. A pre-existing trailing-space
warning in MarketplaceListingController.php:51 is left untouched.

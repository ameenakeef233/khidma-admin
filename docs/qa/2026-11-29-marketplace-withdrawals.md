# Marketplace management and withdrawal transitions

Fixed missing UUID helper import, COD form/validation support, actionable foreign-key
history protection, and conditional pending-only withdrawal process/reject updates.
No payout integration or financial policy change. No database migration deployed.

Validation: full SQLite-memory suite 49 tests/409 assertions passes. Before fixes,
Marketplace regression had 3 failures of 4; withdrawal regression 2 failures of 3.
Actual browser with current Laravel source on loopback port8017 and disposable
SQLite fixtures: login, dashboard, create COD listing (25 + 3 fee), edit preserving
COD, attempt deletion with linked order (blocked with visible error), logout.
Database inspection confirms stored values. Synthetic listing UUID:
e1bdc0a9-d7f7-4e04-9931-1c4a627cfa36; synthetic order qa-browser-order.

Herd admin.test timed out, so existing app served via artisan serve --no-reload.
This flag is mandatory for isolated browser tests: default reload mode discards
inherited DB overrides. First synthetic login failed before diagnosis; no admin
mutation occurred. Restart preserved SQLite/mail/session overrides. Credentials
and bank data are synthetic only. Hosted admin/mobile synchronization unverified.

Mobile continuation and master requirements: /Users/macbook/Developer/fyptest/docs/qa/HANDOVER.md.

# Plan: Laravel Consent Ledger

A small package that blocks third-party scripts until the visitor agrees, and keeps a
tamper-evident record of each choice. It is not legal advice.

**Supported:** Laravel 12 (PHP 8.2 to 8.5, security fixes until 24 Feb 2027) and Laravel 13 (PHP 8.3 to 8.6).
PHP 8.2 security support ends 31 Dec 2026. It stays because the brief says 8.2+.

## Files

    composer.json  LICENSE  README.md  pint.json  phpstan.neon  phpunit.xml
    config/consent.php
    database/migrations/create_consent_records_table.php
    routes/consent.php
    src/ConsentServiceProvider.php
    src/Consent.php                    read and record consent
    src/Ledger/HashChain.php           append and verify
    src/Ledger/VerificationResult.php  result of a check
    src/Facades/Consent.php            static access to Consent
    src/Models/ConsentRecord.php       refuses update and delete
    src/Http/ConsentController.php
    src/Http/AssetController.php       serves the JS and CSS
    src/Http/StoreConsentRequest.php
    src/Events/{ConsentGiven,ConsentChanged,ConsentWithdrawn}.php
    src/Console/VerifyCommand.php
    resources/views/components/{banner,preferences,scripts}.blade.php
    resources/js/consent.js  resources/css/consent.css  resources/lang/en/consent.php
    tests/Unit/  tests/Feature/  demo/  .github/workflows/tests.yml

## Database: `consent_records`

| Column | Type | Note |
|---|---|---|
| id | bigint | chain order |
| visitor_id | uuid, indexed | random, not tied to a user account |
| action | string | `given`, `changed`, `withdrawn` |
| categories | json | category => bool |
| policy_version | unsigned int | raising it shows the banner again |
| ip_hash | char(64), null | keyed hash, off by default |
| previous_hash | char(64), **unique** | 64 zeros for the first row |
| hash | char(64), unique | SHA-256 of all columns above except id, plus created_at |

A one-row table, `consent_chain_head`, holds the newest hash. Writers lock it, so simultaneous requests
queue. The unique `previous_hash` is a second guard against forking.
The hash covers the real columns, so editing any of them is detected.

## Public API

- Blade: `<x-consent::scripts />`, `<x-consent::banner />`, `<x-consent::preferences />`
- HTML: `<script type="text/plain" data-consent="analytics">`; any element with `data-consent-open` reopens the dialog
- PHP: `Consent::allows('analytics')`, `Consent::record([...])`, `Consent::withdraw()`
- HTTP: `POST /consent`, `DELETE /consent` (web middleware, CSRF, rate-limited); `GET /consent/script`, `/style`, `/token`
- Events: `ConsentGiven`, `ConsentChanged`, `ConsentWithdrawn`
- Command: `php artisan consent:verify`, which reports the first broken row, or the row count and last hash
- Config: categories (`necessary` is always on), policy version, cookie name and lifetime, rate limit, IP hashing

Accept and Reject are the same style of button, side by side, on the first screen.

## Known limits (go in the README)

- Deleting the newest rows and also rewinding the head, or rewriting the whole chain, is only detected if you saved an earlier last hash elsewhere.
- Withdrawing reloads the page. It cannot undo scripts that already ran or delete third-party cookies.
- Only tags you mark are blocked. Nothing is detected automatically.
- Rows are never deleted, so there is no pruning or erasure tool.

## Will not build

Licence keys, control plane, billing, geo rules, frameworks per region, analytics, white-label,
admin UI, cookie scanner, HTML-rewriting middleware, user-account linking, translations beyond English.

## Two decisions I am least sure about

1. **Plain SHA-256, not HMAC.** It is easy to read and survives `APP_KEY` rotation. But someone with
   database write access can rebuild the whole chain. HMAC with a separate key prevents that unless
   the key also leaks, at the cost of one more setup step.
2. **The consent cookie is readable by JavaScript (not encrypted).** Script release then works on
   cached pages. A visitor can edit it, but that only changes what runs in their own browser, and
   the database records only what was submitted.

## Order of work

Skeleton, config, migration, model → service, chain, unit tests → routes, feature tests →
Blade and JavaScript → CI → README → demo. Stop for review after each.

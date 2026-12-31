<h1><img src="art/header.svg" alt="Laravel Consent Ledger: scripts wait for a yes, and every choice is chained to the one before"></h1>

<p align="center">
  <a href="#install">Install</a> ·
  <a href="#how-the-hash-chain-works">How the chain works</a> ·
  <a href="#troubleshooting">Troubleshooting</a> ·
  <a href="#limits">Limits</a>
</p>

Cookie consent for Laravel. It blocks the third-party scripts you mark until the visitor agrees, and
keeps a hash-chained record of each choice.

It does not make your site compliant with any law, and nothing here is legal advice.

![The consent banner with Accept all, Reject all and Choose, and the preferences dialog in light and dark mode](art/screens.png)

## What it does

- A banner and a preferences dialog, usable with a keyboard and built for screen readers
- Accept and Reject look the same and sit side by side. A "Cookie settings" button stays for changing or withdrawing
- Scripts you mark do not run until their category is allowed
- Categories come from a config file. `necessary` is always on
- Each choice is added to a database table; `php artisan consent:verify` reports the first broken link
- Events when consent is given, changed or withdrawn
- Plain JavaScript with no dependencies, and no build or publish step

## Requirements

| | Tested in CI |
|---|---|
| Laravel 12 | PHP 8.2 to 8.5 |
| Laravel 13 | PHP 8.3 to 8.6 |
| MySQL | 8.4, 9.7 |
| MariaDB | 10.11, 11.4, 11.8, 12.3 |
| PostgreSQL | 15, 18 |

SQLite runs the test suite too.

## Install

```bash
composer require rajucs/laravel-consent-ledger
php artisan migrate
```

Then add three components to your layout:

```blade
<head>
    <x-consent::scripts />
</head>
<body>
    <x-consent::banner />
    <x-consent::preferences />

    {{-- your page --}}
</body>
```

Put the banner right after `<body>`, so keyboard users reach it first.

Then mark each script that needs consent. Add `type="text/plain"` and name the category:

```html
<script type="text/plain" data-consent="analytics"
        src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXX"></script>

<script type="text/plain" data-consent="analytics">
    // runs after the file above has loaded
</script>
```

For a module script, add `data-type="module"`. **A script without the mark is not blocked.**

## Try the demo

```bash
git clone https://github.com/rajucs/laravel-consent-ledger
cd laravel-consent-ledger/demo
composer setup
php artisan serve
```

It shows a blocked script being released, the records as they chain, and what the check says after a row is edited. See [demo/README.md](demo/README.md).

## Settings

```bash
php artisan vendor:publish --tag=consent-config   # categories, policy link, cookie, rate limit
php artisan vendor:publish --tag=consent-views    # banner and dialog markup
php artisan vendor:publish --tag=consent-lang     # text and translations
```

- Raise `policy_version` when your policy or your categories change. Visitors are asked again.
- `<x-consent::banner :launcher="false" />` hides the "Cookie settings" button. Then give visitors
  your own way back: any element with `data-consent-open` opens the dialog.
- `<x-consent::scripts :styles="false" />` leaves out the CSS. To only recolour it, override the
  `--consent-*` variables.

## Using it from code

```php
use Rajucs\ConsentLedger\Facades\Consent;

Consent::allows('analytics');               // bool
Consent::record(['analytics' => true]);     // what you leave out is off
Consent::withdraw();
```

```js
document.addEventListener('consent:updated', (event) => {
    event.detail.analytics; // true or false, after the visitor saves
});
```

Events, each with a `$record`: `ConsentGiven` (first choice, including "reject all"),
`ConsentChanged` and `ConsentWithdrawn`, in `Rajucs\ConsentLedger\Events`.

The routes are `POST /consent` and `DELETE /consent`, with CSRF protection and a shared limit of
10 requests a minute per IP address.

## How the hash chain works

![Each row stores the hash of the row before it. When row 2 is edited, its contents no longer match its hash and the check stops there](art/chain.svg)

Each row in `consent_records` stores:

- `previous_hash`: the `hash` of the row before it (64 zeros for the first row)
- `hash`: SHA-256 of the visitor id, action, categories, policy version, IP hash, time and `previous_hash`

Changing a row changes what its hash should be. Removing a row leaves the next one pointing at
nothing. A one-row table, `consent_chain_head`, holds the newest hash: writers lock it, so
simultaneous requests queue instead of forking the chain.

```console
$ php artisan consent:verify
Chain intact. Rows checked: 3
Last hash: ab77ca3798178149eb6b6067838d8e46e4ffafe18812fa1c5568abc298458edf
```

Run it on a schedule, and **keep the last hash somewhere outside the database**.

```php
Schedule::command('consent:verify')->daily();
```

### If the chain is broken

```console
$ php artisan consent:verify
Broken at row 2: its contents were changed after it was written.
Rows before it that passed: 1
```

The command exits with a failure code, so your scheduler or monitoring can alert you. It stops at the
first broken link, and new choices are still recorded meanwhile.

Do not repair rows by hand: that hides what happened. Keep a copy of the table, find out who or what
wrote to the database, and compare with a backup. The package has no command that rebuilds the chain.

## Reading the records

```php
use Rajucs\ConsentLedger\Models\ConsentRecord;

ConsentRecord::latest('id')->take(20)->get();

// one visitor's history; the id is in their `consent` cookie
ConsentRecord::where('visitor_id', $visitorId)->orderBy('id')->get();
```

There is no admin screen.

## What is stored

A random visitor id, the action, the categories, the policy version and the time. No name, no user
account, no user agent. The raw IP address is never stored. If you set `store_ip_hash` to `true`, an
HMAC-SHA256 of it, keyed with `APP_KEY`, is stored instead. A keyed hash of an IP address may still
count as personal data.

The browser gets one cookie, `consent`, holding the visitor id, policy version and categories.
JavaScript reads it, so it is not encrypted.

## Troubleshooting

| What you see | What to check |
|---|---|
| No banner | You may have chosen already: try a private window. Check that `<x-consent::scripts />` is in `<head>` and that `/consent/script` loads. With cached routes, run `php artisan route:clear` |
| "Choose" does nothing | `<x-consent::preferences />` is missing from the page |
| A marked script never runs | It needs both `type="text/plain"` and `data-consent`, and the name must be a key in `config/consent.php` |
| A script runs before consent | It is not marked, or something else adds it, such as a tag manager that is not itself marked |
| "We could not save your choice" | See the status of `POST /consent` in the browser's network tab. 429 is the rate limit; for 500, read the Laravel log and check that you ran `php artisan migrate` |
| Old text or markup after an upgrade | You published the views or translations. Compare your copies with the new ones |

## Limits

- **The chain is not signed.** Someone who can write to the database can rebuild all of it, or remove
  the newest rows and rewind the head. Only a hash you saved elsewhere shows that.
- **Only marked scripts are blocked.** Nothing is scanned or detected, and iframes, images and
  cookies set by your server are not handled.
- **Withdrawing reloads the page.** It cannot undo what already ran or delete third-party cookies.
- **The cookie can be edited** by the visitor. It decides what runs in their browser, so do not use
  `Consent::allows()` to protect anything.
- **Cached pages:** the components are the same for every visitor, but your own
  `Consent::allows()` checks in Blade are not.
- **Rows are never deleted.** There is no pruning or erasure tool.
- **All writes queue** on one row. Fine for ordinary traffic; not load-tested.
- **Behind a proxy or load balancer,** set up Laravel's trusted proxies, or all visitors share one
  rate limit.
- **Not tested** with Safari, Firefox or a real screen reader.

## How it was built

The code was written by an AI coding agent (Claude Code) working for Arman Hossain, in steps: a
written plan, then the data layer, the hash chain, HTTP, the front end and CI, with a review after
each step. Testing changed the design: under parallel writes on PostgreSQL the first version lost
43 of 200 records, which is why the chain head is locked.

## Development

```bash
composer install
composer test
composer lint
composer analyse
```

## Licence

[MIT](LICENSE)

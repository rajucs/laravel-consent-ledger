# Demo

A small app that shows the package working, using the copy in the folder above.

```bash
cd demo
composer setup
php artisan serve
```

Open the address it prints, then:

1. Make a choice in the banner. The blocked script lines change and a row appears.
2. Change your choice from "Cookie settings". Each new row points at the one before it.
3. Press "Edit the newest row behind its back". The check reports that row.
4. Press "Start again" to empty the ledger.

It uses SQLite and runs on your machine only. The buttons in steps 3 and 4 damage
the ledger on purpose, so do not copy them into a real app.

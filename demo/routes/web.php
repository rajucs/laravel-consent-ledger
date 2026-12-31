<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Rajucs\ConsentLedger\Ledger\HashChain;
use Rajucs\ConsentLedger\Models\ConsentRecord;

Route::get('/', fn (HashChain $chain) => view('home', [
    'records' => ConsentRecord::latest('id')->take(10)->get(),
    'result' => $chain->verify(),
]));

// The two routes below damage and erase the ledger on purpose, to show what
// consent:verify catches. Never put anything like them in a real app.
Route::post('/demo/tamper', function () {
    abort_unless(app()->isLocal(), 404);

    if ($row = DB::table('consent_records')->orderByDesc('id')->first()) {
        // Skip the model, which refuses updates, as someone in the database would.
        DB::table('consent_records')->where('id', $row->id)->update([
            'policy_version' => $row->policy_version + 1,
        ]);
    }

    return redirect('/');
});

Route::post('/demo/reset', function () {
    abort_unless(app()->isLocal(), 404);

    DB::table('consent_records')->delete();
    DB::table('consent_chain_head')->update(['hash' => str_repeat('0', 64)]);

    return redirect('/')->withoutCookie(config('consent.cookie.name'));
});

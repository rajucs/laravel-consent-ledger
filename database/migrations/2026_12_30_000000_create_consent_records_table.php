<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id')->index();
            $table->string('action', 16);
            $table->json('categories');
            $table->unsignedInteger('policy_version');
            $table->char('ip_hash', 64)->nullable();

            // Unique, so two rows can never follow the same row.
            $table->char('previous_hash', 64)->unique();
            $table->char('hash', 64)->unique();

            $table->dateTime('created_at');
        });

        // One row holding the newest hash. Writers lock it, so they queue
        // instead of colliding.
        Schema::create('consent_chain_head', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->char('hash', 64);
        });

        DB::table('consent_chain_head')->insert(['id' => 1, 'hash' => str_repeat('0', 64)]);
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_chain_head');
        Schema::dropIfExists('consent_records');
    }
};

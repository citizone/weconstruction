<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Account-scoped saved properties (wishlist) for the mobile API.
 *
 * The web theme's wishlist is cookie-based (device-local, anonymous). The mobile app carries no
 * such cookie and expects a wishlist that follows the logged-in account across devices, so this
 * gives it a persistent, per-account store. Guarded with hasTable so plugin re/deactivation is safe.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('re_account_saved_properties')) {
            // The 2.56.10 build of this migration created the table and then died on the foreign
            // key (see below), which aborted the statements queued behind it — so on those installs
            // the table exists but its unique index does not. Finish the job instead of skipping.
            if (! Schema::hasIndex('re_account_saved_properties', ['account_id', 'property_id'])) {
                Schema::table('re_account_saved_properties', function (Blueprint $table): void {
                    $table->unique(['account_id', 'property_id']);
                });
            }

            return;
        }

        Schema::create('re_account_saved_properties', function (Blueprint $table): void {
            $table->id();
            // No FK constraints on purpose. Databases created by pre-2023 releases still have
            // int unsigned primary keys on re_accounts / re_properties (they were minted with
            // increments()), so a bigint FK is rejected by MySQL with error 3780. No other table
            // in this plugin constrains those keys either — orphan rows are cleaned up by the
            // deleting() hooks on the Account and Property models instead.
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('property_id');
            $table->timestamps();

            // 16 bytes (two bigints) — well under the 1000-byte utf8mb4 index limit. Also serves
            // as the account_id lookup index now that the FK no longer provides one.
            $table->unique(['account_id', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('re_account_saved_properties');
    }
};

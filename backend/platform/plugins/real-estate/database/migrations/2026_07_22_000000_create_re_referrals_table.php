<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Referral programme for real-estate accounts.
 *
 * The reward is deliberately paid in the EXISTING integer "listing credits" (re_accounts.credits)
 * and recorded on the EXISTING `transactions` ledger — no new wallet or ledger table is added.
 * re_referrals only tracks who invited whom and whether the invite has paid out yet.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('re_accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('re_accounts', 'referral_code')) {
                // The code this account shares. Minted lazily on first use, so existing
                // accounts get one the moment they open the referral screen.
                $table->string('referral_code', 20)->nullable()->unique();
            }

            if (! Schema::hasColumn('re_accounts', 'referred_by')) {
                // Who invited them. Set once, at registration, and never changed — a referral
                // that could be re-attributed later is a fraud vector.
                //
                // No FK constraint: databases created by pre-2023 releases still have an
                // int unsigned primary key on re_accounts, which MySQL refuses to reference from
                // a bigint column (error 3780). The referrer relation is resolved in the model.
                $table->unsignedBigInteger('referred_by')->nullable()->index();
            }
        });

        if (! Schema::hasTable('re_referrals')) {
            Schema::create('re_referrals', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('referrer_id');
                // One row per referred account, enforced by the DB: a person can only ever be
                // referred once, so the reward cannot be farmed by re-registering.
                $table->unsignedBigInteger('referred_id')->unique();
                $table->string('status', 20)->default('pending');
                // Snapshotted at attach time so changing the reward in admin later cannot alter
                // what an outstanding invite was promised.
                $table->integer('referrer_amount')->default(0);
                $table->integer('referred_amount')->default(0);
                // The payment (first package purchase) whose completion triggered the payout.
                $table->unsignedBigInteger('payment_id')->nullable();
                $table->timestamp('credited_at')->nullable();
                $table->timestamps();

                $table->index(['referrer_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('re_referrals');

        // Installs that ran the 2.56.10 build still carry the FK that up() no longer creates, and
        // MySQL keeps that named constraint on the column, so it has to go before the column does.
        // The check belongs out here rather than in a try/catch inside the closure below: Blueprint
        // statements run after the closure returns, so a catch in there never sees the failure.
        if ($this->hasForeignKey('re_accounts', 're_accounts_referred_by_foreign')) {
            Schema::table('re_accounts', function (Blueprint $table): void {
                $table->dropForeign('re_accounts_referred_by_foreign');
            });
        }

        Schema::table('re_accounts', function (Blueprint $table): void {
            if (Schema::hasColumn('re_accounts', 'referred_by')) {
                $table->dropColumn('referred_by');
            }

            if (Schema::hasColumn('re_accounts', 'referral_code')) {
                $table->dropColumn('referral_code');
            }
        });
    }

    protected function hasForeignKey(string $table, string $constraint): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraint)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }
};

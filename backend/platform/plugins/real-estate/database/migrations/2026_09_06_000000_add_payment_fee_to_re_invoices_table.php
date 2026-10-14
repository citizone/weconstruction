<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('re_invoices') || Schema::hasColumn('re_invoices', 'payment_fee')) {
            return;
        }

        Schema::table('re_invoices', function (Blueprint $table): void {
            $table->decimal('payment_fee', 15)->default(0)->unsigned()->after('discount_amount');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('re_invoices') || ! Schema::hasColumn('re_invoices', 'payment_fee')) {
            return;
        }

        Schema::table('re_invoices', function (Blueprint $table): void {
            $table->dropColumn('payment_fee');
        });
    }
};

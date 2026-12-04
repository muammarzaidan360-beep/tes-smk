<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('subtotal', 12, 2)->default(0)->after('user_id');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('discount_amount');
            $table->string('payment_method', 20)->default('cash')->after('total');
            $table->decimal('paid_amount', 12, 2)->default(0)->after('payment_method');
            $table->decimal('change_amount', 12, 2)->default(0)->after('paid_amount');
        });

        // Backfill subtotal for existing transactions so totals remain consistent.
        \DB::table('transactions')->where('subtotal', 0)->update([
            'subtotal' => \DB::raw('total'),
            'paid_amount' => \DB::raw('total'),
        ]);
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal',
                'discount_amount',
                'tax_amount',
                'payment_method',
                'paid_amount',
                'change_amount',
            ]);
        });
    }
};
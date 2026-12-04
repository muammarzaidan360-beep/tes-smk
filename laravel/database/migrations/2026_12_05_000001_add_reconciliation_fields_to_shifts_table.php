<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->decimal('expected_cash', 15, 2)->nullable()->after('closing_cash');
            $table->decimal('cash_difference', 15, 2)->nullable()->after('expected_cash');
            $table->decimal('total_sales', 15, 2)->default(0)->after('cash_difference');
            $table->decimal('cash_sales', 15, 2)->default(0)->after('total_sales');
            $table->decimal('noncash_sales', 15, 2)->default(0)->after('cash_sales');
            $table->unsignedInteger('transaction_count')->default(0)->after('noncash_sales');
            $table->text('closing_note')->nullable()->after('transaction_count');
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropColumn([
                'expected_cash',
                'cash_difference',
                'total_sales',
                'cash_sales',
                'noncash_sales',
                'transaction_count',
                'closing_note',
            ]);
        });
    }
};

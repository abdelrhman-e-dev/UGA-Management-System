<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->boolean('advances_auto')->default(false)->after('advances');
            $table->decimal('advance_carry_in', 10, 2)->default(0)->after('advances_auto');
            $table->decimal('advance_carry_out', 10, 2)->default(0)->after('advance_carry_in');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn(['advances_auto', 'advance_carry_in', 'advance_carry_out']);
        });
    }
};

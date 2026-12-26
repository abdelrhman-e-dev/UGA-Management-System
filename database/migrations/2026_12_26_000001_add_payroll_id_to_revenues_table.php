<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            $table->foreignId('payroll_id')
                ->nullable()
                ->after('player_id')
                ->constrained('payrolls')
                ->nullOnDelete();

            $table->unique('payroll_id');
        });
    }

    public function down(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            $table->dropUnique(['payroll_id']);
            $table->dropConstrainedForeignId('payroll_id');
        });
    }
};

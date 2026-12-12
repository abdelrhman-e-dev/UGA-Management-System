<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_year')->nullable()->after('expense_date');
            $table->unsignedTinyInteger('target_month')->nullable()->after('target_year');
            $table->index(['target_year', 'target_month']);
        });

        DB::table('expenses')
            ->select(['id', 'expense_date'])
            ->where(function ($query): void {
                $query->whereNull('target_year')
                    ->orWhereNull('target_month');
            })
            ->orderBy('id')
            ->chunkById(500, function ($expenses): void {
                foreach ($expenses as $expense) {
                    $date = Carbon::parse($expense->expense_date);

                    DB::table('expenses')
                        ->where('id', $expense->id)
                        ->update([
                            'target_year' => $date->year,
                            'target_month' => $date->month,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['target_year', 'target_month']);
            $table->dropColumn(['target_year', 'target_month']);
        });
    }
};

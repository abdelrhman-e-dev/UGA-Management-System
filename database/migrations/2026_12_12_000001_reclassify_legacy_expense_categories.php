<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const UTILITIES_DESCRIPTIONS = [
        'Legacy inventory import: electricity',
        'Legacy inventory import: opening balance electricity',
        'Legacy inventory import: rent and water',
        'Legacy inventory import: opening balance rent and water',
    ];

    private const PRIVATE_DESCRIPTIONS = [
        'Legacy inventory import: private captains',
        'Legacy inventory import: opening balance private captains',
    ];

    public function up(): void
    {
        DB::table('expenses')
            ->whereIn('description', self::UTILITIES_DESCRIPTIONS)
            ->where('category', 'academy_ops')
            ->update([
                'category' => 'utilities',
                'updated_at' => now(),
            ]);

        DB::table('expenses')
            ->whereIn('description', self::PRIVATE_DESCRIPTIONS)
            ->where('category', 'academy_ops')
            ->update([
                'category' => 'private',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('expenses')
            ->whereIn('description', self::UTILITIES_DESCRIPTIONS)
            ->where('category', 'utilities')
            ->update([
                'category' => 'academy_ops',
                'updated_at' => now(),
            ]);

        DB::table('expenses')
            ->whereIn('description', self::PRIVATE_DESCRIPTIONS)
            ->where('category', 'private')
            ->update([
                'category' => 'academy_ops',
                'updated_at' => now(),
            ]);
    }
};

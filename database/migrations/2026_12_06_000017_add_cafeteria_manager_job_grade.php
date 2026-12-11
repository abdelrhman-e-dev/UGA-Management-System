<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('job_grades')->where('title', 'مدير كافيتريا')->exists()) {
            return;
        }

        DB::table('job_grades')->insert([
            'title' => 'مدير كافيتريا',
            'default_base_salary' => 2000.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('job_grades')->where('title', 'مدير كافيتريا')->delete();
    }
};

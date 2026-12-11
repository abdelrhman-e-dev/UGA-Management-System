<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('job_grades', 'coach_role')) {
            Schema::table('job_grades', function (Blueprint $table) {
                $table->string('coach_role', 20)->nullable()->after('title');
            });
        }

        if (Schema::hasColumn('staff', 'coach_role')) {
            DB::table('job_grades')
                ->select(['id'])
                ->orderBy('id')
                ->each(function (object $grade): void {
                    $roles = DB::table('staff')
                        ->where('job_grade_id', $grade->id)
                        ->whereNotNull('coach_role')
                        ->pluck('coach_role')
                        ->unique();

                    if ($roles->count() === 1) {
                        DB::table('job_grades')
                            ->where('id', $grade->id)
                            ->update(['coach_role' => $roles->first()]);
                    }
                });
        }

        DB::table('job_grades')
            ->select(['id', 'title', 'coach_role'])
            ->orderBy('id')
            ->each(function (object $grade): void {
                if ($grade->coach_role !== null) {
                    return;
                }

                
                $role = match (true) {
                    str_contains($grade->title, 'مساعد') => 'assistant',
                    str_contains($grade->title, 'مدرب') => 'trainer',
                    default => null,
                };

                if ($role !== null) {
                    DB::table('job_grades')
                        ->where('id', $grade->id)
                        ->update(['coach_role' => $role]);
                }
            });

        if (Schema::hasColumn('staff', 'coach_role')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->dropColumn('coach_role');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('staff', 'coach_role')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->string('coach_role', 20)->nullable()->after('phone_2');
            });

            DB::table('staff')
                ->select(['id', 'job_grade_id'])
                ->orderBy('id')
                ->each(function (object $staff): void {
                    $role = $staff->job_grade_id
                        ? DB::table('job_grades')->where('id', $staff->job_grade_id)->value('coach_role')
                        : null;

                    if ($role !== null) {
                        DB::table('staff')
                            ->where('id', $staff->id)
                            ->update(['coach_role' => $role]);
                    }
                });
        }

        Schema::table('job_grades', function (Blueprint $table) {
            $table->dropColumn('coach_role');
        });
    }
};

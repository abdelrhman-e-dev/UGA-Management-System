<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('name');
            $table->string('phone_2', 30)->nullable()->after('phone');
        });

        Schema::create('staff_team', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'team_id']);
        });

        Schema::create('staff_training_group', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('training_group_id')->constrained('training_groups')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'training_group_id']);
        });

        if (Schema::hasColumn('training_groups', 'coach_id')) {
            $now = now();

            DB::table('training_groups')
                ->whereNotNull('coach_id')
                ->get(['id', 'coach_id'])
                ->each(function (object $group) use ($now): void {
                    DB::table('staff_training_group')->insertOrIgnore([
                        'staff_id' => $group->coach_id,
                        'training_group_id' => $group->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_training_group');
        Schema::dropIfExists('staff_team');

        $columns = ['phone', 'phone_2'];

        if (Schema::hasColumn('staff', 'coach_role')) {
            $columns[] = 'coach_role';
        }

        Schema::table('staff', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};

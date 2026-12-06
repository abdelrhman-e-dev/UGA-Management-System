<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff');
            $table->unsignedInteger('sessions_count')->default(0);
            $table->decimal('base_salary', 10, 2)->default(0);
            $table->decimal('bonus', 10, 2)->default(0);
            $table->decimal('other_additions', 10, 2)->default(0);
            $table->decimal('advances', 10, 2)->default(0);
            $table->decimal('cafeteria_deduction', 10, 2)->default(0);
            $table->unsignedTinyInteger('month_days')->default(30);
            $table->unsignedTinyInteger('attended_days')->default(0);
            $table->unsignedTinyInteger('absence_days')->default(0);
            $table->decimal('absence_deduction', 10, 2)->default(0);
            $table->decimal('other_deductions', 10, 2)->default(0);
            $table->decimal('carried_from_previous', 10, 2)->default(0);
            $table->decimal('carried_to_next', 10, 2)->default(0);
            $table->decimal('net_salary', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['payroll_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
    }
};

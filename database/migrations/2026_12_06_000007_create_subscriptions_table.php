<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained('players');
            $table->foreignId('training_group_id')->constrained('training_groups');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('required_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('arrears_amount', 10, 2)->default(0);
            $table->date('payment_date')->nullable();
            $table->timestamps();

            $table->unique(['player_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};

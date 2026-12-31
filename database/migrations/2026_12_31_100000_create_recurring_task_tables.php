<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_task_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('task_key', 40);
            $table->boolean('enabled')->default(false);
            $table->string('period', 20)->default('monthly');
            $table->unsignedSmallInteger('due_days')->nullable();
            $table->timestamps();
            $table->unique(['group_id', 'task_key']);
        });

        Schema::create('recurring_task_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('task_key', 40);
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['group_id', 'task_key', 'vehicle_id', 'period_start'], 'recurring_task_checks_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_task_checks');
        Schema::dropIfExists('recurring_task_settings');
    }
};

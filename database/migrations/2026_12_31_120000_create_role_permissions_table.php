<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->string('area', 30);
            $table->string('level', 10);
            $table->timestamps();
            $table->unique(['group_id', 'role', 'area']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};

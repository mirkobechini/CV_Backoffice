<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_tombstones', function (Blueprint $t) {
            $t->id();
            $t->string('resource', 40);
            $t->unsignedBigInteger('record_id');
            $t->unsignedBigInteger('group_id')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['group_id', 'id']);
            $t->index(['resource', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_tombstones');
    }
};

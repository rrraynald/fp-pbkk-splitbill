<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('group_members')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('percentage_bp')->nullable();
            $table->timestamps();

            $table->unique(['expense_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_splits');
    }
};

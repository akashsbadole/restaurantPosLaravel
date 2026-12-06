<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('opened_at');
            $table->dateTime('closed_at')->nullable();
            $table->unsignedInteger('opening_float_paise')->default(0);
            $table->unsignedInteger('closing_counted_paise')->nullable();
            $table->unsignedInteger('expected_cash_paise')->nullable();
            $table->integer('difference_paise')->nullable();
            $table->string('status', 16)->default('open'); // open | closed
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['restaurant_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};

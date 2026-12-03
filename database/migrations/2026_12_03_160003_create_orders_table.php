<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 24)->nullable()->unique();
            $table->string('type', 16); // dine_in | takeaway | delivery
            $table->string('status', 16)->default('pending'); // pending | preparing | ready | served | completed | cancelled
            $table->string('table_number', 32)->nullable();
            $table->string('customer_name', 120)->nullable();
            $table->string('notes', 500)->nullable();
            $table->unsignedInteger('subtotal_paise')->default(0);
            $table->unsignedInteger('discount_paise')->default(0);
            $table->unsignedInteger('tax_paise')->default(0);
            $table->unsignedInteger('total_paise')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['restaurant_id', 'status']);
            $table->index(['restaurant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

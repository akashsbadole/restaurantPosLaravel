<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('dining_table_id')->nullable()->after('branch_id')->constrained('dining_tables')->nullOnDelete();
            $table->foreignId('waiter_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->string('payment_method', 20)->nullable()->after('total_paise');
            $table->string('payment_status', 20)->default('unpaid')->after('payment_method');
            $table->unsignedInteger('paid_paise')->default(0)->after('payment_status');
            $table->unsignedInteger('due_paise')->default(0)->after('paid_paise');
            $table->timestamp('settled_at')->nullable()->after('due_paise');
            $table->string('cancelled_reason', 255)->nullable()->after('settled_at');
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_reason');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();

            $table->index(['restaurant_id', 'payment_status']);
            $table->index(['restaurant_id', 'dining_table_id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id', 'payment_status']);
            $table->dropIndex(['restaurant_id', 'dining_table_id']);
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_reason', 'cancelled_at']);
            $table->dropColumn(['settled_at', 'due_paise', 'paid_paise', 'payment_status', 'payment_method']);
            $table->dropConstrainedForeignId('waiter_id');
            $table->dropConstrainedForeignId('dining_table_id');
        });
    }
};

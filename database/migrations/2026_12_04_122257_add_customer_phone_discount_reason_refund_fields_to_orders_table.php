<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('customer_phone', 30)->nullable()->after('customer_name');
            $table->string('discount_reason', 255)->nullable()->after('discount_paise');
            $table->unsignedInteger('refund_paise')->default(0)->after('due_paise');
            $table->string('refund_reason', 255)->nullable()->after('refund_paise');
            $table->timestamp('refunded_at')->nullable()->after('refund_reason');
            $table->index(['restaurant_id', 'customer_phone']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id', 'customer_phone']);
            $table->dropColumn(['customer_phone', 'discount_reason', 'refund_paise', 'refund_reason', 'refunded_at']);
        });
    }
};

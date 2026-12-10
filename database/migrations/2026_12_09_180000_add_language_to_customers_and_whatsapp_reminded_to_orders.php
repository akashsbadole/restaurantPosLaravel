<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('language', 5)->default('en')->after('phone');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('whatsapp_reminded_at')->nullable()->after('settled_at');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('language');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('whatsapp_reminded_at');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('table_number')->constrained()->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->after('created_by')->constrained()->nullOnDelete();
            $table->string('client_uuid', 36)->nullable()->after('shift_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('guest_label', 60)->nullable()->after('notes');
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->string('area', 60)->nullable()->after('name');
            $table->unsignedTinyInteger('seats')->nullable()->after('area');
            $table->string('shape', 16)->nullable()->after('seats');
            $table->unsignedInteger('floor_x')->nullable()->after('shape');
            $table->unsignedInteger('floor_y')->nullable()->after('floor_x');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique('client_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('shift_id');
            $table->dropColumn('client_uuid');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('guest_label');
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropColumn(['area', 'seats', 'shape', 'floor_x', 'floor_y']);
        });
    }
};

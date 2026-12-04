<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('tax_regime', ['gst_intra', 'gst_inter', 'vat', 'none'])->nullable()->after('tax_paise');
            $table->integer('cgst_paise')->nullable()->after('tax_regime');
            $table->integer('sgst_paise')->nullable()->after('cgst_paise');
            $table->integer('igst_paise')->nullable()->after('sgst_paise');
            $table->integer('vat_paise')->nullable()->after('igst_paise');
            $table->string('invoice_no')->nullable()->after('vat_paise');
            $table->string('place_of_supply')->nullable()->after('invoice_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            //
        });
    }
};

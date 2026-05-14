<?php
/*
 * File name: 2026_02_25_100003_add_business_fields_to_e_providers_table.php
 * Last modified: 2026.02.25 at 10:00:03
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBusinessFieldsToEProvidersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('e_providers', function (Blueprint $table) {
            // Business type: individual or business
            $table->enum('business_type', ['individual', 'business'])->nullable()->after('accepted');
            
            // Individual fields
            $table->string('ird_number', 50)->nullable()->after('business_type');
            $table->string('bank_account', 100)->nullable()->after('ird_number');
            
            // Business fields
            $table->string('trading_name', 255)->nullable()->after('bank_account');
            $table->string('gst_number', 50)->nullable()->after('trading_name');
            $table->string('business_bank_account', 100)->nullable()->after('gst_number');
            
            // Verification status (pending, accepted, rejected)
            $table->string('verification_status', 20)->default('pending')->after('business_bank_account');
            $table->text('rejection_reason')->nullable()->after('verification_status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('e_providers', function (Blueprint $table) {
            $table->dropColumn([
                'business_type',
                'ird_number',
                'bank_account',
                'trading_name',
                'gst_number',
                'business_bank_account',
                'verification_status',
                'rejection_reason'
            ]);
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add registration fields to users table for multi-step registration flow
 * 
 * Task: 1.4 - Create migration for User table changes
 * Adds fields needed for the new customer registration flow
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add first_name and last_name if they don't exist
            if (!Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name', 50)->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name', 50)->nullable()->after('first_name');
            }
            
            // Add country_code if it doesn't exist
            if (!Schema::hasColumn('users', 'country_code')) {
                $table->string('country_code', 5)->nullable()->after('phone_number');
            }
            
            // Add postal_code if it doesn't exist
            if (!Schema::hasColumn('users', 'postal_code')) {
                $table->string('postal_code', 10)->nullable()->after('country_code');
            }
            
            // Add registration_status if it doesn't exist
            if (!Schema::hasColumn('users', 'registration_status')) {
                $table->enum('registration_status', ['email_pending', 'email_verified', 'phone_pending', 'active'])
                    ->default('active')
                    ->after('postal_code')
                    ->comment('Registration flow status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = ['first_name', 'last_name', 'country_code', 'postal_code', 'registration_status'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

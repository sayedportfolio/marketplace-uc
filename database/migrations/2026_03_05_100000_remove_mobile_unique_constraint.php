<?php
/*
 * File name: 2026_03_05_100000_remove_mobile_unique_constraint.php
 * Created: 2026.03.05
 * Author: HandyKea Development Team
 * 
 * Task: EXT-4 - Email Unique, Mobile Optional
 * Purpose: Remove unique constraint from phone_number to allow duplicate mobile numbers
 * Requirement: Email must remain unique, but mobile can be duplicate or null
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveMobileUniqueConstraint extends Migration
{
    /**
     * Run the migrations.
     * 
     * Removes the unique constraint from phone_number column.
     * Email remains unique as per business requirement.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop the unique constraint on phone_number
            $table->dropUnique(['phone_number']);
        });
    }

    /**
     * Reverse the migrations.
     * 
     * Restores the unique constraint on phone_number.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            // Restore the unique constraint on phone_number
            // Note: This will fail if duplicate phone numbers exist in the database
            $table->unique('phone_number');
        });
    }
}

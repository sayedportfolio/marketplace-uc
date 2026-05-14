<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add re-verification fields to e_providers table
 * 
 * Task: EXT-6 - Re-verification Flow
 * Allows admins to request document re-verification from approved providers
 */
class AddReverificationToEProviders extends Migration
{
    public function up()
    {
        // Update enum to include 're_verification_required'
        DB::statement("ALTER TABLE e_providers MODIFY COLUMN accepted ENUM('pending', 'accepted', 'rejected', 'suspended', 're_verification_required') NOT NULL DEFAULT 'pending'");

        Schema::table('e_providers', function (Blueprint $table) {
            // Re-verification tracking fields
            $table->text('reverification_reason')->nullable()->after('resubmission_deadline');
            $table->timestamp('reverification_requested_at')->nullable()->after('reverification_reason');
            $table->unsignedBigInteger('reverification_requested_by')->nullable()->after('reverification_requested_at');
            
            $table->foreign('reverification_requested_by')->references('id')->on('users')->onDelete('set null');
            $table->index('reverification_requested_at');
        });
    }

    public function down()
    {
        Schema::table('e_providers', function (Blueprint $table) {
            $table->dropForeign(['reverification_requested_by']);
            $table->dropIndex(['reverification_requested_at']);
            $table->dropColumn([
                'reverification_reason',
                'reverification_requested_at',
                'reverification_requested_by',
            ]);
        });

        // Revert enum
        DB::statement("ALTER TABLE e_providers MODIFY COLUMN accepted ENUM('pending', 'accepted', 'rejected', 'suspended') NOT NULL DEFAULT 'pending'");
    }
}

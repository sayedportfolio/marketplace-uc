<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add resubmission tracking fields to e_providers table
 * 
 * Task: EXT-3 - Re-onboarding After Rejection
 * Allows rejected vendors to resubmit their applications
 */
class AddResubmissionFieldsToEProviders extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('e_providers', function (Blueprint $table) {
            // Track number of resubmission attempts (max 3)
            $table->integer('resubmission_count')->default(0)->after('rejection_reason');
            
            // Track last resubmission timestamp
            $table->timestamp('last_resubmitted_at')->nullable()->after('resubmission_count');
            
            // Flag to allow/disallow resubmission
            $table->boolean('can_resubmit')->default(false)->after('last_resubmitted_at');
            
            // Optional deadline for resubmission
            $table->timestamp('resubmission_deadline')->nullable()->after('can_resubmit');
            
            // Index for filtering providers who can resubmit
            $table->index('can_resubmit', 'idx_e_providers_can_resubmit');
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
            $table->dropIndex('idx_e_providers_can_resubmit');
            $table->dropColumn([
                'resubmission_count',
                'last_resubmitted_at',
                'can_resubmit',
                'resubmission_deadline',
            ]);
        });
    }
}

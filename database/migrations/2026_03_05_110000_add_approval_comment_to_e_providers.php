<?php
/*
 * File name: 2026_03_05_110000_add_approval_comment_to_e_providers.php
 * Created: 2026.03.05
 * Author: HandyKea Development Team
 * 
 * Task: EXT-2 - Approval/Rejection Comments Enhancement
 * Purpose: Add approval comment and approved_by fields to track admin comments
 * Requirement: Store optional approval comments and admin who approved
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddApprovalCommentToEProviders extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds approval_comment and approved_by_user_id fields to e_providers table.
     * - approval_comment: Optional text comment when approving a provider
     * - approved_by_user_id: Foreign key to users table (admin who approved)
     *
     * @return void
     */
    public function up()
    {
        Schema::table('e_providers', function (Blueprint $table) {
            // Add approval comment field (optional, max 500 chars)
            $table->text('approval_comment')->nullable()->after('rejection_reason');
            
            // Add approved_by_user_id foreign key
            $table->unsignedBigInteger('approved_by_user_id')->nullable()->after('approval_comment');
            
            // Add foreign key constraint
            $table->foreign('approved_by_user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null'); // Set to null if admin is deleted
            
            // Add index for faster queries
            $table->index('approved_by_user_id', 'idx_e_providers_approved_by');
        });
    }

    /**
     * Reverse the migrations.
     * 
     * Removes approval_comment and approved_by_user_id fields.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('e_providers', function (Blueprint $table) {
            // Drop foreign key first
            $table->dropForeign(['approved_by_user_id']);
            
            // Drop index
            $table->dropIndex('idx_e_providers_approved_by');
            
            // Drop columns
            $table->dropColumn(['approval_comment', 'approved_by_user_id']);
        });
    }
}

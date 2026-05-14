<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create provider_rejections table for tracking rejection history
 * 
 * Task: EXT-1 - Rejection History Tracking
 * Maintains complete audit trail of all vendor rejections
 */
class CreateProviderRejectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('provider_rejections', function (Blueprint $table) {
            $table->id();
            
            // Provider reference - match e_providers.id type (int unsigned)
            $table->unsignedInteger('provider_id');
            
            // Admin who rejected - users.id is bigint unsigned, nullable for soft delete
            $table->unsignedBigInteger('rejected_by_user_id')->nullable();
            
            // Rejection details
            $table->text('rejection_reason');
            $table->timestamp('rejected_at');
            
            // Resubmission tracking
            $table->timestamp('resubmitted_at')->nullable();
            
            // Status: pending (awaiting resubmission), resubmitted (vendor resubmitted), resolved (approved after resubmission)
            $table->enum('status', ['pending', 'resubmitted', 'resolved'])->default('pending');
            
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('provider_id')->references('id')->on('e_providers')->onDelete('cascade');
            $table->foreign('rejected_by_user_id')->references('id')->on('users')->onDelete('set null');
            
            // Indexes for efficient queries
            $table->index('provider_id', 'idx_provider_rejections_provider');
            $table->index('status', 'idx_provider_rejections_status');
            $table->index('rejected_at', 'idx_provider_rejections_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('provider_rejections');
    }
}

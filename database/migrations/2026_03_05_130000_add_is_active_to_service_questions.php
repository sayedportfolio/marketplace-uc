<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add is_active field to service_questions table
 * 
 * Task: EXT-10 - Activate/Deactivate Questions
 * Allows admins to activate/deactivate questions without deleting them
 */
class AddIsActiveToServiceQuestions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            // is_active flag - controls whether question appears in booking wizard
            $table->boolean('is_active')->default(true)->after('order');
            
            // Index for efficient filtering of active questions
            $table->index('is_active', 'idx_service_questions_active');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            $table->dropIndex('idx_service_questions_active');
            $table->dropColumn('is_active');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add description and placeholder fields to service_questions table
 * 
 * Task: EXT-7 - Question Description Field
 * Allows admins to add descriptive text and placeholder hints for service questions
 */
class AddDescriptionToServiceQuestions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            // Description provides additional context/help text for the question
            $table->text('description')->nullable()->after('question');
            
            // Placeholder text shown in input fields as a hint
            $table->string('placeholder_text', 100)->nullable()->after('description');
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
            $table->dropColumn(['description', 'placeholder_text']);
        });
    }
}

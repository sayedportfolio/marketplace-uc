<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add dependency fields to service_questions table
 * 
 * Task: EXT-9 - Question Dependency Logic
 * Allows questions to depend on answers from previous questions
 */
class AddDependencyToServiceQuestions extends Migration
{
    public function up()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            // Dependency configuration fields
            $table->unsignedBigInteger('depends_on_question_id')->nullable()->after('is_active');
            $table->json('depends_on_answer')->nullable()->after('depends_on_question_id');
            $table->enum('dependency_logic', ['equals', 'not_equals', 'contains', 'not_contains'])->default('equals')->after('depends_on_answer');
            
            // Index for performance (no foreign key constraint to avoid circular reference issues)
            $table->index('depends_on_question_id');
        });
    }

    public function down()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            $table->dropIndex(['depends_on_question_id']);
            $table->dropColumn([
                'depends_on_question_id',
                'depends_on_answer',
                'dependency_logic',
            ]);
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add validation_rules column to service_questions table
 * Implements Requirement 4.8: Validate JSON structure for validation_rules
 */
class AddValidationRulesToServiceQuestionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            $table->text('validation_rules')->nullable()->after('options');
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
            $table->dropColumn('validation_rules');
        });
    }
}

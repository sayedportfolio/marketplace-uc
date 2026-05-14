<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add price_modifier_unit to service_questions table
 * 
 * Task: EXT-8 - Price Impact Unit (Hourly/Per Minute)
 * Allows specifying whether price modifiers are fixed, hourly, or per-minute
 */
class AddPriceModifierUnitToServiceQuestions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            // Unit for price modifier: fixed (one-time), hourly, or per_minute
            $table->enum('price_modifier_unit', ['fixed', 'hourly', 'per_minute'])
                ->default('fixed')
                ->after('price_modifier_value');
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
            $table->dropColumn('price_modifier_unit');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPricingImpactToServiceQuestionsTable extends Migration
{
    /**
     * Run the migrations.
     * Adds pricing impact fields to service_questions table
     * BRD Section 6.4.9, 8.2.7.1
     *
     * @return void
     */
    public function up()
    {
        Schema::table('service_questions', function (Blueprint $table) {
            // Pricing impact flag - indicates if question affects price calculation
            $table->boolean('pricing_impact')->default(false)->after('order');
            
            // Price modifier type - percentage, fixed, or multiplier
            $table->string('price_modifier_type', 20)->nullable()->after('pricing_impact');
            
            // Price modifier value - numeric value for calculation
            $table->decimal('price_modifier_value', 10, 2)->nullable()->after('price_modifier_type');
            
            // Add index for filtering pricing-enabled questions
            $table->index('pricing_impact', 'idx_service_questions_pricing_impact');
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
            $table->dropIndex('idx_service_questions_pricing_impact');
            $table->dropColumn(['pricing_impact', 'price_modifier_type', 'price_modifier_value']);
        });
    }
}

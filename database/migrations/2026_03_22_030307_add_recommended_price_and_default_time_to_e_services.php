<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('e_services', function (Blueprint $table) {
            // Add recommended_price field
            $table->double('recommended_price', 10, 2)->default(0)->after('name');

            // Add default_time field
            $table->integer('default_time')->default(60)->after('recommended_price');

            // Drop discounted_price column if it exists
            if (Schema::hasColumn('e_services', 'discounted_price')) {
                $table->dropColumn('discounted_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('e_services', function (Blueprint $table) {
            // Drop default_time field
            $table->dropColumn('default_time');

            // Rename recommended_price back to price
            $table->renameColumn('recommended_price', 'price');

            // Add discounted_price column back
            $table->double('discounted_price', 10, 2)->nullable()->after('price');
        });
    }
};

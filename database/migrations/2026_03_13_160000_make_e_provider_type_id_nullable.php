<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class MakeEProviderTypeIdNullable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Drop the foreign key constraint first
        Schema::table('e_providers', function (Blueprint $table) {
            $table->dropForeign(['e_provider_type_id']);
        });

        // Make the column nullable
        Schema::table('e_providers', function (Blueprint $table) {
            DB::statement('ALTER TABLE e_providers MODIFY e_provider_type_id INTEGER UNSIGNED NULL');
        });

        // Re-add the foreign key constraint
        Schema::table('e_providers', function (Blueprint $table) {
            $table->foreign('e_provider_type_id')->references('id')->on('e_provider_types')->onDelete('set null')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Drop the foreign key constraint
        Schema::table('e_providers', function (Blueprint $table) {
            $table->dropForeign(['e_provider_type_id']);
        });

        // Make the column not nullable
        Schema::table('e_providers', function (Blueprint $table) {
            DB::statement('ALTER TABLE e_providers MODIFY e_provider_type_id INTEGER UNSIGNED NOT NULL');
        });

        // Re-add the foreign key constraint
        Schema::table('e_providers', function (Blueprint $table) {
            $table->foreign('e_provider_type_id')->references('id')->on('e_provider_types')->onDelete('cascade')->onUpdate('cascade');
        });
    }
}

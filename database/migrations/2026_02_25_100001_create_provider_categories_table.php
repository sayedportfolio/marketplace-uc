<?php
/*
 * File name: 2026_02_25_100001_create_provider_categories_table.php
 * Last modified: 2026.02.25 at 10:00:01
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProviderCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('provider_categories', function (Blueprint $table) {
            $table->unsignedInteger('provider_id');
            $table->unsignedInteger('category_id');
            $table->timestamp('created_at')->useCurrent();

            // Composite primary key
            $table->primary(['provider_id', 'category_id'], 'pk_provider_category');

            // Foreign key constraints
            $table->foreign('provider_id')
                ->references('id')
                ->on('e_providers')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Index for reverse lookups (finding providers by category)
            $table->index('category_id', 'idx_category_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('provider_categories');
    }
}

<?php
/*
 * File name: 2026_02_25_100002_create_provider_pincodes_table.php
 * Last modified: 2026.02.25 at 10:00:02
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProviderPincodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('provider_pincodes', function (Blueprint $table) {
            $table->unsignedInteger('provider_id');
            $table->unsignedBigInteger('pincode_id');
            $table->timestamps();

            // Primary key
            $table->primary(['provider_id', 'pincode_id']);

            // Foreign keys
            $table->foreign('provider_id')
                ->references('id')
                ->on('e_providers')
                ->onDelete('cascade');

            $table->foreign('pincode_id')
                ->references('id')
                ->on('pincodes')
                ->onDelete('cascade');

            // Index for faster lookups
            $table->index('pincode_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('provider_pincodes');
    }
}

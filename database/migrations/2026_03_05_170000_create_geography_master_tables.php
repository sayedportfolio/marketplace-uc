<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create geography master tables (states, districts, cities)
 * 
 * Task: EXT-11 - Geography Master (City Level)
 * Replaces pincode-based system with hierarchical city-level geography
 */
class CreateGeographyMasterTables extends Migration
{
    public function up()
    {
        // States table
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 10)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('is_active');
        });

        // Districts table
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('state_id');
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->foreign('state_id')->references('id')->on('states')->onDelete('cascade');
            $table->index(['state_id', 'is_active']);
        });

        // Cities table
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('district_id');
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->foreign('district_id')->references('id')->on('districts')->onDelete('cascade');
            $table->index(['district_id', 'is_active']);
        });

        // Provider-Cities pivot table
        Schema::create('provider_cities', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('provider_id');
            $table->unsignedBigInteger('city_id');
            $table->timestamps();
            
            $table->foreign('provider_id')->references('id')->on('e_providers')->onDelete('cascade');
            $table->foreign('city_id')->references('id')->on('cities')->onDelete('cascade');
            $table->unique(['provider_id', 'city_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('provider_cities');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('states');
    }
}

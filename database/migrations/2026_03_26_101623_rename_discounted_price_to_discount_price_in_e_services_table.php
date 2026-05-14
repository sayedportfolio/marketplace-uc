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
            if (Schema::hasColumn('e_services', 'discounted_price')) {
                $table->renameColumn('discounted_price', 'discount_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('e_services', function (Blueprint $table) {
            if (Schema::hasColumn('e_services', 'discount_price')) {
                $table->renameColumn('discount_price', 'discounted_price');
            }
        });
    }
};

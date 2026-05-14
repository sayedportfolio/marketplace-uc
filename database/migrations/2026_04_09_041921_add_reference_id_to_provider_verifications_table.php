<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_verifications', function (Blueprint $table) {
            $table->string('reference_id')->nullable()->after('provider_id');
        });
    }

    public function down(): void
    {
        Schema::table('provider_verifications', function (Blueprint $table) {
            $table->dropColumn('reference_id');
        });
    }
};

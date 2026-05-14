<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_verifications', function (Blueprint $table) {
            // 'auto' = verified via Persona webhook, 'manual' = approved by admin
            $table->enum('verification_method', ['auto', 'manual'])->default('auto')->after('status');
            $table->unsignedBigInteger('manually_verified_by')->nullable()->after('verification_method');
            $table->foreign('manually_verified_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('provider_verifications', function (Blueprint $table) {
            $table->dropForeign(['manually_verified_by']);
            $table->dropColumn(['verification_method', 'manually_verified_by']);
        });
    }
};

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
        // Check and add fields to users table if they don't exist
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('phone_verified_at');
            }
            if (!Schema::hasColumn('users', 'gender')) {
                $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('date_of_birth');
            }
        });

        // Check and add fields to e_providers table if they don't exist
        Schema::table('e_providers', function (Blueprint $table) {
            if (!Schema::hasColumn('e_providers', 'provider_type')) {
                $table->string('provider_type')->nullable()->after('business_type')->comment('individual or business');
            }
            if (!Schema::hasColumn('e_providers', 'onboarding_step')) {
                $table->integer('onboarding_step')->default(0)->after('verification_status')->comment('Current onboarding step (0-8)');
            }
            if (!Schema::hasColumn('e_providers', 'onboarding_completed_steps')) {
                $table->json('onboarding_completed_steps')->nullable()->after('onboarding_step')->comment('Array of completed step numbers');
            }
            if (!Schema::hasColumn('e_providers', 'onboarding_submitted_at')) {
                $table->timestamp('onboarding_submitted_at')->nullable()->after('onboarding_completed_steps');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'date_of_birth')) {
                $table->dropColumn('date_of_birth');
            }
            if (Schema::hasColumn('users', 'gender')) {
                $table->dropColumn('gender');
            }
        });

        Schema::table('e_providers', function (Blueprint $table) {
            $columns = ['provider_type', 'onboarding_step', 'onboarding_completed_steps', 'onboarding_submitted_at'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('e_providers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

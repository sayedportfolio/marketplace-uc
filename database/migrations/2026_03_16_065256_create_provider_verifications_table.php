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
        Schema::create('provider_verifications', function (Blueprint $table) {

            $table->id();

            // Registration Session Mapping
            $table->uuid('provider_id');

            // Persona IDs
            $table->string('persona_account_id')->nullable();
            $table->string('persona_inquiry_id')->nullable()->unique();

            // Hosted Verification URL
            $table->string('verification_url')->nullable();

            // Verification Status
            $table->enum('status', [
                'created',
                'pending',
                'submitted',
                'approved',
                'declined',
                'failed'
            ])->default('created');

            // Store full Persona webhook response
            $table->json('persona_payload')->nullable();

            // Timestamps from Persona flow
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();

            // Foreign Key → registration_sessions
            $table->foreign('provider_id')
                ->references('id')
                ->on('e_providers')
                ->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provider_verifications');
    }
};

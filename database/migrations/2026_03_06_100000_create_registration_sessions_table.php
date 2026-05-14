<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create registration_sessions table for multi-step registration flow
 * 
 * Task: 1.1 - Create RegistrationSession migration
 * Stores temporary registration data during the 4-step verification process
 */
class CreateRegistrationSessionsTable extends Migration
{
    public function up()
    {
        Schema::create('registration_sessions', function (Blueprint $table) {
            // Primary key
            $table->char('id', 36)->primary();
            
            // Type: customer or vendor
            $table->enum('type', ['customer', 'vendor'])->default('customer');
            
            // Foreign key to users (nullable until account is created)
            $table->unsignedBigInteger('user_id')->nullable();
            
            // Basic information
            $table->string('first_name', 255);
            $table->string('last_name', 255);
            $table->string('email', 255);
            $table->string('password_hash', 255);
            $table->date('date_of_birth');
            $table->enum('gender', ['male', 'female', 'other']);
            $table->string('postal_code', 10);
            
            // Phone information
            $table->string('country_code', 5)->nullable();
            $table->string('phone_number', 15)->nullable();
            
            // Email OTP
            $table->string('email_otp', 6)->nullable();
            $table->timestamp('email_otp_expires_at')->nullable();
            $table->integer('email_otp_attempts')->default(0);
            
            // Phone OTP
            $table->string('phone_otp', 6)->nullable();
            $table->timestamp('phone_otp_expires_at')->nullable();
            $table->integer('phone_otp_attempts')->default(0);
            
            // Status tracking
            $table->enum('current_step', ['basic_info', 'email_verification', 'phone_collection', 'phone_verification'])->default('basic_info');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            
            // Timestamps
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('expires_at')->nullable();
            
            // Foreign key constraint
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('email');
            $table->index('type');
            $table->index('expires_at');
            $table->index('user_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('registration_sessions');
    }
}

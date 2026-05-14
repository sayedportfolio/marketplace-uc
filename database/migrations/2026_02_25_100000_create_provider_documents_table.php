<?php
/*
 * File name: 2026_02_25_100000_create_provider_documents_table.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProviderDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('provider_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('provider_id');
            $table->enum('document_type', [
                'government_id_front',
                'government_id_back',
                'business_registration'
            ])->comment('Type of verification document');
            $table->string('file_path', 500)->comment('Path to file in storage');
            $table->enum('status', ['pending', 'verified', 'rejected'])
                ->default('pending')
                ->comment('Verification status');
            $table->string('original_filename', 255)->comment('Original uploaded filename');
            $table->integer('file_size')->comment('File size in bytes');
            $table->string('mime_type', 100)->comment('MIME type of the file');
            $table->timestamps();

            // Foreign key constraint
            $table->foreign('provider_id')
                ->references('id')
                ->on('e_providers')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Indexes for performance
            $table->index(['provider_id', 'document_type'], 'idx_provider_document_type');
            $table->index('status', 'idx_document_status');
            $table->index('created_at', 'idx_document_created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('provider_documents');
    }
}

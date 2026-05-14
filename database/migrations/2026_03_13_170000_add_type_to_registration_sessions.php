<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToRegistrationSessions extends Migration
{
    public function up()
    {
        Schema::table('registration_sessions', function (Blueprint $table) {
            // Add type column if it doesn't exist
            if (!Schema::hasColumn('registration_sessions', 'type')) {
                $table->enum('type', ['customer', 'vendor'])->default('customer')->after('id');
                $table->index('type');
            }
        });
    }

    public function down()
    {
        Schema::table('registration_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('registration_sessions', 'type')) {
                $table->dropIndex(['type']);
                $table->dropColumn('type');
            }
        });
    }
}

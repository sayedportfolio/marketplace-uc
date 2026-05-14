<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Change the column type from boolean to enum using raw SQL
        DB::statement("ALTER TABLE e_providers MODIFY COLUMN accepted ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending' NOT NULL");
        
        // Update existing values: 1 -> 'accepted', 0 -> 'pending'
        DB::statement("UPDATE e_providers SET accepted = CASE 
            WHEN accepted = '1' THEN 'accepted'
            WHEN accepted = '0' THEN 'pending'
            ELSE 'pending'
        END");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Convert enum back to boolean
        DB::statement("UPDATE e_providers SET accepted = CASE 
            WHEN accepted = 'accepted' THEN 1
            ELSE 0
        END");
        
        DB::statement("ALTER TABLE e_providers MODIFY COLUMN accepted TINYINT(1) DEFAULT 0");
    }
};

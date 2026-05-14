<?php
/*
 * File name: EServiceReviewsTableSeeder.php
 * Last modified: 2021.02.02 at 10:59:31
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */


namespace Database\Seeders;
use App\Models\EServiceReview;
use DB;
use Illuminate\Database\Seeder;

class EServiceReviewsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {


        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('e_service_reviews')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        EServiceReview::factory()->count(100)->create();

    }
}




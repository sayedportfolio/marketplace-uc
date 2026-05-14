<?php
/*
 * File name: AppSettingsTableV123Seeder.php
 * Last modified: 2021.10.24 at 21:38:47
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace Database\Seeders\v123;

use Illuminate\Database\Seeder;

class AppSettingsTableV123Seeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        DB::table('app_settings')->insert(array(
            array(
                'key' => 'enable_paymongo',
                'value' => '1',
            ),
            array(
                'key' => 'paymongo_key',
                'value' => '',
            ),
            array(
                'key' => 'paymongo_secret',
                'value' => '',
            ),
        ));
    }
}

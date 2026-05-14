<?php
/*
 * File name: AppSettingsTableV120Seeder.php
 * Last modified: 2021.07.31 at 14:00:06
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace Database\Seeders\v120;

use Illuminate\Database\Seeder;

class AppSettingsTableV120Seeder extends Seeder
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
                'key' => 'enable_paystack',
                'value' => '1',
            ),
            array(
                'key' => 'paystack_key',
                'value' => '',
            ),
            array(
                'key' => 'paystack_secret',
                'value' => '',
            ),
            array(
                'key' => 'enable_flutterwave',
                'value' => '1',
            ),
            array(
                'key' => 'flutterwave_key',
                'value' => '',
            ),
            array(
                'key' => 'flutterwave_secret',
                'value' => '',
            ),
            array(
                'key' => 'enable_stripe_fpx',
                'value' => '1',
            ),
            array(
                'key' => 'stripe_fpx_key',
                'value' => '',
            ),
            array(
                'key' => 'stripe_fpx_secret',
                'value' => '',
            ),
        ));
    }
}

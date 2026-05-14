<?php
/*
 * File name: AppSettingsTableSeeder.php
 * Last modified: 2022.04.16 at 13:30:18
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2022
 */

namespace Database\Seeders;

use DB;
use Illuminate\Database\Seeder;

class AppSettingsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {


        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('app_settings')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        DB::table('app_settings')->insert(array(
            array(
                'id' => 7,
                'key' => 'date_format',
                'value' => 'l jS F Y (H:i:s)',
            ),
            array(
                'id' => 8,
                'key' => 'language',
                'value' => 'en',
            ),
            array(
                'id' => 17,
                'key' => 'is_human_date_format',
                'value' => '1',
            ),
            array(
                'id' => 18,
                'key' => 'app_name',
                'value' => 'Home Services',
            ),
            array(
                'id' => 19,
                'key' => 'app_short_description',
                'value' => 'Manage Mobile Application',
            ),
            array(
                'id' => 20,
                'key' => 'mail_driver',
                'value' => 'smtp',
            ),
            array(
                'id' => 21,
                'key' => 'mail_host',
                'value' => 'smtp.hostinger.com',
            ),
            array(
                'id' => 22,
                'key' => 'mail_port',
                'value' => '587',
            ),
            array(
                'id' => 23,
                'key' => 'mail_username',
                'value' => 'test@demo.com',
            ),
            array(
                'id' => 24,
                'key' => 'mail_password',
                'value' => '-',
            ),
            array(
                'id' => 25,
                'key' => 'mail_encryption',
                'value' => 'ssl',
            ),
            array(
                'id' => 26,
                'key' => 'mail_from_address',
                'value' => 'test@demo.com',
            ),
            array(
                'id' => 27,
                'key' => 'mail_from_name',
                'value' => 'Smarter Vision',
            ),
            array(
                'id' => 30,
                'key' => 'timezone',
                'value' => 'America/Montserrat',
            ),
            array(
                'id' => 32,
                'key' => 'theme_contrast',
                'value' => 'light',
            ),
            array(
                'id' => 33,
                'key' => 'theme_color',
                'value' => 'primary',
            ),
            array(
                'id' => 34,
                'key' => 'app_logo',
                'value' => '020a2dd4-4277-425a-b450-426663f52633',
            ),
            array(
                'id' => 35,
                'key' => 'nav_color',
                'value' => 'navbar-dark navbar-navy',
            ),
            array(
                'id' => 38,
                'key' => 'logo_bg_color',
                'value' => 'text-light  navbar-navy',
            ),
            array(
                'id' => 66,
                'key' => 'default_role',
                'value' => 'admin',
            ),
            array(
                'id' => 68,
                'key' => 'facebook_app_id',
                'value' => '518416208939727',
            ),
            array(
                'id' => 69,
                'key' => 'facebook_app_secret',
                'value' => '93649810f78fa9ca0d48972fee2a75cd',
            ),
            array(
                'id' => 71,
                'key' => 'twitter_app_id',
                'value' => 'twitter',
            ),
            array(
                'id' => 72,
                'key' => 'twitter_app_secret',
                'value' => 'twitter 1',
            ),
            array(
                'id' => 74,
                'key' => 'google_app_id',
                'value' => '527129559488-roolg8aq110p8r1q952fqa9tm06gbloe.apps.googleusercontent.com',
            ),
            array(
                'id' => 75,
                'key' => 'google_app_secret',
                'value' => 'FpIi8SLgc69ZWodk-xHaOrxn',
            ),
            array(
                'id' => 77,
                'key' => 'enable_google',
                'value' => '1',
            ),
            array(
                'id' => 78,
                'key' => 'enable_facebook',
                'value' => '1',
            ),
            array(
                'id' => 93,
                'key' => 'enable_stripe',
                'value' => '1',
            ),
            array(
                'id' => 94,
                'key' => 'stripe_key',
                'value' => '',
            ),
            array(
                'id' => 95,
                'key' => 'stripe_secret',
                'value' => '',
            ),
            array(
                'id' => 101,
                'key' => 'custom_field_models.0',
                'value' => 'App\\Models\\User',
            ),
            array(
                'id' => 104,
                'key' => 'default_tax',
                'value' => '10',
            ),
            array(
                'id' => 107,
                'key' => 'default_currency',
                'value' => '$',
            ),
            array(
                'id' => 108,
                'key' => 'fixed_header',
                'value' => '1',
            ),
            array(
                'id' => 109,
                'key' => 'fixed_footer',
                'value' => '0',
            ),
            array(
                'id' => 110,
                'key' => 'fcm_key',
                'value' => 'AAAAHMZiAQA:APA91bEb71b5sN5jl-w_mmt6vLfgGY5-_CQFxMQsVEfcwO3FAh4-mk1dM6siZwwR3Ls9U0pRDpm96WN1AmrMHQ906GxljILqgU2ZB6Y1TjiLyAiIUETpu7pQFyicER8KLvM9JUiXcfWK',
            ),
            array(
                'id' => 111,
                'key' => 'enable_notifications',
                'value' => '1',
            ),
            array(
                'id' => 112,
                'key' => 'paypal_username',
                'value' => 'sb-z3gdq482047_api1.business.example.com',
            ),
            array(
                'id' => 113,
                'key' => 'paypal_password',
                'value' => '-',
            ),
            array(
                'id' => 114,
                'key' => 'paypal_secret',
                'value' => '-',
            ),
            array(
                'id' => 115,
                'key' => 'enable_paypal',
                'value' => '1',
            ),
            array(
                'id' => 116,
                'key' => 'main_color',
                'value' => '#4A7C59', // HandyKea Kea Green 700
            ),
            array(
                'id' => 117,
                'key' => 'main_dark_color',
                'value' => '#3d6548', // HandyKea Kea Green 800 (darker variant)
            ),
            array(
                'id' => 118,
                'key' => 'second_color',
                'value' => '#748eb6', // HandyKea Milford Blue 700
            ),
            array(
                'id' => 119,
                'key' => 'second_dark_color',
                'value' => '#5f7dab', // HandyKea Milford Blue 800 (darker variant)
            ),
            array(
                'id' => 120,
                'key' => 'accent_color',
                'value' => '#f29d48', // HandyKea Underwing Orange 700
            ),
            array(
                'id' => 121,
                'key' => 'accent_dark_color',
                'value' => '#f08e2c', // HandyKea Underwing Orange 800 (darker variant)
            ),
            array(
                'id' => 122,
                'key' => 'scaffold_dark_color',
                'value' => '#1e293b', // HandyKea Slate Gray 800
            ),
            array(
                'id' => 123,
                'key' => 'scaffold_color',
                'value' => '#f8fafc', // HandyKea Slate Gray 50
            ),
            array(
                'id' => 124,
                'key' => 'google_maps_key',
                'value' => '-',
            ),
            array(
                'id' => 125,
                'key' => 'mobile_language',
                'value' => 'en',
            ),
            array(
                'id' => 126,
                'key' => 'app_version',
                'value' => '1.0.0',
            ),
            array(
                'id' => 127,
                'key' => 'enable_version',
                'value' => '1',
            ),
            array(
                'id' => 128,
                'key' => 'default_currency_id',
                'value' => '1',
            ),
            array(
                'id' => 129,
                'key' => 'default_currency_code',
                'value' => 'USD',
            ),
            array(
                'id' => 130,
                'key' => 'default_currency_decimal_digits',
                'value' => '2',
            ),
            array(
                'id' => 131,
                'key' => 'default_currency_rounding',
                'value' => '0',
            ),
            array(
                'id' => 132,
                'key' => 'currency_right',
                'value' => '1',
            ),
            array(
                'id' => 133,
                'key' => 'distance_unit',
                'value' => 'km',
            ),
            array(
                'id' => 134,
                'key' => 'default_theme',
                'value' => 'light',
            ),
            array(
                'id' => 135,
                'key' => 'enable_paystack',
                'value' => '1',
            ),
            array(
                'id' => 136,
                'key' => 'paystack_key',
                'value' => '',
            ),
            array(
                'id' => 137,
                'key' => 'paystack_secret',
                'value' => '',
            ),
            array(
                'id' => 138,
                'key' => 'enable_flutterwave',
                'value' => '1',
            ),
            array(
                'id' => 139,
                'key' => 'flutterwave_key',
                'value' => '',
            ),
            array(
                'id' => 140,
                'key' => 'flutterwave_secret',
                'value' => '',
            ),
            array(
                'id' => 141,
                'key' => 'enable_stripe_fpx',
                'value' => '1',
            ),
            array(
                'id' => 142,
                'key' => 'stripe_fpx_key',
                'value' => '',
            ),
            array(
                'id' => 143,
                'key' => 'stripe_fpx_secret',
                'value' => '',
            ),
            array(
                'id' => 144,
                'key' => 'enable_paymongo',
                'value' => '1',
            ),
            array(
                'id' => 145,
                'key' => 'paymongo_key',
                'value' => '',
            ),
            array(
                'id' => 146,
                'key' => 'paymongo_secret',
                'value' => '',
            ),
            array(
                'id' => 147,
                'key' => 'provider_app_name',
                'value' => 'Service Provider',
            ),
            array(
                'id' => 148,
                'key' => 'default_country_code',
                'value' => 'DE',
            ),
            array(
                'id' => 149,
                'key' => 'enable_otp',
                'value' => '1',
            ),
        ));
    }
}

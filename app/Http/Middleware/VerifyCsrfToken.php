<?php
/*
 * File name: VerifyCsrfToken.php
 * Last modified: 2024.04.18 at 07:57:20
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2024
 */

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        'payments/razorpay/*'
    ];
}




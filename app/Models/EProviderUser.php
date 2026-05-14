<?php
/*
 * File name: EProviderUser.php
 * Last modified: 2021.02.01 at 22:40:43
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EProviderUser extends Model
{
    use HasFactory;

    public $table = 'e_provider_users';
    public $timestamps = false;

    /**
     * The EProvider that belong to the EProviderUser.
     */
    public function eProvider()
    {
        return $this->belongsTo(EProvider::class, 'e_provider_id');
    }
}






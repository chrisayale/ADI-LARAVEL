<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A choice of the super admin for the whole platform. */
class AppSetting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];
}

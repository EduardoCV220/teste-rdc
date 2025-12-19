<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $table = 'orders';

    protected $keyType = 'string';   // 👈 ISSO É CRÍTICO
    public $incrementing = false;    // 👈 ISSO TAMBÉM

    protected $casts = [
        'id' => 'string',
    ];
}

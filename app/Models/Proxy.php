<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proxy  extends Model
{
    protected $table = 'proxy';

    protected $primaryKey = 'id';

    protected $fillable = [
        'login',
        'password',
        'address',
        'hidden'
    ];
}

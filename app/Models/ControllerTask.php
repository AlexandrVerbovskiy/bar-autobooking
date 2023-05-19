<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ControllerTask  extends Model
{
    protected $table = 'controller_tasks';

    protected $primaryKey = 'id';

    protected $fillable = [
        'type',
        'data'
    ];
}

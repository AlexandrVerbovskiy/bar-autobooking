<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Statistic extends Model
{
    protected $table = 'statistic';

    protected $primaryKey = 'id';

    protected $fillable = [
        'count_blocked',
        'unblocked_time'
    ];
}

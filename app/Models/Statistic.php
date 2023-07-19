<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Statistic extends Model
{
    protected $table = 'statistic';

    protected $primaryKey = 'id';

    protected $fillable = [
        'count_blocked',
        'unblocked_time',
        'max_count_requests',
        'prev_available_date_changed',
        'time_available_date_changed'
    ];
}

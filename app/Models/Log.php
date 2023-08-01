<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Log extends Model
{
    protected $table = 'logs';

    protected $primaryKey = 'id';

    protected $fillable = [
        'account_id',
        'success',
        'error_message',
        'available_date',
        'available_city',
        'start_operation_time',
        'account_email',
        'mode_type',
        'priority',
        'paid_type',
        'triggered_date',
        'call_time',
        'triggered_id'
    ];
}

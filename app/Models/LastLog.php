<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LastLog extends Model
{
    protected $table = 'last_logs';

    protected $primaryKey = 'id';

    protected $fillable = [
        'account_id',
        'success',
        'error_message',
        'available_date',
        'available_city',
        'start_operation_time',
        'account_email'
    ];
}

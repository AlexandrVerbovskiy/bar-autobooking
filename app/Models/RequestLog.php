<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestLog extends Model
{
    protected $table = 'requests_log';

    protected $primaryKey = 'id';

    protected $fillable = [
        'link',
        'link_name',
        'account_email',
        'priority',
        'mode_type',
        'paid_type',
        'success',
        'duration',
        'start_operation_time',
        'result'
    ];
}
